<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Store\Filament\Admin\Resources\StoreResource;

class ListStores extends ListRecords
{
    protected static string $resource = StoreResource::class;
}
