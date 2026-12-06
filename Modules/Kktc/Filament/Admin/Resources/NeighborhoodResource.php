<?php

declare(strict_types=1);

namespace Modules\Kktc\Filament\Admin\Resources;

use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Modules\Admin\Support\Filament\ResourceTableActions;
use Modules\Admin\Support\Filament\ResourceTableColumns;
use Modules\Admin\Support\Filament\ResourceTableFilters;
use Modules\Kktc\Filament\Admin\Resources\NeighborhoodResource\Pages;
use Modules\Kktc\Models\Neighborhood;
use Modules\Kktc\Support\KktcLocations;
use UnitEnum;

class NeighborhoodResource extends Resource
{
    protected static ?string $model = Neighborhood::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-map-pin';

    protected static string|UnitEnum|null $navigationGroup = 'Location';

    protected static ?int $navigationSort = 5;

    public static function getModelLabel(): string
    {
        return __('kktc::web.neighborhood');
    }

    public static function getPluralModelLabel(): string
    {
        return __('kktc::web.neighborhoods');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->schema([
            TextInput::make('name')->label(__('kktc::web.name'))->required()->maxLength(120),
            Select::make('district_id')
                ->label(__('kktc::web.village'))
                ->options(fn (): array => KktcLocations::adminDistrictOptions())
                ->searchable()
                ->required(),
            Toggle::make('is_active')->label(__('kktc::web.active'))->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return ResourceTableFilters::layout($table->columns([
            ResourceTableColumns::id(),
            TextColumn::make('name')->label(__('kktc::web.name'))->searchable()->sortable(),
            TextColumn::make('district.name')->label(__('kktc::web.village'))->sortable(),
            ResourceTableColumns::activeIcon(),
            ResourceTableColumns::createdAtHidden(),
        ])->defaultSort('name'), [
            SelectFilter::make('district_id')
                ->label(__('kktc::web.village'))
                ->options(fn (): array => KktcLocations::adminDistrictOptions())
                ->searchable(),
            TernaryFilter::make('is_active')->label(__('kktc::web.active')),
        ])->actions(ResourceTableActions::editDelete());
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListNeighborhoods::route('/'),
            'create' => Pages\CreateNeighborhood::route('/create'),
            'edit' => Pages\EditNeighborhood::route('/{record}/edit'),
        ];
    }
}
