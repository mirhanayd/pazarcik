<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

use Illuminate\Support\Str;

/**
 * Sohbette sık görülen dolandırıcılık kalıplarını kurallarla yakalar (AI çağrısı yapmaz).
 * Eşleşme varsa kullanıcıya gösterilecek kısa uyarı metnini döner.
 */
class ScamSignals
{
    private const PATTERNS = [
        'deposit' => '/\b(kapora|kaparo|ön ödeme|on odeme|deposit|advance payment)\b/iu',
        'courier_link' => '/(kargo|cargo|courier|delivery|teslimat)[^\n]{0,40}(https?:\/\/|www\.)/iu',
        'gift_card' => '/\b(hediye kart|gift card|itunes|google play kart|steam kart|papara|crypto|kripto|usdt|bitcoin)\b/iu',
        'off_platform' => '/\b(iban|western union|moneygram)\b/iu',
        'verification_code' => '/\b(doğrulama kodu|dogrulama kodu|sms kod|verification code|otp)\b/iu',
    ];

    /** @return list<string> */
    public static function detect(string $text): array
    {
        $text = Str::lower($text);

        return array_keys(array_filter(self::PATTERNS, static fn (string $pattern): bool => preg_match($pattern, $text) === 1));
    }

    public static function warningFor(string $text): ?string
    {
        return self::detect($text) === [] ? null : __('kktc::api.scam_warning');
    }
}
