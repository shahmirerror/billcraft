<?php

namespace App\Filament\Pages;

use App\Models\Company;
use BackedEnum;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Owner-only workspace settings for the single Company record.
 */
class ManageCompany extends Page
{
    protected string $view = 'filament.pages.manage-company';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?string $title = 'Company settings';

    protected static ?string $navigationLabel = 'Company settings';

    protected static ?int $navigationSort = 90;

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->form->fill(Company::current()?->attributesToArray() ?? []);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->model(Company::current())
            ->statePath('data')
            ->components([
                Section::make('Workspace')
                    ->description('These details appear on invoices and drive numbering.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required(),
                        TextInput::make('currency')
                            ->maxLength(3)
                            ->required(),
                        TextInput::make('invoice_prefix')
                            ->label('Invoice prefix')
                            ->maxLength(12)
                            ->required(),
                        FileUpload::make('logo_path')
                            ->label('Logo')
                            ->image()
                            ->disk('s3')
                            ->directory('logos')
                            ->columnSpanFull(),
                        Textarea::make('address')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        Company::current()?->update($this->form->getState());

        Notification::make()
            ->title('Company settings saved')
            ->success()
            ->send();
    }
}
