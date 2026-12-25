<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Enums\StudentStatusCode;
use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Models\Academic\StudentSemesterStatus;
use App\Models\Academic\StudentStudyStopRequest;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\StudentSemesterRecalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rules\Unique;

/**
 * Dedicated left sub-navigation page ("Status Semester") for StudentResource displaying the
 * pinned 3-column Student Summary Header Card above the native "Data per Semester Mahasiswa" table.
 */
class ManageStudentSemesters extends ManageRelatedRecords
{
    protected static string $resource = StudentResource::class;

    protected static string $relationship = 'semesterStatuses';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.semester_status');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.semester_statuses.heading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.students.sub_navigation.semester_status');
    }

    /**
     * Authorize access using the parent StudentResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    protected function canCreate(): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Student && StudentResource::canEdit($owner);
    }

    protected function canEdit(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Student && StudentResource::canEdit($owner);
    }

    protected function canDelete(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Student && StudentResource::canEdit($owner);
    }

    protected function canView(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof Student && StudentResource::canView($owner);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.students.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('editStudent')
                ->label(__('academic.students.edit_title'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (): bool => $this->canCreate())
                ->url(fn (): string => StudentResource::getUrl('edit', ['record' => $this->getOwnerRecord()], panel: 'academic')),
        ];
    }

    /**
     * Render the exact same 3-column Student Summary Header Card pinned above the semester table.
     */
    public function studentSummaryInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                StudentResource::buildHeaderInfolistSection(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('studentSummaryInfolist'),
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components($this->semesterStatusFormComponents());
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components($this->semesterStatusInfolistComponents());
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.semester_statuses.heading'))
            ->modelLabel(__('academic.semester_statuses.model_label'))
            ->pluralModelLabel(__('academic.semester_statuses.plural_model_label'))
            ->modifyQueryUsing(static function (Builder $query): Builder {
                return $query
                    ->select('student_semester_statuses.*')
                    ->leftJoin('ref_academic_periods', 'ref_academic_periods.id', '=', 'student_semester_statuses.ref_academic_period_id')
                    ->with(['academicPeriod', 'academicAdvisor'])
                    ->orderBy('ref_academic_periods.code')
                    ->orderBy('student_semester_statuses.semester_number')
                    ->orderBy('student_semester_statuses.id');
            })
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.semester_statuses.columns.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.semester_statuses.columns.period'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('semester_number')
                    ->label(__('academic.semester_statuses.columns.smt'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('status_code')
                    ->label(__('academic.semester_statuses.columns.status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('semester_credits')
                    ->label(__('academic.semester_statuses.columns.sks'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('ips')
                    ->label(__('academic.semester_statuses.columns.ips'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),
                TextColumn::make('attempted_credits')
                    ->label(__('academic.semester_statuses.columns.attempted_credits'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('total_credits')
                    ->label(__('academic.semester_statuses.columns.total_credits'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('passed_credits')
                    ->label(__('academic.semester_statuses.columns.passed_credits'))
                    ->numeric()
                    ->alignCenter(),
                TextColumn::make('total_ipk')
                    ->label(__('academic.semester_statuses.columns.total_ipk'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),
                TextColumn::make('passed_ipk')
                    ->label(__('academic.semester_statuses.columns.passed_ipk'))
                    ->numeric(decimalPlaces: 2)
                    ->alignEnd(),
                TextColumn::make('notes')
                    ->label(__('academic.semester_statuses.columns.notes'))
                    ->placeholder('-')
                    ->limit(36)
                    ->tooltip(static fn (StudentSemesterStatus $record): ?string => filled($record->notes) ? (string) $record->notes : null),
            ])
            ->headerActions([
                Action::make('recalculate')
                    ->label(__('academic.semester_statuses.actions.recalculate'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedArrowPath)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.semester_statuses.modals.recalculate_heading'))
                    ->modalDescription(__('academic.semester_statuses.modals.recalculate_description'))
                    ->visible(fn (): bool => $this->canCreate())
                    ->action(function (): void {
                        /** @var Student $student */
                        $student = $this->getOwnerRecord();

                        app(StudentSemesterRecalculationService::class)->recalculateForStudent($student);

                        $this->refreshOwnerStudent();

                        Notification::make()
                            ->success()
                            ->title(__('academic.semester_statuses.notifications.recalculated'))
                            ->send();
                    }),
                Action::make('create')
                    ->label(__('academic.semester_statuses.actions.create'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->visible(fn (): bool => $this->canCreate())
                    ->url(fn (): string => StudentResource::getUrl('create-semester-status', [
                        'record' => $this->getOwnerRecord(),
                    ], panel: 'academic')),
            ])
            ->recordActions([
                Action::make('printActiveCertificate')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.semester_statuses.actions.print_active_certificate'))
                    ->label(__('academic.semester_statuses.actions.print_active_certificate'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->color('info')
                    ->url(fn (StudentSemesterStatus $record): string => route('academic.students.semesters.active-certificate', [
                        'student' => $this->getOwnerRecord()->getKey(),
                        'semester' => $record->getKey(),
                    ]))
                    ->openUrlInNewTab(),
                Action::make('viewStopRequests')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.semester_statuses.actions.stop_requests'))
                    ->label(__('academic.semester_statuses.actions.stop_requests'))
                    ->icon(Heroicon::OutlinedClipboardDocumentList)
                    ->color('warning')
                    ->modalHeading(__('academic.semester_statuses.modals.stop_requests_heading'))
                    ->modalWidth('3xl')
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel(__('academic.semester_statuses.actions.close'))
                    ->schema([
                        RepeatableEntry::make('study_stop_requests')
                            ->hiddenLabel()
                            ->getStateUsing(fn (): array => $this->buildStudyStopRequestRows())
                            ->placeholder(__('academic.semester_statuses.stop_requests.empty'))
                            ->table([
                                TableColumn::make(__('academic.semester_statuses.stop_requests.request_type')),
                                TableColumn::make(__('academic.semester_statuses.stop_requests.requested_at')),
                                TableColumn::make(__('academic.semester_statuses.stop_requests.is_advisor_approved')),
                                TableColumn::make(__('academic.semester_statuses.stop_requests.is_dean_approved')),
                            ])
                            ->schema([
                                TextEntry::make('request_type')
                                    ->badge()
                                    ->color('warning'),
                                TextEntry::make('requested_at'),
                                IconEntry::make('is_advisor_approved')
                                    ->boolean(),
                                IconEntry::make('is_dean_approved')
                                    ->boolean(),
                            ]),
                    ]),
                Action::make('view')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.semester_statuses.actions.detail'))
                    ->label(__('academic.semester_statuses.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(fn (StudentSemesterStatus $record): string => StudentResource::getUrl('view-semester-status', [
                        'record' => $this->getOwnerRecord(),
                        'semesterStatus' => $record,
                    ], panel: 'academic')),
                Action::make('edit')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.semester_statuses.actions.edit'))
                    ->label(__('academic.semester_statuses.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->visible(fn (StudentSemesterStatus $record): bool => $this->canEdit($record))
                    ->url(fn (StudentSemesterStatus $record): string => StudentResource::getUrl('edit-semester-status', [
                        'record' => $this->getOwnerRecord(),
                        'semesterStatus' => $record,
                    ], panel: 'academic')),
                DeleteAction::make('delete')
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.semester_statuses.actions.delete'))
                    ->label(__('academic.semester_statuses.actions.delete'))
                    ->after(function (): void {
                        $this->refreshOwnerStudent();
                    }),
            ]);
    }

    /**
     * Build the native Filament 5 form schema used by CreateAction and EditAction modals.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function semesterStatusFormComponents(): array
    {
        return [
            Callout::make(__('academic.semester_statuses.callout_heading'))
                ->info()
                ->description(__('academic.semester_statuses.callout_guidance'))
                ->columnSpanFull(),
            Select::make('ref_academic_period_id')
                ->label(__('academic.semester_statuses.fields.period'))
                ->options(static fn (): array => AcademicPeriod::query()
                    ->orderByDesc('code')
                    ->get()
                    ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                        $period->getKey() => sprintf('%s - %s', $period->code, $period->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: StudentSemesterStatus::class,
                    column: 'ref_academic_period_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where('student_id', $this->getOwnerRecord()->getKey()),
                ),
            Select::make('status_code')
                ->label(__('academic.semester_statuses.fields.status_code'))
                ->options(StudentStatusCode::semesterStatusOptions())
                ->default(StudentStatusCode::Active->value)
                ->required(),
            Select::make('semester_number')
                ->label(__('academic.semester_statuses.fields.semester_number'))
                ->options(array_combine(range(1, 14), array_map('strval', range(1, 14))))
                ->default(fn (): int => $this->resolveNextSemesterNumber())
                ->required(),
            TextInput::make('sk_number')
                ->label(__('academic.semester_statuses.fields.sk_number'))
                ->maxLength(100)
                ->nullable(),
            DatePicker::make('sk_date')
                ->label(__('academic.semester_statuses.fields.sk_date'))
                ->nullable(),
            TextInput::make('notes')
                ->label(__('academic.semester_statuses.fields.notes'))
                ->default(fn (): ?string => $this->resolveDefaultAdvisorNote())
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
        ];
    }

    /**
     * Build the native Filament 5 infolist schema used by the Detail (ViewAction) modal.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    private function semesterStatusInfolistComponents(): array
    {
        return [
            Grid::make(2)
                ->schema([
                    TextEntry::make('academicPeriod.code')
                        ->label(__('academic.semester_statuses.fields.period'))
                        ->formatStateUsing(static fn (StudentSemesterStatus $record): string => $record->academicPeriod !== null
                            ? sprintf('%s - %s', $record->academicPeriod->code, $record->academicPeriod->name)
                            : '-'),
                    TextEntry::make('status_code')
                        ->label(__('academic.semester_statuses.fields.status_code'))
                        ->badge(),
                    TextEntry::make('semester_number')
                        ->label(__('academic.semester_statuses.fields.semester_number')),
                    TextEntry::make('sk_number')
                        ->label(__('academic.semester_statuses.fields.sk_number'))
                        ->placeholder('-'),
                    TextEntry::make('sk_date')
                        ->label(__('academic.semester_statuses.fields.sk_date'))
                        ->date('d M Y')
                        ->placeholder('-'),
                    TextEntry::make('semester_credits')
                        ->label(__('academic.semester_statuses.fields.semester_credits')),
                    TextEntry::make('ips')
                        ->label(__('academic.semester_statuses.fields.ips'))
                        ->numeric(decimalPlaces: 2),
                    TextEntry::make('total_credits')
                        ->label(__('academic.semester_statuses.fields.total_credits')),
                    TextEntry::make('total_ipk')
                        ->label(__('academic.semester_statuses.fields.total_ipk'))
                        ->numeric(decimalPlaces: 2),
                    TextEntry::make('passed_credits')
                        ->label(__('academic.semester_statuses.fields.passed_credits')),
                    TextEntry::make('passed_ipk')
                        ->label(__('academic.semester_statuses.fields.passed_ipk'))
                        ->numeric(decimalPlaces: 2),
                    TextEntry::make('notes')
                        ->label(__('academic.semester_statuses.fields.notes'))
                        ->placeholder('-')
                        ->columnSpanFull(),
                ]),
        ];
    }

    /**
     * Build clean table rows for the Study Stop Requests modal (Daftar Pengajuan Berhenti Studi).
     *
     * @return list<array{request_type: string, requested_at: string, is_advisor_approved: bool, is_dean_approved: bool}>
     */
    private function buildStudyStopRequestRows(): array
    {
        /** @var Student $student */
        $student = $this->getOwnerRecord();

        return $student->studyStopRequests()
            ->get()
            ->map(static fn (StudentStudyStopRequest $request): array => [
                'request_type' => (string) $request->request_type,
                'requested_at' => $request->requested_at !== null
                    ? $request->requested_at->translatedFormat('d M Y')
                    : '-',
                'is_advisor_approved' => (bool) $request->is_advisor_approved,
                'is_dean_approved' => (bool) $request->is_dean_approved,
            ])
            ->all();
    }

    /**
     * Refresh the owner student record and its summary relations after mutations or recalculation.
     */
    private function refreshOwnerStudent(): void
    {
        $owner = $this->getOwnerRecord();

        if ($owner instanceof Student) {
            $owner->refresh()->load(['semesterStatuses.academicPeriod', 'advisorLecturer', 'studyProgram', 'entryPeriod']);
        }
    }

    /**
     * Resolve the next sequential semester number (1..14) for the owner student.
     */
    private function resolveNextSemesterNumber(): int
    {
        /** @var Student $student */
        $student = $this->getOwnerRecord();
        $maxSemester = (int) $student->semesterStatuses()->max('semester_number');

        return min(14, max(1, $maxSemester + 1));
    }

    /**
     * Resolve default advisor name for the Keterangan field.
     */
    private function resolveDefaultAdvisorNote(): ?string
    {
        /** @var Student $student */
        $student = $this->getOwnerRecord();
        $student->loadMissing('advisorLecturer');

        return $student->advisorLecturer?->display_name;
    }
}
