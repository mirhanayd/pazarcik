<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Support\BasketLine;
use Modules\User\App\Models\Profile;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', Profile::PHONE_RULE],
            'district_id' => ['required', 'integer', Rule::in($this->route('store')->deliveryDistrictIds())],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'payment_method' => ['required', Rule::in(StoreOrder::paymentMethods())],
            'note' => ['nullable', 'string', 'max:280'],
            'total' => ['required', 'integer', 'min:0'],
            'request_key' => ['required', 'uuid'],
            ...($this->is('api/*') ? $this->lineRules() : []),
        ];
    }

    public function messages(): array
    {
        return ['district_id.in' => __('store::messages.no_delivery_there')];
    }

    public function details(): array
    {
        return $this->safe()->except('lines');
    }

    public function lines(): array
    {
        return array_map(BasketLine::make(...), array_values($this->validated('lines')));
    }

    private function lineRules(): array
    {
        return [
            'lines' => ['required', 'array', 'min:1', 'max:'.config('store.max_lines')],
            ...BasketLine::rules('lines.*.'),
        ];
    }
}
