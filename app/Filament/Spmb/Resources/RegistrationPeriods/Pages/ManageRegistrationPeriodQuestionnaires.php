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
use Filament\Forms\Components\Toggle;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Sub-navigation page managing Registration Questionnaires (Kuesioner) for a Registration Period.
 */
class ManageRegistrationPeriodQuestionnaires extends ManageRelatedRecords
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'questionnaires';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.questionnaires');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.questionnaires.title'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('question')
                ->label(__('spmb.registration_periods.questionnaires.question'))
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            TextInput::make('sort_order')
                ->label(__('spmb.registration_periods.questionnaires.sort_order'))
                ->numeric()
                ->default(1)
                ->minValue(1)
                ->required(),
            Toggle::make('is_required')
                ->label(__('spmb.registration_periods.questionnaires.is_required'))
                ->default(true),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->recordTitleAttribute('question')
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('spmb.registration_periods.questionnaires.sort_order'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('question')
                    ->label(__('spmb.registration_periods.questionnaires.question'))
                    ->searchable()
                    ->wrap(),
                IconColumn::make('is_required')
                    ->label(__('spmb.registration_periods.questionnaires.is_required'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.questionnaires.create')),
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
