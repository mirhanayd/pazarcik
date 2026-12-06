<?php

declare(strict_types=1);

namespace Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource;

class CreateNeighborhood extends CreateRecord
{
    protected static string $resource = NeighborhoodResource::class;
}
