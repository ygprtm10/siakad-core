<?php

namespace App\Filament\Academic\Resources\OutcomeManagements\Pages;

use App\Filament\Academic\Resources\OutcomeManagements\OutcomeManagementResource;
use App\Models\Academic\StudyProgramCurriculum;
use App\Models\Academic\StudyProgramGraduateProfile;
use App\Services\Academic\GraduateProfileExcelService;
use App\Services\Academic\OutcomeManagementService;
use App\Services\Academic\StudyProgramCurriculumService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\View as SchemaView;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Throwable;
use UnexpectedValueException;

/**
 * Detail Page 1: Manajemen PL ({record}/manajemen-pl) inside OutcomeManagementResource
 * left record sub-navigation. Provides a native Filament 5 table for Graduate Profiles (PL),
 * Create/Edit modals, Excel Import Data modal (Unduh Template, Unduh Data PL, .xlsx upload),
 * and Salin Data PL modal.
 */
class ManageGraduateProfiles extends Page implements HasTable
{
    use InteractsWithRecord;
    use InteractsWithTable;

    protected static string $resource = OutcomeManagementResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected string $view = 'filament.academic.pages.outcome-managements.manage-graduate-profiles';

    public static function getNavigationLabel(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.graduate_profiles');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.outcome_management.pl.title');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.curriculum_management.outcome_management.sub_navigation.graduate_profiles');
    }

    /**
     * Authorize access using the parent OutcomeManagementResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof StudyProgramCurriculum) {
            return false;
        }

        return OutcomeManagementResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        if ($this->record instanceof StudyProgramCurriculum) {
            $this->record->loadMissing('studyProgram');
        }
    }

    /**
     * Prepare logic-free Curriculum Summary Strip payload for Blade rendering.
     *
     * @return array<string, mixed>
     */
    public function getSummaryStripData(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return app(StudyProgramCurriculumService::class)->buildSummaryStripData($curriculum);
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return [
            Action::make('backToList')
                ->label(__('academic.curriculum_management.outcome_management.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => OutcomeManagementResource::getUrl('index')),

            Action::make('createProfile')
                ->label(__('academic.curriculum_management.outcome_management.actions.add_data'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes())
                ->modalHeading(__('academic.curriculum_management.outcome_management.pl.modals.create_heading'))
                ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                ->schema($this->buildProfileFormSchema($curriculum, null))
                ->action(function (array $data, OutcomeManagementService $service) use ($curriculum): void {
                    abort_unless(OutcomeManagementResource::canManageOutcomes(), 403);

                    $service->createGraduateProfile($curriculum, $data);

                    Notification::make()
                        ->success()
                        ->title(__('academic.curriculum_management.outcome_management.pl.notifications.created'))
                        ->send();

                    $this->resetTable();
                }),

            ActionGroup::make([
                Action::make('importProfiles')
                    ->label(__('academic.curriculum_management.outcome_management.actions.import_data'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->modalHeading(__('academic.curriculum_management.outcome_management.pl.import.modal_heading'))
                    ->modalWidth('2xl')
                    ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.import_data'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        SchemaView::make('filament.academic.components.pl-import-instructions'),

                        Actions::make([
                            Action::make('downloadPlTemplate')
                                ->label(__('academic.curriculum_management.outcome_management.pl.import.download_template'))
                                ->icon(Heroicon::OutlinedArrowDownTray)
                                ->color('info')
                                ->url(static fn (): string => route('academic.outcomes.pl.template', [
                                    'curriculum' => $curriculum->getKey(),
                                ])),

                            Action::make('downloadPlData')
                                ->label(__('academic.curriculum_management.outcome_management.pl.import.download_existing'))
                                ->icon(Heroicon::OutlinedDocumentArrowDown)
                                ->color('info')
                                ->url(static fn (): string => route('academic.outcomes.pl.export', [
                                    'curriculum' => $curriculum->getKey(),
                                ])),
                        ]),

                        FileUpload::make('file')
                            ->label(__('academic.curriculum_management.outcome_management.pl.import.upload_file'))
                            ->disk('local')
                            ->directory('tmp-pl-imports')
                            ->visibility('private')
                            ->preventFilePathTampering()
                            ->acceptedFileTypes([
                                GraduateProfileExcelService::MIME_TYPE_XLSX,
                            ])
                            ->maxSize(2048)
                            ->required()
                            ->helperText(__('academic.curriculum_management.outcome_management.pl.import.file_helper')),
                    ])
                    ->action(function (array $data, GraduateProfileExcelService $excelService) use ($curriculum): void {
                        abort_unless(OutcomeManagementResource::canManageOutcomes(), 403);

                        $relativePath = (string) ($data['file'] ?? '');
                        $disk = Storage::disk('local');

                        try {
                            $result = $excelService->importForCurriculum($curriculum, $disk->path($relativePath));
                        } catch (UnexpectedValueException $exception) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.outcome_management.pl.notifications.import_failed'))
                                ->body($exception->getMessage())
                                ->send();

                            return;
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.outcome_management.pl.notifications.import_failed'))
                                ->body(__('academic.curriculum_management.outcome_management.pl.import.invalid_workbook'))
                                ->send();

                            return;
                        } finally {
                            if ($relativePath !== '' && $disk->exists($relativePath)) {
                                $disk->delete($relativePath);
                            }
                        }

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.outcome_management.pl.notifications.import_summary', [
                                'imported' => $result['imported'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['errors'] !== []) {
                            $preview = array_slice($result['errors'], 0, 5);
                            $remaining = count($result['errors']) - count($preview);

                            if ($remaining > 0) {
                                $preview[] = __('academic.curriculum_management.outcome_management.pl.import.more_errors', [
                                    'count' => $remaining,
                                ]);
                            }

                            $notification
                                ->warning()
                                ->persistent()
                                ->body(implode("\n", $preview));
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                        $this->resetTable();
                    }),

                Action::make('copyProfiles')
                    ->label(__('academic.curriculum_management.outcome_management.actions.copy_data'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->modalHeading(__('academic.curriculum_management.outcome_management.pl.copy_modal.heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.copy_data'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        SchemaView::make('filament.academic.components.pl-copy-target-info')
                            ->viewData([
                                'curriculumYear' => (string) $curriculum->curriculum_year,
                                'studyProgramName' => (string) ($curriculum->studyProgram?->formatted_name ?: '-'),
                            ]),

                        Select::make('source_year')
                            ->label(__('academic.curriculum_management.outcome_management.pl.copy_modal.source_year'))
                            ->options(static fn (): array => app(OutcomeManagementService::class)->getCopySourceYearOptions($curriculum))
                            ->placeholder(__('academic.curriculum_management.outcome_management.pl.copy_modal.source_year_placeholder'))
                            ->searchable()
                            ->native(false)
                            ->required(),
                    ])
                    ->action(function (array $data, OutcomeManagementService $service) use ($curriculum): void {
                        abort_unless(OutcomeManagementResource::canManageOutcomes(), 403);

                        $sourceYear = (string) ($data['source_year'] ?? '');

                        try {
                            $result = $service->copyGraduateProfiles($curriculum, $sourceYear);
                        } catch (InvalidArgumentException $exception) {
                            Notification::make()
                                ->warning()
                                ->title($exception->getMessage())
                                ->send();

                            return;
                        }

                        if (! $result['source_found'] || $result['copied'] === 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.curriculum_management.outcome_management.pl.notifications.copy_empty', [
                                    'year' => $sourceYear,
                                ]))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('academic.curriculum_management.outcome_management.pl.notifications.copied', [
                                'count' => $result['copied'],
                                'year' => $sourceYear,
                            ]))
                            ->send();

                        $this->resetTable();
                    }),
            ])
                ->label(__('academic.curriculum_management.outcome_management.actions.action_menu'))
                ->icon(Heroicon::OutlinedEllipsisVertical)
                ->color('warning')
                ->button()
                ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes()),
        ];
    }

    /**
     * Native Filament 5 table listing Graduate Profiles (PL) for the current curriculum.
     */
    public function table(Table $table): Table
    {
        /** @var StudyProgramCurriculum $curriculum */
        $curriculum = $this->record;

        return $table
            ->query(fn (): Builder => StudyProgramGraduateProfile::query()
                ->where('study_program_curriculum_id', $curriculum->getKey())
                ->orderBy('sort_order')
                ->orderBy('code'))
            ->paginated([25, 50, 'all'])
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.curriculum_management.outcome_management.pl.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('academic.curriculum_management.outcome_management.pl.columns.name'))
                    ->weight(FontWeight::Medium)
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('description_id')
                    ->label(__('academic.curriculum_management.outcome_management.pl.columns.description'))
                    ->description(static fn (StudyProgramGraduateProfile $record): ?string => filled($record->description_en)
                        ? (string) $record->description_en
                        : null)
                    ->wrap()
                    ->searchable(),

                TextColumn::make('profession')
                    ->label(__('academic.curriculum_management.outcome_management.pl.columns.profession'))
                    ->wrap()
                    ->searchable(),
            ])
            ->recordActions([
                Action::make('editProfile')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.outcome_management.actions.edit'))
                    ->tooltip(__('academic.curriculum_management.outcome_management.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes())
                    ->modalHeading(__('academic.curriculum_management.outcome_management.pl.modals.edit_heading'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.outcome_management.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.outcome_management.actions.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->fillForm(static fn (StudyProgramGraduateProfile $record): array => [
                        'code' => (string) $record->code,
                        'name' => (string) $record->name,
                        'description_id' => (string) $record->description_id,
                        'description_en' => $record->description_en,
                        'profession' => (string) $record->profession,
                    ])
                    ->schema(fn (StudyProgramGraduateProfile $record): array => $this->buildProfileFormSchema(
                        curriculum: $curriculum,
                        ignoreId: (int) $record->getKey(),
                    ))
                    ->action(function (StudyProgramGraduateProfile $record, array $data, OutcomeManagementService $service): void {
                        abort_unless(OutcomeManagementResource::canManageOutcomes(), 403);

                        $service->updateGraduateProfile($record, $data);

                        Notification::make()
                            ->success()
                            ->title(__('academic.curriculum_management.outcome_management.pl.notifications.updated'))
                            ->send();
                    }),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.curriculum_management.outcome_management.actions.delete'))
                    ->tooltip(__('academic.curriculum_management.outcome_management.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(static fn (): bool => OutcomeManagementResource::canManageOutcomes()),
            ])
            ->emptyStateHeading(__('academic.curriculum_management.outcome_management.pl.empty.heading'))
            ->emptyStateDescription(__('academic.curriculum_management.outcome_management.pl.empty.description'));
    }

    /**
     * Build the 5-field Graduate Profile modal form schema shared by Create and Edit modals.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function buildProfileFormSchema(StudyProgramCurriculum $curriculum, ?int $ignoreId): array
    {
        return [
            TextInput::make('code')
                ->label(__('academic.curriculum_management.outcome_management.pl.fields.code'))
                ->placeholder(__('academic.curriculum_management.outcome_management.pl.placeholders.code'))
                ->maxLength(30)
                ->required()
                ->rule(
                    Rule::unique('study_program_graduate_profiles', 'code')
                        ->where('study_program_curriculum_id', $curriculum->getKey())
                        ->ignore($ignoreId),
                )
                ->validationMessages([
                    'unique' => __('academic.curriculum_management.outcome_management.pl.validation.duplicate_code'),
                ]),

            TextInput::make('name')
                ->label(__('academic.curriculum_management.outcome_management.pl.fields.name'))
                ->placeholder(__('academic.curriculum_management.outcome_management.pl.placeholders.name'))
                ->maxLength(180)
                ->required(),

            Textarea::make('description_id')
                ->label(__('academic.curriculum_management.outcome_management.pl.fields.description_id'))
                ->rows(3)
                ->required(),

            Textarea::make('description_en')
                ->label(__('academic.curriculum_management.outcome_management.pl.fields.description_en'))
                ->rows(3)
                ->nullable(),

            Textarea::make('profession')
                ->label(__('academic.curriculum_management.outcome_management.pl.fields.profession'))
                ->rows(2)
                ->required(),
        ];
    }
}
