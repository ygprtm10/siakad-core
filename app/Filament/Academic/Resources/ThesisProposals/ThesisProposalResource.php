<?php

namespace App\Filament\Academic\Resources\ThesisProposals;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ApproveThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposalExam;
use App\Filament\Academic\Resources\ThesisProposals\Pages\CreateThesisProposalSupervision;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposalExam;
use App\Filament\Academic\Resources\ThesisProposals\Pages\EditThesisProposalSupervision;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ListThesisProposals;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalConsultations;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalExamScores;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalExams;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalFinalScores;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalRequirements;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ManageThesisProposalSupervisions;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ViewThesisProposal;
use App\Filament\Academic\Resources\ThesisProposals\Pages\ViewThesisProposalSupervision;
use App\Models\Academic\Lecturer;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalSupervisor;
use App\Models\User;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Daftar Proposal (slug: list-pengajuanta).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (no Filament Cluster).
 *
 * Record sub-navigation (SubNavigationPosition::Start) exposes all 7 tabs:
 * 1. Data Proposal (ViewThesisProposal / EditThesisProposal / ApproveThesisProposal)
 * 2. Bimbingan Proposal (ManageThesisProposalSupervisions / Create / View / Edit)
 * 3. Rekap Percakapan Bimbingan (ManageThesisProposalConsultations)
 * 4. Syarat Ujian (ManageThesisProposalRequirements)
 * 5. Jadwal Ujian (ManageThesisProposalExams / Create / Edit)
 * 6. Nilai Ujian (ManageThesisProposalExamScores)
 * 7. Nilai Akhir (ManageThesisProposalFinalScores)
 */
class ThesisProposalResource extends Resource
{
    protected static ?string $model = ThesisProposal::class;

