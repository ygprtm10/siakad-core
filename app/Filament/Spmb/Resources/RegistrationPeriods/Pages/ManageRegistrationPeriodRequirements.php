<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Enums\AdmissionDocumentStage;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use BackedEnum;
use Filament\Actions\AttachAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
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
 * Sub-navigation page managing Registration Document Requirements (Syarat Pendaftaran)
 * linked to a Registration Period.
 */
class ManageRegistrationPeriodRequirements extends ManageRelatedRecords
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'requiredDocumentTypes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.requirements');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.requirements.title'), $this->getRecordTitle());
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('admission.document_types.fields.code'))
                ->required()
                ->maxLength(40)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.registration_periods.requirements.document_type'))
                ->required()
                ->maxLength(120),
            Select::make('stage')
                ->label(__('spmb.registration_periods.requirements.stage'))
                ->options(AdmissionDocumentStage::class)
                ->default(AdmissionDocumentStage::Registration->value)
                ->required(),
            Toggle::make('is_required')
                ->label(__('spmb.registration_periods.requirements.is_required'))
                ->default(true),
            TextInput::make('notes')
                ->label(__('spmb.registration_periods.requirements.notes'))
                ->maxLength(255),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('code')
                    ->label(__('admission.document_types.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.registration_periods.requirements.document_type'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('stage')
                    ->label(__('spmb.registration_periods.requirements.stage'))
                    ->badge(),
                IconColumn::make('is_required')
                    ->label(__('spmb.registration_periods.requirements.is_required'))
                    ->boolean(),
                TextColumn::make('notes')
                    ->label(__('spmb.registration_periods.requirements.notes'))
                    ->placeholder('-'),
            ])
            ->headerActions([
                AttachAction::make()
                    ->label(__('spmb.registration_periods.requirements.attach'))
                    ->preloadRecordSelect()
                    ->schema(static fn (AttachAction $action): array => [
                        $action->getRecordSelect(),
                        Toggle::make('is_required')
                            ->label(__('spmb.registration_periods.requirements.is_required'))
                            ->default(true),
                        TextInput::make('notes')
                            ->label(__('spmb.registration_periods.requirements.notes'))
                            ->maxLength(255),
                    ]),
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DetachAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DetachBulkAction::make(),
                ]),
            ]);
    }
}
