<?php

declare(strict_types=1);

namespace Modules\Site\App\View;

use Illuminate\View\View;
use Modules\Category\Models\Category;
use Modules\Kktc\Support\KktcLocations;
use Modules\Page\Models\Page;
use Modules\Store\Models\Store;
use Modules\Store\Support\Cart;
use Modules\User\App\Models\User;
use Throwable;

final class SiteLayoutComposer
{
    public function compose(View $view): void
    {
        $pages = $this->safely(static fn (): array => Page::navigationByPlacement(), []);

        $view->with([
            'headerNavCategories' => $this->safely(static fn (): array => Category::headerNavigationItems(), []),
            'headerCities' => $this->safely(static fn (): array => KktcLocations::cities(), []),
            'headerAccountMeta' => $this->accountMeta(),
            'cartCount' => $this->safely(static fn (): int => app(Cart::class)->count(), 0),
            'realtime' => $this->realtimeSettings(),
            'helpPages' => $pages[Page::PLACEMENT_HELP] ?? collect(),
            'footerPages' => $pages[Page::PLACEMENT_FOOTER] ?? collect(),
            'legalPages' => $pages[Page::PLACEMENT_LEGAL] ?? collect(),
        ]);
    }

    private function accountMeta(): ?array
    {
        $user = auth()->user();

        if (! $user instanceof User) {
            return null;
        }

        return [
            'name' => $user->getDisplayName(),
            'owns_business' => $this->safely(static fn (): bool => Store::isOwner((int) $user->getKey()), false),
            ...$user->headerBadgeCounts(),
        ];
    }

    private function realtimeSettings(): ?array
    {
        $settings = (array) config('kktc.realtime');

        if (! auth()->check() || config('broadcasting.default') !== 'reverb' || blank($settings['key'] ?? null)) {
            return null;
        }

        return ['user' => (int) auth()->id(), ...$settings];
    }

    private function safely(callable $resolver, mixed $fallback): mixed
    {
        try {
            return $resolver();
        } catch (Throwable) {
            return $fallback;
        }
    }
}