    protected static ?string $slug = 'list-pengajuanta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 1;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.proposal_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.thesis_proposals.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.thesis_proposals.plural_label');
    }

    /**
     * Register left record sub-navigation ordered cleanly across all 7 tabs:
     * Data Proposal -> Bimbingan Proposal -> Rekap Percakapan Bimbingan -> Syarat Ujian -> Jadwal Ujian -> Nilai Ujian -> Nilai Akhir.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewThesisProposal::class,
            ManageThesisProposalSupervisions::class,
            ManageThesisProposalConsultations::class,
            ManageThesisProposalRequirements::class,
            ManageThesisProposalExams::class,
            ManageThesisProposalExamScores::class,
            ManageThesisProposalFinalScores::class,
        ]);

        if (($page instanceof EditThesisProposal || $page instanceof ApproveThesisProposal) && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        if (
            ($page instanceof CreateThesisProposalSupervision
                || $page instanceof ViewThesisProposalSupervision
                || $page instanceof EditThesisProposalSupervision)
            && isset($items[1])
        ) {
            $items[1]->isActiveWhen(static fn (): bool => true);
        }

        if (($page instanceof CreateThesisProposalExam || $page instanceof EditThesisProposalExam) && isset($items[4])) {
            $items[4]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    /**
     * @return Builder<ThesisProposal>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['student.studyProgram', 'startAcademicPeriod', 'approvedByUser', 'supervisors.lecturer']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('student_id')
                                    ->label(__('academic.thesis_proposals.fields.student'))
                                    ->placeholder(__('academic.thesis_proposals.placeholders.search_student'))
                                    ->options(static fn (?ThesisProposal $record): array => app(ThesisProposalService::class)
                                        ->getStudentOptions($record?->student_id))
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                DatePicker::make('submission_date')
                                    ->label(__('academic.thesis_proposals.fields.submission_date'))
                                    ->displayFormat('d-m-Y')
                                    ->native(false)
                                    ->default(static fn (): string => now()->toDateString())
                                    ->required(),

                                TextInput::make('topic')
                                    ->label(__('academic.thesis_proposals.fields.topic'))
                                    ->maxLength(255)
                                    ->required(),

                                TextInput::make('topic_en')
                                    ->label(__('academic.thesis_proposals.fields.topic_en'))
                                    ->maxLength(255)
                                    ->nullable(),

                                Textarea::make('title')
                                    ->label(__('academic.thesis_proposals.fields.title'))
                                    ->rows(3)
                                    ->required(),

                                Textarea::make('title_en')
                                    ->label(__('academic.thesis_proposals.fields.title_en'))
                                    ->rows(3)
                                    ->nullable(),
                            ]),

                        Group::make()
                            ->schema([
                                Select::make('thesis_type')
                                    ->label(__('academic.thesis_proposals.fields.thesis_type'))
                                    ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                                    ->default(ThesisProposal::TYPE_SKRIPSI)
                                    ->native(false)
                                    ->required(),

                                Select::make('status')
                                    ->label(__('academic.thesis_proposals.fields.status'))
                                    ->options(static fn (): array => ThesisProposalService::proposalStatusOptions())
                                    ->default(ThesisProposal::STATUS_ACTIVE)
                                    ->native(false)
                                    ->required(),

                                Textarea::make('abstract')
                                    ->label(__('academic.thesis_proposals.fields.abstract'))
                                    ->rows(12)
                                    ->nullable(),
                            ]),
                    ]),

                Section::make(__('academic.thesis_proposals.fields.supervisors_section'))
                    ->visibleOn('edit')
                    ->schema([
                        Repeater::make('supervisors')
                            ->hiddenLabel()
                            ->addActionLabel(__('academic.thesis_proposals.actions.add_supervisor'))
                            ->reorderable(false)
                            ->defaultItems(0)
                            ->deleteAction(static fn (Action $action): Action => $action->color('danger'))
                            ->itemLabel(static function (array $state, ?string $uuid, Repeater $component): string {
                                $keys = array_keys((array) ($component->getRawState() ?? []));
                                $index = $uuid !== null ? array_search($uuid, $keys, true) : false;
                                $number = is_int($index) ? $index + 1 : 1;

                                return __('academic.thesis_proposals.supervisor_role', ['number' => $number]);
                            })
                            ->schema([
                                Grid::make(['default' => 1, 'lg' => 12])
                                    ->schema([
                                        Select::make('employee_id')
                                            ->label(__('academic.thesis_proposals.fields.supervisor_name'))
                                            ->placeholder(__('academic.thesis_proposals.placeholders.search_lecturer'))
                                            ->options(static fn (): array => app(ThesisProposalService::class)->getLecturerOptions())
                                            ->searchable()
                                            ->native(false)
                                            ->distinct()
                                            ->live()
                                            ->required()
                                            ->columnSpan(['default' => 1, 'lg' => 8]),

                                        Actions::make([
                                            self::makeViewAdviseesAction(),
                                        ])
                                            ->verticallyAlignEnd()
                                            ->columnSpan(['default' => 1, 'lg' => 4]),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('student_identity')
                                    ->label(__('academic.thesis_proposals.fields.student'))
                                    ->state(static fn (ThesisProposal $record): string => sprintf(
                                        '%s - %s',
                                        (string) ($record->student?->nim ?? '-'),
                                        (string) ($record->student?->full_name ?? '-'),
                                    ))
                                    ->weight(FontWeight::Bold),

                                TextEntry::make('submission_date_display')
                                    ->label(__('academic.thesis_proposals.fields.submission_date'))
                                    ->state(static fn (ThesisProposal $record): string => app(ThesisProposalService::class)
                                        ->formatDateLong($record->submission_date)),

                                TextEntry::make('topic')
                                    ->label(__('academic.thesis_proposals.fields.topic'))
                                    ->placeholder('-'),

                                TextEntry::make('topic_en')
                                    ->label(__('academic.thesis_proposals.fields.topic_en'))
                                    ->placeholder('-'),

                                TextEntry::make('title')
                                    ->label(__('academic.thesis_proposals.fields.title'))
                                    ->placeholder('-'),

                                TextEntry::make('title_en')
                                    ->label(__('academic.thesis_proposals.fields.title_en'))
                                    ->placeholder('-'),
                            ]),

                        Group::make()
                            ->schema([
                                TextEntry::make('thesis_type')
                                    ->label(__('academic.thesis_proposals.fields.thesis_type'))
                                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::thesisTypeLabel(is_string($state) ? $state : null)),

                                TextEntry::make('status')
                                    ->label(__('academic.thesis_proposals.fields.status'))
                                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::proposalStatusLabel(is_string($state) ? $state : null))
                                    ->badge()
                                    ->color(static fn (mixed $state): string => ThesisProposalService::proposalStatusColor(is_string($state) ? $state : null)),

                                TextEntry::make('startAcademicPeriod.name')
                                    ->label(__('academic.thesis_proposals.fields.start_period'))
                                    ->visible(static fn (ThesisProposal $record): bool => $record->status === ThesisProposal::STATUS_APPROVED || $record->start_academic_period_id !== null)
                                    ->placeholder('-'),

                                TextEntry::make('abstract')
                                    ->label(__('academic.thesis_proposals.fields.abstract'))
                                    ->placeholder('-'),
                            ]),
                    ]),

                Section::make(__('academic.thesis_proposals.fields.supervisors_section'))
                    ->visible(static fn (ThesisProposal $record): bool => $record->supervisors->isNotEmpty())
                    ->schema([
                        TextEntry::make('supervisors_list')
                            ->hiddenLabel()
                            ->listWithLineBreaks()
                            ->state(static function (ThesisProposal $record): array {
                                $lines = [];

                                foreach ($record->supervisors as $index => $supervisor) {
                                    /** @var ThesisProposalSupervisor $supervisor */
                                    $role = __('academic.thesis_proposals.supervisor_role', ['number' => $index + 1]);
                                    $name = $supervisor->lecturer?->full_name_with_titles ?? '-';
                                    $lines[] = sprintf('%s: %s', $role, $name);
                                }

                                return $lines;
                            }),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('submission_date', 'desc')
            ->recordActionsColumnLabel(__('academic.thesis_proposals.columns.actions'))
            ->columns([
                TextColumn::make('student.full_name')
                    ->label(__('academic.thesis_proposals.columns.student_name'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (ThesisProposal $record): string => (string) ($record->student?->nim ?? '-'))
                    ->searchable(
                        query: static function (Builder $query, string $search): Builder {
                            $like = '%'.trim($search).'%';

                            return $query->whereHas('student', static function (Builder $q) use ($like): void {
                                $q->withoutUnitScope()
                                    ->where('full_name', 'like', $like)
                                    ->orWhere('nim', 'like', $like);
                            });
                        },
                    )
                    ->wrap(),

                TextColumn::make('title')
                    ->label(__('academic.thesis_proposals.columns.title'))
                    ->limit(65)
                    ->tooltip(static fn (ThesisProposal $record): string => (string) $record->title)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('topic')
                    ->label(__('academic.thesis_proposals.columns.topic'))
                    ->limit(60)
                    ->tooltip(static fn (ThesisProposal $record): string => (string) $record->topic)
                    ->searchable()
                    ->wrap(),

                TextColumn::make('supervisors_display')
                    ->label(__('academic.thesis_proposals.columns.supervisors'))
                    ->state(static function (ThesisProposal $record): array {
                        if ($record->supervisors->isEmpty()) {
                            return [__('academic.thesis_proposals.unassigned_supervisor')];
                        }

                        $lines = [];
                        foreach ($record->supervisors as $index => $supervisor) {
                            /** @var ThesisProposalSupervisor $supervisor */
                            $lines[] = ($index + 1).'. '.($supervisor->lecturer?->full_name_with_titles ?? '-');
                        }

                        return $lines;
                    })
                    ->listWithLineBreaks()
                    ->color(static fn (ThesisProposal $record): ?string => $record->supervisors->isEmpty() ? 'warning' : null)
                    ->wrap(),

                TextColumn::make('submission_date')
                    ->label(__('academic.thesis_proposals.columns.submission_date'))
                    ->formatStateUsing(static fn (ThesisProposal $record): string => app(ThesisProposalService::class)
                        ->formatDateShort($record->submission_date))
                    ->sortable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('status')
                    ->label(__('academic.thesis_proposals.columns.status'))
                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::proposalStatusLabel(is_string($state) ? $state : null))
                    ->badge()
                    ->color(static fn (mixed $state): string => ThesisProposalService::proposalStatusColor(is_string($state) ? $state : null))
                    ->icon(static fn (mixed $state): Heroicon => match ($state) {
                        ThesisProposal::STATUS_APPROVED => Heroicon::OutlinedCheckCircle,
                        ThesisProposal::STATUS_ACTIVE => Heroicon::OutlinedCheck,
                        ThesisProposal::STATUS_REVISED => Heroicon::OutlinedPencilSquare,
                        ThesisProposal::STATUS_REJECTED, ThesisProposal::STATUS_CANCELLED => Heroicon::OutlinedXCircle,
                        default => Heroicon::OutlinedInformationCircle,
                    })
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('thesis_type')
                    ->label(__('academic.thesis_proposals.filters.thesis_type'))
                    ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                    ->default(ThesisProposal::TYPE_SKRIPSI)
                    ->native(false),

                SelectFilter::make('status')
                    ->label(__('academic.thesis_proposals.filters.status'))
                    ->options(static fn (): array => ThesisProposalService::proposalStatusOptions())
                    ->default(ThesisProposal::STATUS_ACTIVE)
                    ->native(false),

                SelectFilter::make('unit')
                    ->label(__('academic.thesis_proposals.filters.study_program'))
                    ->placeholder(__('academic.thesis_proposals.filters.all_programs'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getUnitFilterOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($unitKey === '') {
                            return $query;
                        }

                        $programIds = app(ThesisProposalService::class)->resolveLeafStudyProgramIds($unitKey);

                        if ($programIds === []) {
                            return $query->whereRaw('1 = 0');
                        }

                        return $query->whereHas('student', static fn (Builder $q): Builder => $q
                            ->withoutUnitScope()
                            ->whereIn('study_program_id', $programIds));
                    }),

                SelectFilter::make('entry_year')
                    ->label(__('academic.thesis_proposals.filters.entry_year'))
                    ->placeholder(__('academic.thesis_proposals.filters.all_entry_years'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getEntryYearOptions())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $entryYear = is_string($data['value'] ?? null) ? trim($data['value']) : '';

                        if ($entryYear === '') {
                            return $query;
                        }

                        $yearInt = (int) $entryYear;

                        return $query->whereHas('student', static function (Builder $q) use ($entryYear, $yearInt): void {
                            $q->withoutUnitScope()
                                ->where(static function (Builder $inner) use ($entryYear, $yearInt): void {
                                    $inner->where('cohort_year', $yearInt)
                                        ->orWhere('entry_period_code', 'like', $entryYear.'%');
                                });
                        });
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.detail'))
                    ->tooltip(__('academic.thesis_proposals.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (ThesisProposal $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.delete'))
                    ->tooltip(__('academic.thesis_proposals.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.modals.delete.heading'))
                    ->modalDescription(__('academic.thesis_proposals.modals.delete.description'))
                    ->successNotificationTitle(__('academic.thesis_proposals.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.thesis_proposals.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(static fn (): bool => self::canManage()),
                ]),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.empty_table'));
    }

    /**
     * Build the per-row "Lihat Daftar Bimbingan" modal action inside the Dosen Pembimbing Repeater.
     */
    private static function makeViewAdviseesAction(): Action
    {
        return Action::make('viewAdvisees')
            ->label(__('academic.thesis_proposals.actions.view_advisees'))
            ->icon(Heroicon::OutlinedEye)
            ->color('info')
            ->outlined()
            ->disabled(static fn (Get $get): bool => ! is_numeric($get('employee_id')) || (int) $get('employee_id') <= 0)
            ->modalHeading(static function (Get $get): string {
                $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0;
                $lecturer = $employeeId > 0 ? Lecturer::query()->withoutUnitScope()->find($employeeId) : null;

                if ($lecturer instanceof Lecturer) {
                    return __('academic.thesis_proposals.modals.advisees.heading', [
                        'lecturer' => $lecturer->full_name_with_titles,
                    ]);
                }

                return __('academic.thesis_proposals.modals.advisees.heading_empty');
            })
            ->modalContent(static function (Get $get): View {
                $employeeId = is_numeric($get('employee_id')) ? (int) $get('employee_id') : 0;

                return view('filament.academic.components.thesis-supervisor-advisee-modal', [
                    'hasLecturer' => $employeeId > 0,
                    'rows' => $employeeId > 0
                        ? app(ThesisProposalService::class)->getLecturerAdviseeList($employeeId)
                        : [],
                ]);
            })
            ->modalWidth('5xl')
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.thesis_proposals.actions.close'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisProposals::route('/'),
            'create' => CreateThesisProposal::route('/tambah'),
            'view' => ViewThesisProposal::route('/{record}'),
            'edit' => EditThesisProposal::route('/{record}/edit'),
            'approve' => ApproveThesisProposal::route('/{record}/setujui'),
            'supervisions' => ManageThesisProposalSupervisions::route('/{record}/bimbingan-proposal'),
            'create-supervision' => CreateThesisProposalSupervision::route('/{record}/bimbingan-proposal/tambah'),
            'view-supervision' => ViewThesisProposalSupervision::route('/{record}/bimbingan-proposal/{supervision}'),
            'edit-supervision' => EditThesisProposalSupervision::route('/{record}/bimbingan-proposal/{supervision}/edit'),
            'consultations' => ManageThesisProposalConsultations::route('/{record}/rekap-percakapan-bimbingan'),
            'requirements' => ManageThesisProposalRequirements::route('/{record}/syarat-ujian'),
            'exams' => ManageThesisProposalExams::route('/{record}/jadwal-ujian'),
            'create-exam' => CreateThesisProposalExam::route('/{record}/jadwal-ujian/tambah'),
            'edit-exam' => EditThesisProposalExam::route('/{record}/jadwal-ujian/{exam}/edit'),
            'exam-scores' => ManageThesisProposalExamScores::route('/{record}/nilai-ujian'),
            'final-scores' => ManageThesisProposalFinalScores::route('/{record}/nilai-akhir'),
        ];
    }
}
