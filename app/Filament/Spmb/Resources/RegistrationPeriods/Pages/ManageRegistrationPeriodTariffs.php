<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Sub-navigation page managing Registration Form Tariffs (Tarif Formulir) for a Registration Period.
 */
class ManageRegistrationPeriodTariffs extends ManageRelatedRecords
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'tariffs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.form_tariffs');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.tariffs.title'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('program_type')
                ->label(__('spmb.registration_periods.tariffs.program_type'))
                ->required()
                ->maxLength(50),
            TextInput::make('choice_count')
                ->label(__('spmb.registration_periods.tariffs.choice_count'))
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->maxValue(10)
                ->required(),
            TextInput::make('amount')
                ->label(__('spmb.registration_periods.tariffs.amount'))
                ->numeric()
                ->prefix('Rp')
                ->default(0)
                ->minValue(0)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('program_type')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('program_type')
                    ->label(__('spmb.registration_periods.tariffs.program_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('choice_count')
                    ->label(__('spmb.registration_periods.tariffs.choice_count'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label(__('spmb.registration_periods.tariffs.amount'))
                    ->money('IDR')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.tariffs.create')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
