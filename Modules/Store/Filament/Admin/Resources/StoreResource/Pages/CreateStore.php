<?php

declare(strict_types=1);

namespace Modules\Store\Filament\Admin\Resources\StoreResource\Pages;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Schemas\Schema;
use Illuminate\Validation\Rule;
use Modules\Kktc\Support\KktcLocations;
use Modules\Site\App\Settings\GeneralSettings;
use Modules\Store\Filament\Admin\Resources\StoreResource;
use Modules\Store\Models\Store;
use Modules\User\App\Models\Profile;
use Modules\User\App\Models\User;

class CreateStore extends CreateRecord
{
    protected static string $resource = StoreResource::class;

    protected static bool $canCreateAnother = false;

    public function form(Schema $schema): Schema
    {
        return $schema->schema([
            ToggleButtons::make('type')
                ->label(__('store::messages.store_type'))
                ->options(StoreResource::typeLabels())
                ->default(Store::TYPE_RESTAURANT)
                ->inline()
                ->required()
                ->columnSpanFull(),
            TextInput::make('name')->label(__('store::messages.store_name'))->required()->minLength(2)->maxLength(120),
            TextInput::make('phone')->label(__('user::messages.phone'))->tel()->required()->rule(Profile::PHONE_RULE),
            Select::make('district_id')
                ->label(__('kktc::web.village'))
                ->options(KktcLocations::adminDistrictOptions())
                ->searchable()
                ->required(),
            TextInput::make('address')->label(__('store::messages.street'))->required()->minLength(5)->maxLength(255),
            TextInput::make('owner_name')->label(__('store::messages.owner_name'))->required()->minLength(2)->maxLength(80),
            TextInput::make('owner_email')
                ->label(__('user::messages.email'))
                ->helperText(__('store::messages.owner_email_hint'))
                ->email()
                ->required()
                ->maxLength(255)
                ->mutateStateForValidationUsing(static fn (?string $state): string => User::normalizeEmail((string) $state))
                ->rule(Rule::unique(User::class, 'email')->onlyTrashed()),
        ]);
    }

    public function getTitle(): string
    {
        return __('store::messages.new_business_account');
    }

    protected function handleRecordCreation(array $data): Store
    {
        return Store::openOnBehalf(
            ['name' => $data['owner_name'], 'email' => $data['owner_email']],
            [...$data, 'locale' => app(GeneralSettings::class)->default_language],
        );
    }

    protected function getCreatedNotification(): Notification
    {
        $owner = $this->getRecord()->owner;

        return Notification::make()
            ->success()
            ->title(__('store::messages.account_opened'))
            ->body(__($owner->wasRecentlyCreated ? 'store::messages.account_mail_sent' : 'store::messages.account_attached', ['email' => $owner->getEmail()]));
    }
}
