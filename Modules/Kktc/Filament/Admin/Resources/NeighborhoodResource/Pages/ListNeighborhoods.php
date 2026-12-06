<?php

declare(strict_types=1);

namespace Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource;

class ListNeighborhoods extends ListRecords
{
    protected static string $resource = NeighborhoodResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()];
    }
}
