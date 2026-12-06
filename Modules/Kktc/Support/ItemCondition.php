<?php

declare(strict_types=1);

namespace Modules\Kktc\Support;

final class ItemCondition
{
    public const VALUES = ['new', 'like_new', 'good', 'fair', 'for_parts'];

    public static function options(): array
    {
        return collect(self::VALUES)
            ->mapWithKeys(static fn (string $value): array => [$value => __('kktc::web.condition_'.$value)])
            ->all();
    }
}
