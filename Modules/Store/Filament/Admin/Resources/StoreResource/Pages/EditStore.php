<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreResource\Pages;

use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Modules\Store\Filament\Admin\Resources\StoreResource;
use Modules\Store\Models\Store;

class EditStore extends EditRecord
{
    protected static string $resource = StoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ...StoreResource::controlPanelActions(),
            Action::make('page')
                ->label(__('store::messages.view_page'))
                ->icon('heroicon-o-arrow-top-right-on-square')
                ->color('gray')
                ->visible(static fn (Store $record): bool => ! $record->trashed() && $record->isApproved())
                ->url(static fn (Store $record): string => route('stores.show', $record), shouldOpenInNewTab: true),
            ...StoreResource::statusActions(),
        ];
    }
}
