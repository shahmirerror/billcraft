<?php

namespace App\Filament\Resources\Invoices\Schemas;

use App\Enums\InvoiceStatus;
use App\Models\Company;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class InvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Invoice')
                    ->columns(2)
                    ->schema([
                        Select::make('client_id')
                            ->relationship('client', 'name')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('number')
                            ->disabled()
                            ->dehydrated(false)
                            ->placeholder('Assigned automatically on creation'),
                        Select::make('status')
                            ->options(InvoiceStatus::class)
                            ->default(InvoiceStatus::Draft->value)
                            ->required(),
                        TextInput::make('currency')
                            ->default(fn () => Company::query()->value('currency') ?? 'EUR')
                            ->maxLength(3)
                            ->required(),
                        DatePicker::make('issued_at')
                            ->default(now()),
                        DatePicker::make('due_at')
                            ->default(now()->addDays(14)),
                        TextInput::make('tax_rate')
                            ->label('Tax rate (%)')
                            ->numeric()
                            ->default(0)
                            ->minValue(0)
                            ->maxValue(100)
                            ->required(),
                    ]),
                Section::make('Line items')
                    ->description('Amounts recalculate automatically from quantity × unit price.')
                    ->schema([
                        Repeater::make('items')
                            ->relationship()
                            ->schema([
                                TextInput::make('description')
                                    ->required()
                                    ->columnSpan(6),
                                TextInput::make('quantity')
                                    ->numeric()
                                    ->default(1)
                                    ->minValue(0)
                                    ->required()
                                    ->columnSpan(2),
                                TextInput::make('unit_price')
                                    ->label('Unit price')
                                    ->numeric()
                                    ->prefix('€')
                                    ->required()
                                    ->columnSpan(3)
                                    // Stored as integer cents; edited in currency units.
                                    ->formatStateUsing(fn ($state) => $state !== null ? number_format(((int) $state) / 100, 2, '.', '') : null)
                                    ->dehydrateStateUsing(fn ($state) => (int) round(((float) $state) * 100)),
                            ])
                            ->columns(11)
                            ->defaultItems(1)
                            ->addActionLabel('Add line item')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
