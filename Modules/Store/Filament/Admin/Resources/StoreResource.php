<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources;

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
use Illuminate\Database\Eloquent\Builder;
use Modules\Admin\Support\Filament\ResourceTableColumns;
use Modules\Admin\Support\Filament\ResourceTableFilters;
use Modules\Store\Filament\Admin\Resources\StoreResource\Pages;
use Modules\Store\Models\Store;
use Modules\Store\Support\Money;
use Modules\Store\Support\SalesReport;
use Modules\User\App\Models\User;
use STS\FilamentImpersonate\Actions\Impersonate;

class StoreResource extends Resource
{
    private const REPORT_DAYS = 30;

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

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextEntry::make('status')
                ->label(__('store::messages.status'))
                ->badge()
                ->color(self::statusColor(...))
                ->formatStateUsing(self::statusLabel(...)),
            TextEntry::make('owner.name')
                ->label(__('store::messages.owner'))
                ->placeholder('—')
                ->helperText(static fn (Store $record): ?string => $record->owner?->getEmail()),
            TextEntry::make('sales')
                ->label(__('store::messages.last_days', ['count' => self::REPORT_DAYS]))
                ->state(self::salesSummary(...)),
            TextEntry::make('rating_average')
                ->label(__('store::messages.rating'))
                ->state(self::ratingSummary(...))
                ->placeholder('—'),
            TextEntry::make('review_note')
                ->label(__('store::messages.setup_note'))
                ->visible(static fn (Store $record): bool => filled($record->getAttribute('review_note')))
                ->columnSpanFull(),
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
        return ResourceTableFilters::layout($table->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('owner.roles')->withTotals())->columns([
            ResourceTableColumns::id()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('name')
                ->label(__('store::messages.store_name'))
                ->description(static fn (Store $record): string => __('store::messages.type_'.$record->getAttribute('type')).' · '.$record->getAttribute('district'))
                ->searchable()
                ->sortable(),
            TextColumn::make('status')
                ->label(__('store::messages.status'))
                ->badge()
                ->color(self::statusColor(...))
                ->formatStateUsing(self::statusLabel(...))
                ->sortable(),
            TextColumn::make('owner.name')
                ->label(__('store::messages.owner'))
                ->description(static fn (Store $record): ?string => $record->owner?->getEmail())
                ->placeholder('—'),
            TextColumn::make('phone')->label(__('user::messages.phone'))->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('district')->label(__('kktc::web.village'))->searchable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('products_count')->label(__('store::messages.products_market'))->sortable()->toggleable(isToggledHiddenByDefault: true),
            TextColumn::make('orders_count')->label(__('store::messages.orders_total'))->sortable(),
            TextColumn::make('revenue')
                ->label(__('store::messages.revenue'))
                ->state(static fn (Store $record): string => Money::label($record->getAttribute('revenue'), (string) $record->getAttribute('currency')))
                ->sortable(),
            TextColumn::make('rating_average')
                ->label(__('store::messages.rating'))
                ->state(self::ratingSummary(...))
                ->placeholder('—')
                ->sortable(),
            ResourceTableColumns::createdAtHidden(),
        ])->defaultSort('id', 'desc'), [
            ResourceTableFilters::options('status', self::labels(Store::statuses(), 'store_status_'), __('store::messages.status')),
            ResourceTableFilters::options('type', self::typeLabels(), __('store::messages.store_type')),
            ResourceTableFilters::user('user_id', __('store::messages.owner')),
            ResourceTableFilters::dateRange(),
        ])->recordActions([...self::controlPanelActions(), EditAction::make()]);
    }

    public static function controlPanelActions(): array
    {
        return [
            Impersonate::make('controlPanel')
                ->label(__('store::messages.control_panel'))
                ->icon('heroicon-o-squares-2x2')
                ->impersonateRecord(static fn (Store $record): ?User => $record->trashed() ? null : $record->owner)
                ->redirectTo(static fn (Store $record): string => route('business.show', $record))
                ->backTo(static fn (Store $record): string => self::getUrl('edit', ['record' => $record])),
            Action::make('ownControlPanel')
                ->label(__('store::messages.control_panel'))
                ->icon('heroicon-o-squares-2x2')
                ->visible(static fn (Store $record): bool => ! $record->trashed() && $record->isOwnedBy(auth()->id()))
                ->url(static fn (Store $record): string => route('business.show', $record)),
        ];
    }

    public static function statusActions(): array
    {
        return [
            Action::make('approve')
                ->label(__('store::messages.approve'))
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(static fn (Store $record): bool => $record->canBeApproved())
                ->action(static fn (Store $record) => $record->approve()),
            Action::make('sendBack')
                ->label(__('store::messages.send_back'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('gray')
                ->schema([Textarea::make('note')->label(__('store::messages.setup_note'))->required()->maxLength(300)])
                ->visible(static fn (Store $record): bool => ! $record->trashed() && $record->isPending())
                ->action(static fn (Store $record, array $data) => $record->sendBack($data['note'])),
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
            'create' => Pages\CreateStore::route('/create'),
            'edit' => Pages\EditStore::route('/{record}/edit'),
        ];
    }

    public static function typeLabels(): array
    {
        return self::labels(Store::types(), 'type_');
    }

    private static function salesSummary(Store $record): string
    {
        $report = SalesReport::for($record, self::REPORT_DAYS);
        $orders = $report->total('orders');

        return trans_choice('store::messages.orders_count', $orders, ['count' => $orders]).' · '.$report->money($report->total('revenue'));
    }

    private static function ratingSummary(Store $record): ?string
    {
        $count = (int) $record->getAttribute('rating_count');

        return $count > 0 ? $record->ratingLabel().' ('.$count.')' : null;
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
            Store::STATUS_DRAFT => 'gray',
            default => 'warning',
        };
    }
}
