<?php

namespace App\Filament\Academic\Resources\YudisiumDecrees\Pages\Concerns;

use App\Filament\Academic\Resources\YudisiumDecrees\YudisiumDecreeResource;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumDecree;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Shared form, reactive participant filter, paginated participant selection, and save logic
 * for CreateYudisiumDecree (Tambah SK Yudisium) and EditYudisiumDecree (Ubah SK Yudisium).
 *
 * @property-read Schema $form
 */
trait InteractsWithDecreeForm
{
    /**
     * Unified form state (top reactive participant filters + decree header fields).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Search query filtering selectable participants by NIM or student name.
     */
    public string $participantSearch = '';

    /**
     * Current pagination page for the selectable participant list.
     */
    public int $participantPage = 1;

    /**
     * Items per page in the selectable participant table.
     */
    public int $participantPerPage = 10;

    /**
     * Selected YudisiumApplication IDs to attach to this decree.
     *
     * @var list<int>
     */
    public array $selectedApplicationIds = [];

    /**
     * Pre-rendered paginated participant rows for the logic-free Blade view.
     *
     * @var list<array<string, mixed>>
     */
    public array $participantRows = [];

    /**
     * Pagination metadata for the logic-free Blade view.
     *
     * @var array{current_page: int, last_page: int, total: int, from: int, to: int}
     */
    public array $participantPagination = [
        'current_page' => 1,
        'last_page' => 1,
        'total' => 0,
        'from' => 0,
        'to' => 0,
    ];

    /**
     * Whether every currently visible row on the active page is checked.
     */
    public bool $allVisibleSelected = false;

    /**
     * Inline participant validation error message (shown cleanly via native Filament callout).
     */
    public ?string $participantError = null;

    abstract protected function getEditingDecree(): ?YudisiumDecree;

    /**
     * Native Filament 5 form with 2 cards:
     * 1. Top reactive filter strip (Periode Akademik, Periode Yudisium, Unit)
     * 2. Decree fields (Tgl. Keluar*, Nomor SK Yudisium*, Tgl. SK Yudisium*)
     */
    protected function configureDecreeForm(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Section::make(__('yudisium.decree.form.filter_section'))
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                Select::make('academic_period_id')
                                    ->label(__('yudisium.decree.filters.academic_period'))
                                    ->placeholder(__('yudisium.decree.filters.all_academic_periods'))
                                    ->options(static fn (): array => app(YudisiumService::class)->getAcademicPeriodOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (): void {
                                        if (is_array($this->data)) {
                                            $this->data['yudisium_period_id'] = null;
                                        }
                                        $this->participantPage = 1;
                                        $this->refreshParticipantRows();
                                    }),

                                Select::make('yudisium_period_id')
                                    ->label(__('yudisium.decree.filters.yudisium_period'))
                                    ->placeholder(__('yudisium.decree.filters.choose_all'))
                                    ->options(function (): array {
                                        $academicPeriodId = is_numeric($this->data['academic_period_id'] ?? null)
                                            ? (int) $this->data['academic_period_id']
                                            : null;

                                        return app(YudisiumService::class)->getYudisiumPeriodOptions($academicPeriodId);
                                    })
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (): void {
                                        $this->participantPage = 1;
                                        $this->refreshParticipantRows();
                                    }),

