<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\Rule;
use Modules\Kktc\Support\ImageSanitizer;
use Modules\Store\Models\StoreProduct;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999.99'],
            'unit' => ['nullable', 'string', 'max:24'],
            'stock' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'store_section_id' => [
                'nullable',
                'integer',
                Rule::exists('store_sections', 'id')->where('store_id', $this->route('store')->getKey())->withoutTrashed(),
            ],
            'is_available' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'image', 'max:'.config('kktc.max_image_kb')],
            'remove_photo' => ['nullable', 'boolean'],
            'options' => ['nullable', 'array', 'max:'.config('store.max_option_groups')],
            'options.*.key' => ['nullable', 'string', 'max:16'],
            'options.*.name' => ['nullable', 'string', 'max:60'],
            'options.*.required' => ['nullable', 'boolean'],
            'options.*.max' => ['nullable', 'integer', 'min:1', 'max:'.config('store.max_choices')],
            'options.*.choices' => ['nullable', 'array', 'max:'.config('store.max_choices')],
            'options.*.choices.*.key' => ['nullable', 'string', 'max:16'],
            'options.*.choices.*.name' => ['nullable', 'string', 'max:60'],
            'options.*.choices.*.price' => ['nullable', 'numeric', 'min:0', 'max:99999.99'],
        ];
    }

    public function savePhoto(StoreProduct $product): void
    {
        $photo = $this->file('photo');

        if ($photo instanceof UploadedFile) {
            $product->attachPhoto(ImageSanitizer::sanitize($photo, 'photo'));
        } elseif ($this->boolean('remove_photo')) {
            $product->removePhoto();
        }
    }
}
