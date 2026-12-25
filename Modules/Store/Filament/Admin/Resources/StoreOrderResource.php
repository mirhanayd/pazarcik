<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources;

use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Modules\Admin\Support\Filament\ResourceTableFilters;
use Modules\Store\Filament\Admin\Resources\StoreOrderResource\Pages;
use Modules\Store\Models\StoreOrder;
use Modules\Store\Models\StoreOrderItem;

class StoreOrderResource extends Resource
{
    protected static ?string $model = StoreOrder::class;

    protected static ?string $recordTitleAttribute = 'code';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-bag';

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): string
    {
        return __('store::messages.admin_group');
    }

    public static function getModelLabel(): string
    {
        return __('store::messages.order');
    }

    public static function getPluralModelLabel(): string
    {
        return __('store::messages.orders');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->schema([
            Section::make(__('store::messages.order'))->columns(2)->schema([
                TextEntry::make('store.name')->label(__('store::messages.store')),
                self::status(TextEntry::make('status')),
                TextEntry::make('created_at')->label(__('store::messages.placed_at'))->dateTime(),
                TextEntry::make('payment_method')->label(__('store::messages.payment'))->formatStateUsing(static fn (string $state): string => __('store::messages.payment_'.$state)),
                TextEntry::make('cancelled_by')
                    ->label(__('store::messages.reason'))
                    ->visible(static fn (StoreOrder $record): bool => $record->isCancelled())
                    ->formatStateUsing(static fn (StoreOrder $record): string => $record->cancellationLabel(null)),
                TextEntry::make('rating')->label(__('store::messages.rating'))->placeholder('—'),
                TextEntry::make('review')->label(__('store::messages.review'))->placeholder('—')->columnSpanFull(),
            ]),
            Section::make(__('store::messages.delivery_details'))->columns(2)->schema([
                TextEntry::make('customer_name')->label(__('store::messages.customer')),
                TextEntry::make('customer_phone')->label(__('user::messages.phone')),
                TextEntry::make('address')->label(__('store::messages.address')),
                TextEntry::make('district')->label(__('kktc::web.village')),
                TextEntry::make('note')->label(__('store::messages.order_note'))->placeholder('—')->columnSpanFull(),
            ]),
            RepeatableEntry::make('items')->label(__('store::messages.products_market'))->columnSpanFull()->columns(4)->schema([
                TextEntry::make('name')->label(__('store::messages.product_name')),
                TextEntry::make('choices')->label(__('store::messages.options'))->state(static fn (StoreOrderItem $record): string => $record->choicesLabel() ?: '—'),
                TextEntry::make('quantity')->label(__('store::messages.quantity')),
                TextEntry::make('total')->label(__('store::messages.total'))->numeric(2),
            ]),
            TextEntry::make('total')->label(__('store::messages.total'))->formatStateUsing(static fn (StoreOrder $record): string => $record->money('total')),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ResourceTableFilters::layout($table->columns([
            TextColumn::make('code')->label(__('store::messages.order'))->searchable()->sortable(['id']),
            TextColumn::make('store.name')->label(__('store::messages.store'))->searchable(),
            TextColumn::make('customer_name')->label(__('store::messages.customer'))->searchable(),
            TextColumn::make('total')->label(__('store::messages.total'))->formatStateUsing(static fn (StoreOrder $record): string => $record->money('total'))->sortable(),
            self::status(TextColumn::make('status')),
            TextColumn::make('rating')->label(__('store::messages.rating'))->placeholder('—')->sortable(),
            TextColumn::make('created_at')->label(__('store::messages.placed_at'))->dateTime()->sortable(),
        ])->defaultSort('id', 'desc'), [
            ResourceTableFilters::options('status', array_combine(StoreOrder::statuses(), array_map(self::statusLabel(...), StoreOrder::statuses())), __('store::messages.status')),
            SelectFilter::make('store')->label(__('store::messages.store'))->relationship('store', 'name')->searchable(),
            ResourceTableFilters::user('user_id', __('store::messages.customer')),
            ResourceTableFilters::dateRange(),
            ResourceTableFilters::numberRange('total', __('store::messages.total')),
        ])->recordActions([ViewAction::make()]);
    }

    public static function moderationActions(): array
    {
        return [
            Action::make('cancelOrder')
                ->label(__('store::messages.cancel_order'))
                ->modalHeading(__('store::messages.cancel_confirm'))
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->schema([TextInput::make('reason')->label(__('store::messages.reason'))->maxLength(200)])
                ->visible(static fn (StoreOrder $record): bool => $record->isOpen())
                ->action(static fn (StoreOrder $record, array $data) => $record->cancel(StoreOrder::ACTOR_ADMIN, $data['reason'] ?? null)),
            Action::make('removeReview')
                ->label(__('store::messages.remove_review'))
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(static fn (StoreOrder $record): bool => filled($record->getAttribute('review')))
                ->action(static fn (StoreOrder $record) => $record->removeReviewText()),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStoreOrders::route('/'),
            'view' => Pages\ViewStoreOrder::route('/{record}'),
        ];
    }

    private static function status(TextColumn|TextEntry $component): TextColumn|TextEntry
    {
        return $component
            ->label(__('store::messages.status'))
            ->badge()
            ->color(static fn (StoreOrder $record): string => match ($record->statusTone()) {
                'positive' => 'success',
                'critical' => 'danger',
                'caution' => 'warning',
                default => 'info',
            })
            ->formatStateUsing(self::statusLabel(...));
    }

    private static function statusLabel(string $state): string
    {
        return __('store::messages.status_'.$state);
    }
}
