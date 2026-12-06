<?php

declare(strict_types=1);

namespace Modules\Kktc\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Kktc\Http\Controllers\Api\V1\MetaController;

/**
 * İlan oluşturma (POST /listings) ve güncelleme (POST /listings/{id}) doğrulaması.
 * Güncellemede tüm alanlar isteğe bağlıdır.
 */
class ListingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['title', 'description', 'contact_phone'] as $key) {
            if (is_string($this->input($key))) {
                $merge[$key] = trim((string) $this->input($key));
            }
        }

        if ($this->input('price') === '' || $this->input('price') === 'null') {
            $merge['price'] = null;
        }

        $this->merge($merge);
    }

    public function rules(): array
    {
        $creating = $this->route('listing') === null;
        $required = $creating ? 'required' : 'sometimes';
        $maxImages = (int) config('kktc.max_images', 10);

        return [
            'title' => [$required, 'string', 'min:3', 'max:120'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'currency' => ['nullable', 'string', Rule::in(config('kktc.currencies'))],
            'category_id' => [$required, 'integer', Rule::exists('categories', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'district_id' => [$required, 'integer'],
            'neighborhood_id' => ['nullable', 'integer'],
            'condition' => ['nullable', 'string', Rule::in(MetaController::CONDITIONS)],
            'contact_phone' => ['nullable', 'string', 'max:24', 'regex:/^\+?[0-9 ()-]{7,24}$/'],
            'latitude' => ['nullable', 'numeric', 'between:34.5,35.8'],
            'longitude' => ['nullable', 'numeric', 'between:32.2,34.7'],
            'images' => [$creating ? 'required' : 'sometimes', 'array', 'min:1', 'max:'.$maxImages],
            'images.*' => ['file', 'image', 'mimes:jpeg,jpg,png,webp', 'max:'.(int) config('kktc.max_image_kb', 8192)],
            'remove_image_ids' => ['sometimes', 'array'],
            'remove_image_ids.*' => ['integer'],
        ];
    }

    public function messages(): array
    {
        return [
            'images.required' => __('kktc::api.images_required'),
            'latitude.between' => __('kktc::api.outside_kktc'),
            'longitude.between' => __('kktc::api.outside_kktc'),
        ];
    }
}
