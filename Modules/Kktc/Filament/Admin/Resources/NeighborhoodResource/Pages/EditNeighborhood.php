<?php

declare(strict_types=1);

namespace Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource;

class EditNeighborhood extends EditRecord
{
    protected static string $resource = NeighborhoodResource::class;

    protected function getHeaderActions(): array
    {
        return [DeleteAction::make()];
    }
}
