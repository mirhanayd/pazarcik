<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return ['stock' => ['nullable', 'integer', 'min:0', 'max:999999']];
    }

    public function stock(): ?int
    {
        $stock = $this->validated('stock');

        return $stock === null ? null : (int) $stock;
    }
}
