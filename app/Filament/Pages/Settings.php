<?php

declare(strict_types=1);

namespace App\Filament\Pages;

use App\Enums\PanelNavigationGroup;
use App\Settings\GeneralSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Override;
use UnitEnum;

/**
 * @property-read Schema $form
 */
class Settings extends Page
{
    protected static ?string $title = 'Настройки';

    protected static ?string $slug = 'settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = PanelNavigationGroup::SITE;

    protected static ?int $navigationSort = 30;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    #[Override]
    public static function canAccess(): bool
    {
        return auth()->user()?->isAdministrator() ?? false;
    }

    public function mount(GeneralSettings $settings): void
    {
        $this->form->fill($settings->toArray());
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Контакты')
                    ->columns(2)
                    ->components([
                        TextInput::make('email')
                            ->label('Email')
                            ->helperText('Показывается внизу страниц сайта и на странице тарифов.')
                            ->email()
                            ->maxLength(255)
                            ->required(),
                        TextInput::make('phone')
                            ->label('Телефон')
                            ->helperText('Сейчас сайт получает номер, но нигде его не показывает.')
                            ->tel()
                            ->maxLength(32)
                            ->required(),
                    ]),
            ]);
    }

    #[Override]
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Сохранить')
                                ->submit('save')
                                ->keyBindings(['mod+s']),
                        ]),
                    ]),
            ]);
    }

    public function save(GeneralSettings $settings): void
    {
        $settings->fill($this->form->getState())->save();

        Notification::make()->success()->title('Сохранено')->send();
    }
}