                                Select::make('unit')
                                    ->label(__('yudisium.decree.filters.unit'))
                                    ->options(static fn (): array => app(YudisiumService::class)->getUnitFilterOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(function (): void {
                                        $this->participantPage = 1;
                                        $this->refreshParticipantRows();
                                    }),
                            ]),
                    ]),

                Section::make(__('yudisium.decree.form.decree_section'))
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 3])
                            ->schema([
                                DatePicker::make('ceremony_date')
                                    ->label(__('yudisium.decree.form.ceremony_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->required(),

                                TextInput::make('decree_number')
                                    ->label(__('yudisium.decree.form.decree_number'))
                                    ->maxLength(120)
                                    ->unique(
                                        table: YudisiumDecree::class,
                                        column: 'decree_number',
                                        ignorable: fn (): ?YudisiumDecree => $this->getEditingDecree(),
                                    )
                                    ->validationMessages([
                                        'unique' => __('yudisium.decree.validation.decree_number_unique'),
                                    ])
                                    ->required(),

                                DatePicker::make('decree_date')
                                    ->label(__('yudisium.decree.form.decree_date'))
                                    ->displayFormat('d-m-Y')
                                    ->format('Y-m-d')
                                    ->native(false)
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public function updatedParticipantSearch(): void
    {
        $this->participantPage = 1;
        $this->refreshParticipantRows();
    }

    public function toggleApplicationSelection(int $applicationId): void
    {
        if ($applicationId <= 0) {
            return;
        }

        if (in_array($applicationId, $this->selectedApplicationIds, true)) {
            $this->selectedApplicationIds = array_values(array_filter(
                $this->selectedApplicationIds,
                static fn (int $id): bool => $id !== $applicationId,
            ));
        } else {
            $this->selectedApplicationIds[] = $applicationId;
            $this->selectedApplicationIds = array_values(array_unique($this->selectedApplicationIds));
        }

        $this->participantError = null;
        $this->refreshParticipantRows();
    }

    public function toggleSelectAllVisible(): void
    {
        $visibleIds = array_map(
            static fn (array $row): int => (int) $row['id'],
            $this->participantRows,
        );

        if ($visibleIds === []) {
            return;
        }

        if ($this->allVisibleSelected) {
            $visibleLookup = array_flip($visibleIds);
            $this->selectedApplicationIds = array_values(array_filter(
                $this->selectedApplicationIds,
                static fn (int $id): bool => ! isset($visibleLookup[$id]),
            ));
        } else {
            $this->selectedApplicationIds = array_values(array_unique(array_merge(
                $this->selectedApplicationIds,
                $visibleIds,
            )));
        }

        $this->participantError = null;
        $this->refreshParticipantRows();
    }

    public function previousParticipantPage(): void
    {
        if ($this->participantPage > 1) {
            $this->participantPage--;
            $this->refreshParticipantRows();
        }
    }

    public function nextParticipantPage(): void
    {
        if ($this->participantPage < $this->participantPagination['last_page']) {
            $this->participantPage++;
            $this->refreshParticipantRows();
        }
    }

    /**
     * Validate form & selected participants, persist atomically via YudisiumService, and redirect to detail.
     */
    public function saveDecree(): void
    {
        $editing = $this->getEditingDecree();
        if ($editing instanceof YudisiumDecree) {
            abort_unless(YudisiumDecreeResource::canEdit($editing), 403);
        } else {
            abort_unless(YudisiumDecreeResource::canCreate(), 403);
        }

        $state = $this->form->getState();

        if ($this->selectedApplicationIds === []) {
            $this->participantError = __('yudisium.decree.validation.participants_required');
            $this->addError('selectedApplicationIds', $this->participantError);

            Notification::make()
                ->danger()
                ->title($this->participantError)
                ->send();

            return;
        }

        $this->participantError = null;

        try {
            $saved = app(YudisiumService::class)->createOrUpdateDecree(
                data: [
                    'decree_number' => $state['decree_number'] ?? '',
                    'decree_date' => $state['decree_date'] ?? '',
                    'ceremony_date' => $state['ceremony_date'] ?? '',
                    'yudisium_period_id' => $state['yudisium_period_id'] ?? null,
                    'ref_academic_period_id' => $state['academic_period_id'] ?? null,
                ],
                applicationIds: $this->selectedApplicationIds,
                decree: $editing,
                userId: Auth::id(),
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first();
            $this->participantError = is_string($message)
                ? $message
                : __('yudisium.decree.validation.participants_required');

            throw $exception;
        }

        Notification::make()
            ->success()
            ->title($editing instanceof YudisiumDecree
                ? __('yudisium.decree.notifications.updated')
                : __('yudisium.decree.notifications.created'))
            ->send();

        $this->redirect(YudisiumDecreeResource::getUrl('view', ['record' => $saved], panel: 'academic'));
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => YudisiumDecreeResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->getEditingDecree() instanceof YudisiumDecree
                    ? YudisiumDecreeResource::canEdit($this->getEditingDecree())
                    : YudisiumDecreeResource::canCreate())
                ->action('saveDecree'),
        ];
    }

    /**
     * Reload paginated selectable participant rows based on current filters & search.
     */
    protected function refreshParticipantRows(): void
    {
        $service = app(YudisiumService::class);
        $editing = $this->getEditingDecree();

        $academicPeriodId = is_numeric($this->data['academic_period_id'] ?? null)
            ? (int) $this->data['academic_period_id']
            : null;
        $yudisiumPeriodId = is_numeric($this->data['yudisium_period_id'] ?? null)
            ? (int) $this->data['yudisium_period_id']
            : null;
        $unitKey = is_string($this->data['unit'] ?? null) ? trim($this->data['unit']) : null;

        $query = $service->buildSelectableDecreeParticipantsQuery(
            academicPeriodId: $academicPeriodId,
            yudisiumPeriodId: $yudisiumPeriodId,
            unitKey: $unitKey,
            search: $this->participantSearch,
            editingDecreeId: $editing?->getKey() !== null ? (int) $editing->getKey() : null,
        );

        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / max(1, $this->participantPerPage)));
        $this->participantPage = max(1, min($this->participantPage, $lastPage));

        $offset = ($this->participantPage - 1) * $this->participantPerPage;

        $records = $query
            ->offset($offset)
            ->limit($this->participantPerPage)
            ->get();

        $selectedLookup = array_flip($this->selectedApplicationIds);
        $rows = [];
        $no = $offset + 1;

        foreach ($records as $app) {
            if (! $app instanceof YudisiumApplication) {
                continue;
            }

            $appId = (int) $app->getKey();
            $student = $app->student;

            $rows[] = [
                'id' => $appId,
                'no' => $no++,
                'nim' => (string) ($student?->nim ?? '-'),
                'student_name' => (string) ($student?->full_name ?? '-'),
                'study_program' => (string) ($student?->studyProgram?->formatted_name ?? '-'),
                'entry_period' => $student !== null ? $service->formatStudentCohortLabel($student) : '-',
                'yudisium_period' => (string) ($app->yudisiumPeriod?->display_label ?? '-'),
                'selected' => isset($selectedLookup[$appId]),
            ];
        }

        $this->participantRows = $rows;
        $this->allVisibleSelected = $rows !== []
            && collect($rows)->every(static fn (array $row): bool => (bool) $row['selected']);

        $this->participantPagination = [
            'current_page' => $this->participantPage,
            'last_page' => $lastPage,
            'total' => $total,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => $total > 0 ? min($total, $offset + count($rows)) : 0,
        ];
    }
}
