<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

final class KktcModeration
{
    public const APPROVED = 'approved';

    public const FLAGGED = 'flagged';

    public const REPORTED = 'reported';

    public static function options(): array
    {
        return [
            self::APPROVED => __('kktc::web.moderation_approved'),
            self::FLAGGED => __('kktc::web.moderation_flagged'),
            self::REPORTED => __('kktc::web.moderation_reported'),
        ];
    }

    public static function color(?string $status): string
    {
        return match ($status) {
            self::APPROVED => 'success',
            self::FLAGGED, self::REPORTED => 'danger',
            default => 'gray',
        };
    }
}
