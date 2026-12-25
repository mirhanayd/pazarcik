<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Modules\Store\Models\Store;
use Modules\Store\Support\DeliveryPlace;
use Modules\User\App\Http\Requests\RegisterRequest;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;

class BusinessAccountRequest extends FormRequest
{
    private const ACCOUNT = ['name', 'email', 'password'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => User::normalizeEmail($this->string('email')->toString())]);
    }

    public function rules(): array
    {
        return [
            'type' => ['required', Rule::in(Store::types())],
            'business_name' => ['required', 'string', 'min:2', 'max:120'],
            'phone' => ['required', 'string', Profile::PHONE_RULE],
            'district_id' => ['required', 'integer', Rule::in(DeliveryPlace::knownIds())],
            'address' => ['required', 'string', 'min:5', 'max:255'],
            ...($this->user() === null ? Arr::except((new RegisterRequest)->rules(), ['phone']) : []),
        ];
    }

    public function openStore(): Store
    {
        $business = [...$this->safe()->only(['type', 'phone', 'district_id', 'address']), 'name' => $this->validated('business_name')];
        $user = $this->user();

        if ($user !== null) {
            return Store::open((int) $user->getKey(), $business);
        }

        $store = Store::register($this->safe()->only(self::ACCOUNT), $business);
        event(new Registered(Auth::guard('web')->loginUsingId((int) $store->getAttribute('user_id'))));
        $this->session()->regenerate();

        return $store;
    }
}
