<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages;

use Filament\Resources\Pages\ViewRecord;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource;

class ViewStoreOrder extends ViewRecord
{
    protected static string $resource = StoreOrderResource::class;

    protected function getHeaderActions(): array
    {
        return StoreOrderResource::moderationActions();
    }
}
