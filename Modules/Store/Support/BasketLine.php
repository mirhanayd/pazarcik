<?php

declare(strict_types=1);

namespace Modules\Store\Support;

final class BasketLine
{
    public static function rules(string $prefix = ''): array
    {
        return [
            $prefix.'product_id' => ['required', 'integer', 'min:1'],
            $prefix.'quantity' => ['required', 'integer', 'min:1', 'max:'.config('store.max_quantity')],
            $prefix.'choices' => ['nullable', 'array', 'max:'.config('store.max_option_groups') * config('store.max_choices')],
            $prefix.'choices.*' => ['string', 'max:16'],
            $prefix.'note' => ['nullable', 'string', 'max:140'],
        ];
    }

    public static function make(array $input): array
    {
        $note = trim((string) ($input['note'] ?? ''));
        $choices = array_values(array_unique(array_map(strval(...), (array) ($input['choices'] ?? []))));
        sort($choices);

        return [
            'product_id' => (int) $input['product_id'],
            'quantity' => (int) $input['quantity'],
            'choices' => $choices,
            'note' => $note !== '' ? $note : null,
        ];
    }

    public static function key(array $line): string
    {
        return substr(sha1((string) json_encode([$line['product_id'], $line['choices'], $line['note']])), 0, 16);
    }
}
