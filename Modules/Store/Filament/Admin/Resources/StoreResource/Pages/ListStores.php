<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;
use Modules\Store\Filament\Admin\Resources\StoreResource;
use Modules\Store\Models\Store;

class ListStores extends ListRecords
{
    protected static string $resource = StoreResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make(__('store::messages.all_stores')),
            ...array_map(
                static fn (string $type): Tab => Tab::make(__('store::messages.types_'.$type))
                    ->modifyQueryUsing(static fn (Builder $query): Builder => $query->ofType($type)),
                array_combine(Store::types(), Store::types()),
            ),
            Store::STATUS_PENDING => Tab::make(__('store::messages.store_status_pending'))
                ->badge(Store::pendingReviewCount() ?: null)
                ->modifyQueryUsing(static fn (Builder $query): Builder => $query->pending()),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label(__('store::messages.new_business_account'))];
    }
}
