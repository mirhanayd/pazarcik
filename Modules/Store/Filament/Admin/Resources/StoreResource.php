<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources;

use App\Support\UserDirectory;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Modules\Admin\Support\Filament\ResourceTableColumns;
use Modules\Admin\Support\Filament\ResourceTableFilters;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages;
use Modules\Store\Models\Store;

class StoreResource extends Resource
{
    protected static ?string $model = Store::class;

    protected static ?string $recordTitleAttribute = 'name';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-building-storefront';

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): string
    {
        return __('store::messages.admin_group');
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) Store::pendingReviewCount() ?: null;
    }

    public static function getModelLabel(): string
    {
        return __('store::messages.store');
    }

    public static function getPluralModelLabel(): string
    {
        return __('store::messages.stores');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextEntry::make('status')
                ->label(__('store::messages.status'))
                ->badge()
                ->color(self::statusColor(...))
                ->formatStateUsing(self::statusLabel(...)),
            TextEntry::make('user_id')
                ->label(__('store::messages.owner'))
                ->formatStateUsing(static fn (int $state): string => UserDirectory::nameFor($state)),
            TextInput::make('name')->label(__('store::messages.store_name'))->required()->maxLength(120),
            TextInput::make('phone')->label(__('user::messages.phone'))->tel()->required()->maxLength(32),
            Textarea::make('description')->label(__('store::messages.description'))->rows(3)->maxLength(500)->columnSpanFull(),
            TextInput::make('address')->label(__('store::messages.street'))->required()->maxLength(255)->columnSpanFull(),
            TextInput::make('minimum_order')->label(__('store::messages.minimum_order'))->numeric()->minValue(0)->required(),
            TextInput::make('delivery_minutes')->label(__('store::messages.delivery_time'))->integer()->minValue(10)->maxValue(240)->required(),
            TextInput::make('delivery_fee')->label(__('store::messages.delivery_fee'))->numeric()->minValue(0)->required(),
            TextInput::make('free_delivery_over')->label(__('store::messages.free_delivery_over'))->numeric()->minValue(1),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ResourceTableFilters::layout($table->columns([
            ResourceTableColumns::id(),
            TextColumn::make('name')->label(__('store::messages.store_name'))->searchable()->sortable(),
            TextColumn::make('type')->label(__('store::messages.store_type'))->formatStateUsing(static fn (string $state): string => __('store::messages.type_'.$state)),
            TextColumn::make('status')
                ->label(__('store::messages.status'))
                ->badge()
                ->color(self::statusColor(...))
                ->formatStateUsing(self::statusLabel(...))
                ->sortable(),
            TextColumn::make('district')->label(__('kktc::web.village'))->searchable(),
            TextColumn::make('phone')->label(__('user::messages.phone')),
            TextColumn::make('products_count')->label(__('store::messages.products_market'))->counts('products'),
            TextColumn::make('rating_average')
                ->label(__('store::messages.rating'))
                ->state(static fn (Store $record): ?string => $record->getAttribute('rating_count') > 0 ? $record->getAttribute('rating_average') : null)
                ->placeholder('—')
                ->sortable(),
            ResourceTableColumns::createdAtHidden(),
        ])->defaultSort('id', 'desc'), [
            ResourceTableFilters::options('status', self::labels(Store::statuses(), 'store_status_'), __('store::messages.status')),
            ResourceTableFilters::options('type', self::labels(Store::types(), 'type_'), __('store::messages.store_type')),
            ResourceTableFilters::user('user_id', __('store::messages.owner')),
            ResourceTableFilters::dateRange(),
        ])->recordActions([...self::statusActions(), EditAction::make()]);
    }

    public static function statusActions(): array
    {
        return [
            Action::make('approve')
                ->label(__('store::messages.approve'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(static fn (Store $record): bool => ! $record->trashed() && ! $record->isApproved())
                ->action(static fn (Store $record) => $record->approve()),
            Action::make('suspend')
                ->label(__('store::messages.suspend'))
                ->modalHeading(__('store::messages.suspend_confirm'))
                ->icon('heroicon-o-no-symbol')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(static fn (Store $record): bool => ! $record->trashed() && $record->isApproved())
                ->action(static fn (Store $record) => $record->suspend()),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStores::route('/'),
            'edit' => Pages\EditStore::route('/{record}/edit'),
        ];
    }

    private static function labels(array $values, string $prefix): array
    {
        return array_combine($values, array_map(static fn (string $value): string => __('store::messages.'.$prefix.$value), $values));
    }

    private static function statusLabel(string $state): string
    {
        return __('store::messages.store_status_'.$state);
    }

    private static function statusColor(string $state): string
    {
        return match ($state) {
            Store::STATUS_APPROVED => 'success',
            Store::STATUS_SUSPENDED => 'danger',
            default => 'warning',
        };
    }
}
