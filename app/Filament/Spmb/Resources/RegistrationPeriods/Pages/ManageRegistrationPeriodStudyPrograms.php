<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\StudyProgram;
use App\Services\Admission\ProgramDistributionCopyService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Sub-navigation page managing Study Program Distributions (Program Studi)
 * for a specific Registration Period with Period Summary header and Copy Data modal.
 */
class ManageRegistrationPeriodStudyPrograms extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'studyProgramDistributions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.study_programs');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.study_programs'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
            Action::make('copyData')
                ->label(__('spmb.program_distributions.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalHeading(__('spmb.program_distributions.actions.copy_modal_heading'))
                ->modalDescription(__('spmb.program_distributions.actions.copy_modal_description'))
                ->modalSubmitActionLabel(__('spmb.program_distributions.actions.copy_submit'))
                ->schema([
                    Select::make('source_track_id')
                        ->label(__('spmb.program_distributions.fields.source_track'))
                        ->options(fn (): array => $this->getOtherPeriodSelectOptions())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Toggle::make('overwrite_existing')
                        ->label(__('spmb.program_distributions.fields.overwrite_existing'))
                        ->default(false),
                ])
                ->action(function (array $data): void {
                    /** @var AdmissionTrack $targetTrack */
                    $targetTrack = $this->getOwnerRecord();
                    $sourceTrack = AdmissionTrack::query()->findOrFail((int) $data['source_track_id']);

                    try {
                        $result = app(ProgramDistributionCopyService::class)->copyFromTrack(
                            sourceTrack: $sourceTrack,
                            targetTrack: $targetTrack,
                            overwriteExisting: (bool) ($data['overwrite_existing'] ?? false),
                        );

                        Notification::make()
                            ->title(__('spmb.program_distributions.notifications.copied', [
                                'created' => $result['created'],
                                'updated' => $result['updated'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->success()
                            ->send();
                    } catch (AdmissionException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            CreateAction::make()
                ->label(__('spmb.registration_periods.study_programs.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $this->buildPeriodSubTabContent($schema);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_study_program_id')
                ->label(__('spmb.program_distributions.fields.study_program'))
                ->options(static fn (): array => StudyProgram::query()
                    ->withoutUnitScope()
                    ->where('is_active', true)
                    ->orderBy('degree_level')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(static fn (StudyProgram $program): array => [
                        $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackStudyProgram::class,
                    column: 'ref_study_program_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                        'admission_track_id',
                        $this->getOwnerRecord()->getKey(),
                    ),
                ),
            Select::make('ref_program_type_id')
                ->label(__('spmb.registration_periods.study_programs.fields.program_type'))
                ->relationship('programType', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                ->getOptionLabelFromRecordUsing(static fn (RefProgramType $record): string => $record->is_ipc
                    ? sprintf('%s — %s (IPC)', $record->code, $record->name)
                    : sprintf('%s — %s', $record->code, $record->name))
                ->searchable(['code', 'name'])
                ->preload()
                ->required(),
            TextInput::make('quota')
                ->label(__('spmb.program_distributions.fields.quota'))
                ->numeric()
                ->default(50)
                ->minValue(0)
                ->required(),
            TextInput::make('passing_grade')
                ->label(__('spmb.program_distributions.fields.passing_grade'))
                ->numeric()
                ->default(60.00)
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            TextInput::make('nim_prefix')
                ->label(__('spmb.program_distributions.fields.nim_prefix'))
                ->maxLength(20),
            TextInput::make('nim_sequence_digits')
                ->label(__('spmb.program_distributions.fields.nim_sequence_digits'))
                ->numeric()
                ->default(3)
                ->minValue(1)
                ->maxValue(10)
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with(['studyProgram', 'programType']))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('formatted_program_name')
                    ->label(__('spmb.program_distributions.columns.study_program'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                        'studyProgram',
                        static fn (Builder $programQuery): Builder => $programQuery->withoutUnitScope()
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%"),
                    )),
                TextColumn::make('program_type_label')
                    ->label(__('spmb.registration_periods.study_programs.columns.program_type'))
                    ->state(static fn (AdmissionTrackStudyProgram $record): string => $record->programType?->name ?? (string) $record->choice_type)
                    ->badge(),
                TextColumn::make('quota')
                    ->label(__('spmb.program_distributions.columns.quota'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('passing_grade')
                    ->label(__('spmb.program_distributions.columns.passing_grade'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->sortable(),
                TextColumn::make('nim_prefix')
                    ->label(__('spmb.program_distributions.columns.nim_prefix'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state) ? $state.'***' : '-')
                    ->placeholder('-'),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
