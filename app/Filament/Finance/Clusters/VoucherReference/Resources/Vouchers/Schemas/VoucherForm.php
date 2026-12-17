<?php

namespace App\Filament\Finance\Clusters\VoucherReference\Resources\Vouchers\Schemas;

use App\Models\Reference\AcademicPeriod;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class VoucherForm
{
    public static function configure(Schema $schema): Schema
    {
        $generateCode = static fn (Get $get, string $operation): bool => $operation === 'create' && $get('auto_generate_code');
        $normalizeCode = static fn (?string $state): string => Str::upper(trim((string) $state));
        $defaultPeriod = static fn (): ?int => AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('code')
            ->value('id');

        return $schema->components([
            Section::make()
                ->columnSpanFull()
                ->columns(2)
                ->schema([
                    Grid::make(1)->schema([
                        TextInput::make('code')
                            ->label(__('vouchers.fields.code'))
                            ->maxLength(40)
                            ->required(static fn (Get $get, string $operation): bool => ! $generateCode($get, $operation))
                            ->disabled($generateCode)
                            ->validatedWhenNotDehydrated(false)
                            ->mutateStateForValidationUsing($normalizeCode)
                            ->dehydrateStateUsing($normalizeCode)
                            ->unique(ignoreRecord: true),
                        Checkbox::make('auto_generate_code')
                            ->label(__('vouchers.fields.auto_generate_code'))
                            ->visibleOn('create')
                            ->live()
                            ->dehydrated(false)
                            ->default(false),
                        TextInput::make('name')
                            ->label(__('vouchers.fields.name'))
                            ->required()
                            ->maxLength(150),
                        Select::make('start_period_id')
                            ->label(__('vouchers.fields.start_period_id'))
                            ->relationship('startPeriod', 'name')
                            ->searchable()
                            ->preload()
                            ->default($defaultPeriod)
                            ->required(),
                        Select::make('end_period_id')
                            ->label(__('vouchers.fields.end_period_id'))
                            ->relationship('endPeriod', 'name')
                            ->searchable()
                            ->preload()
                            ->default($defaultPeriod)
                            ->required(),
                    ]),
                    Grid::make(1)->schema([
                        DatePicker::make('expired_at')
                            ->label(__('vouchers.fields.expired_at'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->placeholder('dd-mm-yyyy')
                            ->nullable(),
                        TextInput::make('nominal_amount')
                            ->label(__('vouchers.fields.nominal_amount'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(999999999999.99)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('budget_amount')
                            ->label(__('vouchers.fields.budget_amount'))
                            ->numeric()
                            ->minValue(0)
                            ->maxValue(999999999999.99)
                            ->step(0.01)
                            ->required(),
                        TextInput::make('realized_amount')
                            ->label(__('vouchers.fields.realized_amount'))
                            ->default(0)
                            ->disabled()
                            ->dehydrated(false),
                    ]),
                ]),
        ]);
    }
}
