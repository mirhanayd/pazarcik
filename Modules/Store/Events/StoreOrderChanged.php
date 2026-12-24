<?php

declare(strict_types=1);

namespace Modules\Store\Events;

use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;
use Modules\Store\Models\StoreOrder;

final class StoreOrderChanged implements ShouldDispatchAfterCommit
{
    public function __construct(public readonly StoreOrder $order) {}
}
