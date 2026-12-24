<?php

declare(strict_types=1);

namespace Modules\Store\Support;

use Illuminate\Support\Str;

final class ProductOptions
{
    private function __construct(private readonly array $groups) {}

    public static function from(mixed $value): self
    {
        return new self(is_array($value) ? array_values($value) : []);
    }

    public static function fromForm(array $input): self
    {
        $groups = [];

        foreach (array_values($input) as $group) {
            $choices = [];

            foreach (array_values((array) ($group['choices'] ?? [])) as $choice) {
                $name = trim((string) ($choice['name'] ?? ''));

                if ($name === '') {
                    continue;
                }

                $choices[] = [
                    'key' => self::key($choice['key'] ?? null),
                    'name' => $name,
                    'price' => Money::decimal(max(0, Money::minor(str_replace(',', '.', (string) ($choice['price'] ?? '0'))))),
                ];
            }

            $name = trim((string) ($group['name'] ?? ''));

            if ($name === '' || $choices === []) {
                continue;
            }

            $groups[] = [
                'key' => self::key($group['key'] ?? null),
                'name' => $name,
                'min' => filter_var($group['required'] ?? false, FILTER_VALIDATE_BOOL) ? 1 : 0,
                'max' => min(count($choices), max(1, (int) ($group['max'] ?? 1))),
                'choices' => $choices,
            ];
        }

        return new self($groups);
    }

    public function toArray(): array
    {
        return $this->groups;
    }

    public function isEmpty(): bool
    {
        return $this->groups === [];
    }

    public function resolve(array $keys): ?array
    {
        $keys = array_values(array_unique(array_map(strval(...), $keys)));
        $selected = [];

        foreach ($this->groups as $group) {
            $chosen = array_values(array_filter(
                $group['choices'],
                static fn (array $choice): bool => in_array($choice['key'], $keys, true),
            ));

            if (count($chosen) < $group['min'] || count($chosen) > $group['max']) {
                return null;
            }

            foreach ($chosen as $choice) {
                $selected[] = ['key' => $choice['key'], 'group' => $group['name'], 'name' => $choice['name'], 'price' => $choice['price']];
            }
        }

        return count($selected) === count($keys) ? $selected : null;
    }

    private static function key(mixed $key): string
    {
        return is_string($key) && preg_match('/^[a-z0-9]{6,16}$/', $key) === 1 ? $key : Str::lower(Str::random(8));
    }
}
