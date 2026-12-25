<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource;

class ListStoreOrders extends ListRecords
{
    protected static string $resource = StoreOrderResource::class;
}
