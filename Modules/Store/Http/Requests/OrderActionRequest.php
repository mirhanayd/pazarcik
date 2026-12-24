<?php

declare(strict_types=1);

namespace Modules\Store\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Store\Models\StoreOrder;

class OrderActionRequest extends FormRequest
{
    public const ACTIONS = ['accept', 'dispatch', 'complete', 'cancel'];

    public const REASONS = ['out_of_stock', 'too_busy', 'closing', 'cannot_deliver', 'unreachable'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return match ($this->route('action')) {
            'accept' => ['minutes' => ['required', 'integer', 'min:5', 'max:240']],
            'cancel' => ['reason' => ['required', Rule::in(self::REASONS)]],
            default => [],
        };
    }

    public function carryOut(StoreOrder $order): void
    {
        match ($this->route('action')) {
            'accept' => $order->accept((int) $this->validated('minutes')),
            'dispatch' => $order->dispatchCourier(),
            'complete' => $order->complete(),
            'cancel' => $order->cancel(
                StoreOrder::ACTOR_STORE,
                __('store::messages.reason_'.$this->validated('reason'), [], (string) $order->getAttribute('locale')),
            ),
        };
    }
}
