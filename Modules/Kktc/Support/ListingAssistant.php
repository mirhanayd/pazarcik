<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Modules\Category\Models\Category;
use Modules\Kktc\Http\Controllers\Api\V1\MetaController;
use Modules\Listing\Models\Listing;
use Throwable;

use function Laravel\Ai\agent;

/**
 * Pazarcık AI ilan asistanı. OpenClassify'ın QuickListingCategorySuggester'ı ile aynı
 * `laravel/ai` kalıbını kullanır; sağlayıcı ve model config('kktc.ai') üzerinden seçilir.
 *
 * Hiçbir metot ilanı kendi başına yayınlamaz ya da silmez: çıktı her zaman kullanıcıya
 * (taslak, fiyat) veya admin kuyruğuna (moderasyon) öneri olarak gider.
 */
class ListingAssistant
{
    public function enabled(): bool
    {
        $provider = (string) config('kktc.ai.provider', 'openai');

        return filled(config("ai.providers.{$provider}.key"));
    }

    /**
     * Fotoğraftan ilan taslağı: kategori, başlık, TR/EN açıklama, ürün durumu, fiyat aralığı.
     */
    public function draftFromImage(UploadedFile $image, ?string $hint = null): array
    {
        if (! $this->enabled()) {
            return $this->failure('ai_disabled');
        }

        $catalog = $this->catalog();

        if ($catalog->isEmpty()) {
            return $this->failure('no_categories');
        }

        $categoryIds = $catalog->pluck('id')->all();
        $catalogText = $catalog->map(fn (array $c): string => "{$c['id']}: {$c['path']}")->implode("\n");
        $hintText = filled($hint) ? 'Satıcının notu: '.mb_substr((string) $hint, 0, 300) : 'Satıcı not eklemedi.';

        try {
            $response = agent(
                instructions: 'Sen KKTC\'de (Kuzey Kıbrıs) ikinci el ilanları hazırlayan bir asistansın. '
                    .'Ürünü fotoğraftan tanı ve dürüst, abartısız bir ilan taslağı yaz. Görmediğin özelliği uydurma. '
                    .'Fiyatları Türk lirası (TRY) olarak, KKTC ikinci el piyasasına göre tahmin et.',
                schema: fn (JsonSchema $schema): array => [
                    'detected' => $schema->boolean()->required(),
                    'category_id' => $schema->integer()->enum($categoryIds)->nullable(),
                    'title' => $schema->string()->required(),
                    'description_tr' => $schema->string()->required(),
                    'description_en' => $schema->string()->required(),
                    'condition' => $schema->string()->enum(MetaController::CONDITIONS)->nullable(),
                    'price_min_try' => $schema->number()->min(0)->nullable(),
                    'price_max_try' => $schema->number()->min(0)->nullable(),
                    'flags' => $schema->array()->items($schema->string()->enum(['prohibited', 'weapon', 'medicine', 'adult', 'counterfeit', 'personal_data', 'not_a_product']))->default([]),
                ],
            )->prompt(
                prompt: <<<PROMPT
                    Bu fotoğraftaki ürün için Türkçe bir ilan taslağı hazırla.

                    Kategori kataloğu (yalnızca bu ID'leri kullan):
                    {$catalogText}

                    {$hintText}

                    Kurallar:
                    - title: en fazla 80 karakter, marka/model görünüyorsa ekle, büyük harf ve emoji kullanma.
                    - description_tr: 2-4 kısa cümle; görünen durum, renk, varsa kusur. İletişim bilgisi yazma.
                    - description_en: description_tr'nin İngilizcesi.
                    - condition: new, like_new, good, fair, for_parts. Emin değilsen null.
                    - Fiyat aralığını bilmiyorsan iki fiyatı da null bırak.
                    - Ürün satışı yasak ya da tehlikeli bir şeyse flags'e ekle.
                    PROMPT,
                attachments: [$image],
                provider: (string) config('kktc.ai.provider', 'openai'),
                model: $this->model(),
            );

            $categoryId = is_numeric($response['category_id'] ?? null) && in_array((int) $response['category_id'], $categoryIds, true)
                ? (int) $response['category_id']
                : null;
            [$min, $max] = $this->normalizeRange($response['price_min_try'] ?? null, $response['price_max_try'] ?? null);

            return [
                'ok' => true,
                'detected' => (bool) ($response['detected'] ?? false),
                'category_id' => $categoryId,
                'title' => mb_substr(trim((string) ($response['title'] ?? '')), 0, 80),
                'description' => trim((string) ($response['description_tr'] ?? '')),
                'description_en' => trim((string) ($response['description_en'] ?? '')),
                'condition' => in_array($response['condition'] ?? null, MetaController::CONDITIONS, true) ? $response['condition'] : null,
                'price_range' => $min === null ? null : ['min' => $min, 'max' => $max, 'currency' => 'TRY'],
                'flags' => array_values(array_filter((array) ($response['flags'] ?? []), 'is_string')),
                'error' => null,
            ];
        } catch (Throwable $exception) {
            report($exception);

            return $this->failure('ai_error');
        }
    }

    /**
     * Fiyat aralığı önerisi. Önce sitedeki benzer ilanların fiyatlarına bakar; AI açıksa
     * bu verilerle birlikte modele sorar, kapalıysa yalnızca benzer ilanlardan hesaplar.
     */
    public function suggestPrice(string $title, ?int $categoryId, ?string $condition): array
    {
        $comparables = $this->comparablePrices($title, $categoryId);
        $statistical = $this->rangeFromComparables($comparables);

        if (! $this->enabled()) {
            return [
                'ok' => $statistical !== null,
                'price_range' => $statistical,
                'source' => 'similar_listings',
                'comparables' => $comparables->count(),
            ];
        }

        $compText = $comparables->isEmpty()
            ? 'Sitede benzer ilan yok.'
            : 'Sitedeki benzer ilanların TRY fiyatları: '.$comparables->implode(', ');

        try {
            $response = agent(
                instructions: 'KKTC ikinci el piyasası için gerçekçi fiyat aralığı öneren bir asistansın. Emin değilsen aralığı geniş tut.',
                schema: fn (JsonSchema $schema): array => [
                    'price_min_try' => $schema->number()->min(0)->nullable(),
                    'price_max_try' => $schema->number()->min(0)->nullable(),
                    'reason' => $schema->string()->required(),
                ],
            )->prompt(
                prompt: "Ürün: {$title}\nDurum: ".($condition ?? 'belirtilmedi')."\n{$compText}\nTRY cinsinden ikinci el satış fiyat aralığı öner.",
                provider: (string) config('kktc.ai.provider', 'openai'),
                model: $this->model(),
            );

            [$min, $max] = $this->normalizeRange($response['price_min_try'] ?? null, $response['price_max_try'] ?? null);

            return [
                'ok' => $min !== null,
                'price_range' => $min === null ? $statistical : ['min' => $min, 'max' => $max, 'currency' => 'TRY'],
                'reason' => (string) ($response['reason'] ?? ''),
                'source' => 'ai',
                'comparables' => $comparables->count(),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => $statistical !== null, 'price_range' => $statistical, 'source' => 'similar_listings', 'comparables' => $comparables->count()];
        }
    }

    /**
     * Yeni ilanın metnini kontrol eder. Dönen 'flagged' true ise ilan admin onayına düşer.
     *
     * @return array{flagged: bool, flags: list<string>, reason: string}
     */
    public function moderate(Listing $listing): array
    {
        $ruleFlags = ScamSignals::detect($listing->title.' '.$listing->description);

        if (preg_match('/(https?:\/\/|www\.)/i', (string) $listing->description) === 1) {
            $ruleFlags[] = 'external_link';
        }

        if (! $this->enabled()) {
            return ['flagged' => $ruleFlags !== [], 'flags' => array_values(array_unique($ruleFlags)), 'reason' => 'rules'];
        }

        try {
            $response = agent(
                instructions: 'Bir ikinci el ilan sitesinin moderatörüsün. Yalnızca açık kural ihlallerini işaretle; şüphede kalırsan işaretleme.',
                schema: fn (JsonSchema $schema): array => [
                    'flagged' => $schema->boolean()->required(),
                    'flags' => $schema->array()->items($schema->string()->enum(['prohibited', 'weapon', 'medicine', 'adult', 'counterfeit', 'scam', 'spam', 'personal_data', 'hate']))->default([]),
                    'reason' => $schema->string()->required(),
                ],
            )->prompt(
                prompt: "Başlık: {$listing->title}\nAçıklama: ".mb_substr((string) $listing->description, 0, 2000)
                    ."\nFiyat: ".($listing->price ?? 'yok').' '.$listing->currency,
                provider: (string) config('kktc.ai.provider', 'openai'),
                model: $this->model(),
            );

            $flags = array_values(array_unique([...$ruleFlags, ...array_filter((array) ($response['flags'] ?? []), 'is_string')]));

            return [
                'flagged' => (bool) ($response['flagged'] ?? false) || $ruleFlags !== [],
                'flags' => $flags,
                'reason' => (string) ($response['reason'] ?? ''),
            ];
        } catch (Throwable $exception) {
            report($exception);

            return ['flagged' => $ruleFlags !== [], 'flags' => array_values(array_unique($ruleFlags)), 'reason' => 'rules'];
        }
    }

    /** @return Collection<int, array{id:int, path:string}> */
    private function catalog(): Collection
    {
        $categories = Category::activeAiCatalog();
        $byId = $categories->keyBy('id');

        return $categories->map(static function (Category $category) use ($byId): array {
            $path = [$category->name];
            $parentId = $category->parent_id;

            while ($parentId && $byId->has($parentId)) {
                $parent = $byId->get($parentId);
                $path[] = $parent->name;
                $parentId = $parent->parent_id;
            }

            return ['id' => (int) $category->id, 'path' => implode(' > ', array_reverse($path))];
        })->values();
    }

    /** @return Collection<int, float> */
    private function comparablePrices(string $title, ?int $categoryId): Collection
    {
        $words = collect(preg_split('/\s+/u', mb_strtolower($title)) ?: [])
            ->filter(static fn (string $word): bool => mb_strlen($word) >= 3)
            ->take(3);

        return Listing::query()
            ->whereIn('status', ['active', 'sold'])
            ->where('currency', 'TRY')
            ->whereNotNull('price')
            ->where('price', '>', 0)
            ->when($categoryId !== null, static fn ($query) => $query->whereIn('category_id', Category::listingFilterIds($categoryId) ?? [$categoryId]))
            ->when($words->isNotEmpty(), static fn ($query) => $query->where(static function ($inner) use ($words): void {
                foreach ($words as $word) {
                    $inner->orWhere('title', 'ilike', '%'.$word.'%');
                }
            }))
            ->latest('id')
            ->limit(30)
            ->pluck('price')
            ->map(static fn (mixed $price): float => round((float) $price, 2));
    }

    /** @param Collection<int, float> $prices */
    private function rangeFromComparables(Collection $prices): ?array
    {
        if ($prices->count() < 3) {
            return null;
        }

        $sorted = $prices->sort()->values();
        $q1 = $sorted->get((int) floor(($sorted->count() - 1) * 0.25));
        $q3 = $sorted->get((int) ceil(($sorted->count() - 1) * 0.75));

        return ['min' => round($q1), 'max' => round($q3), 'currency' => 'TRY'];
    }

    /** @return array{0: ?float, 1: ?float} */
    private function normalizeRange(mixed $min, mixed $max): array
    {
        if (! is_numeric($min) || ! is_numeric($max)) {
            return [null, null];
        }

        $low = max(0, (float) $min);
        $high = max($low, (float) $max);

        return [round($low), round($high)];
    }

    private function model(): ?string
    {
        $model = config('kktc.ai.model');

        return is_string($model) && $model !== '' ? $model : null;
    }

    private function failure(string $code): array
    {
        return ['ok' => false, 'error' => $code];
    }
}
