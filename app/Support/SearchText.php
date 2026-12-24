<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class SearchText
{
    public static function column(string $column): string
    {
        return "lower(translate({$column}, 'ÇĞİIÖŞÜçğıöşü', 'cgiiosucgiosu'))";
    }

    public static function pattern(string $term): string
    {
        return '%'.addcslashes(Str::lower(Str::ascii(trim($term))), '%_\\').'%';
    }
}
