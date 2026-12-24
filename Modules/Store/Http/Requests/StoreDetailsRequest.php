<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Modules\Kktc\Support\ImageSanitizer;
use Modules\Store\Models\Store;
use Modules\Store\Support\DeliveryPlace;
use Modules\Store\Support\OpeningHours;
use Modules\User\App\Models\Profile;

class StoreDetailsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $store = $this->route('store');
        $type = $store instanceof Store ? (string) $store->getAttribute('type') : $this->string('type')->toString();

        return [
            'type' => $store instanceof Store ? ['exclude'] : ['required', Rule::in(Store::types())],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'phone' => ['required', 'string', Profile::PHONE_RULE],
            'categories' => ['required', 'array', 'min:1', 'max:'.config('store.max_categories')],
            'categories.*' => ['string', Rule::in(Store::categoriesFor($type))],
            'district_id' => ['required', 'integer', Rule::in(DeliveryPlace::knownIds())],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            'delivery_district_ids' => ['required', 'array', 'min:1'],
            'delivery_district_ids.*' => ['integer', Rule::in(DeliveryPlace::knownIds())],
            'hours' => ['required', 'array'],
            'minimum_order' => ['required', 'numeric', 'min:0', 'max:99999'],
            'delivery_fee' => ['required', 'numeric', 'min:0', 'max:99999'],
            'free_delivery_over' => ['nullable', 'numeric', 'min:1', 'max:99999'],
            'delivery_minutes' => ['required', 'integer', 'min:10', 'max:240'],
            'accepts_cash' => ['nullable', 'boolean'],
            'accepts_card' => ['nullable', 'boolean', 'required_without:accepts_cash'],
            'cover' => ['nullable', 'image', 'max:'.config('kktc.max_image_kb')],
        ];
    }

    public function messages(): array
    {
        return [
            'accepts_card.required_without' => __('store::messages.payment_needed'),
            'categories.max' => __('store::messages.categories_limit', ['count' => config('store.max_categories')]),
            'delivery_district_ids.required' => __('store::messages.delivery_area_needed'),
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->hours()->isEmpty()) {
                    $validator->errors()->add('hours', __('store::messages.hours_needed'));
                }
            },
        ];
    }

    public function details(): array
    {
        return [
            ...$this->safe()->except(['hours', 'cover']),
            'opening_hours' => $this->hours()->toArray(),
        ];
    }

    public function saveCover(Store $store): void
    {
        $cover = $this->file('cover');

        if (! $cover instanceof UploadedFile) {
            return;
        }

        $clean = ImageSanitizer::sanitize($cover, 'cover');
        $store->attachCover($clean);
    }

    private function hours(): OpeningHours
    {
        return OpeningHours::fromForm((array) $this->input('hours', []));
    }
}
