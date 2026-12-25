<?php

namespace App\Filament\Academic\Resources\StudentExits\Pages;

use App\Filament\Academic\Resources\StudentExits\StudentExitResource;
use App\Models\Academic\StudentExit;
use App\Services\Academic\StudentExitService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Collective student exit workflow page (/academic/list-mhskeluar/tambah-kolektif).
 *
 * 3-step workflow built 100% with native Filament 5 form components:
 * 1. Paste NIMs/names and click Tampilkan Mahasiswa (with ambiguous/invalid resolution)
 * 2. Fill defaults in "Isi untuk semua" and click Terapkan ke Semua
 * 3. Adjust individual exceptions in the Repeater and click Simpan
 *
 * @property-read Schema $form
 */
class CreateCollectiveStudentExit extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string $resource = StudentExitResource::class;

    protected string $view = 'filament.academic.pages.student-exits.create-collective-student-exit';

    /**
     * Native Filament 5 form state.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public bool $hasParsed = false;

    /**
     * Yellow ambiguous matches waiting for operator selection.
     *
     * @var list<array<string, mixed>>
     */
    public array $ambiguousMatches = [];

    /**
     * Red invalid tokens (not found or already exited) with localized reason.
     *
     * @var list<array<string, mixed>>
     */
    public array $invalidMatches = [];

    public static function canAccess(array $parameters = []): bool
    {
        return StudentExitResource::canManage();
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.student_exit.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.student_exit.collective.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.administrasi.student_exit.collective.subheading');
    }

    public function mount(): void
    {
        abort_unless(StudentExitResource::canManage(), 403);

        $this->form->fill([
            'raw_input' => '',
            'default_exit_status' => StudentExit::STATUS_WITHDRAWN,
            'default_sk_number' => null,
            'default_sk_date' => null,
            'default_exit_date' => now()->toDateString(),
            'default_notes' => null,
            'rows' => [],
        ]);
    }

    /**
     * Register ALL header actions unconditionally; control disabled state reactively.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.administrasi.student_exit.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => StudentExitResource::getUrl('index', panel: 'academic')),

            Action::make('saveCollective')
                ->label(__('academic.administrasi.student_exit.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->disabled(fn (): bool => count($this->stagedRowsList()) === 0)
                ->action(function (): void {
                    $this->saveCollective();
                }),
        ];
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                // Step 1: Paste NIMs or names
                Section::make(__('academic.administrasi.student_exit.collective.step1.heading'))
                    ->schema([
                        Textarea::make('raw_input')
                            ->label(__('academic.administrasi.student_exit.collective.step1.input_label'))
                            ->placeholder(__('academic.administrasi.student_exit.collective.step1.input_placeholder'))
                            ->helperText(__('academic.administrasi.student_exit.collective.step1.input_helper'))
                            ->rows(4)
                            ->required(),

                        SchemaActions::make([
                            Action::make('parseStudents')
                                ->label(__('academic.administrasi.student_exit.collective.step1.show_button'))
                                ->icon(Heroicon::OutlinedMagnifyingGlass)
                                ->color('success')
                                ->action(function (): void {
                                    $this->parseStudents();
                                }),
                        ]),
                    ]),

                // Step 2: Isi untuk semua
                Section::make(__('academic.administrasi.student_exit.collective.step2.heading'))
                    ->description(__('academic.administrasi.student_exit.collective.step2.description'))
                    ->visible(fn (): bool => $this->hasParsed || count($this->stagedRowsList()) > 0)
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('default_exit_status')
                            ->label(__('academic.administrasi.student_exit.fields.exit_status'))
                            ->placeholder(__('academic.administrasi.student_exit.placeholders.select_exit_status'))
                            ->options(static fn (): array => StudentExitService::exitStatusOptions())
                            ->native(false),

                        TextInput::make('default_sk_number')
                            ->label(__('academic.administrasi.student_exit.fields.sk_number'))
                            ->maxLength(100)
                            ->nullable(),

                        DatePicker::make('default_sk_date')
                            ->label(__('academic.administrasi.student_exit.fields.sk_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->nullable(),

                        DatePicker::make('default_exit_date')
                            ->label(__('academic.administrasi.student_exit.fields.exit_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false),

                        Textarea::make('default_notes')
                            ->label(__('academic.administrasi.student_exit.fields.notes'))
                            ->rows(2)
                            ->nullable()
                            ->columnSpanFull(),

                        SchemaActions::make([
                            Action::make('applyDefaultsToAll')
                                ->label(__('academic.administrasi.student_exit.collective.step2.apply_button'))
                                ->icon(Heroicon::OutlinedArrowDownOnSquareStack)
                                ->color('primary')
                                ->disabled(fn (): bool => count($this->stagedRowsList()) === 0)
                                ->action(function (): void {
                                    $this->applyDefaultsToAll();
                                }),
                        ])->columnSpanFull(),
                    ]),

                // Step 3: Per-student editable Repeater
                Section::make(__('academic.administrasi.student_exit.collective.step3.heading'))
                    ->description(__('academic.administrasi.student_exit.collective.step3.description'))
                    ->visible(fn (): bool => count($this->stagedRowsList()) > 0)
                    ->schema([
                        Repeater::make('rows')
                            ->hiddenLabel()
                            ->addable(false)
                            ->reorderable(false)
                            ->deletable(true)
                            ->itemLabel(static fn (array $state): string => (string) ($state['student_label'] ?? '-'))
                            ->schema([
                                Hidden::make('student_id'),

                                Grid::make(['default' => 1, 'md' => 3])
                                    ->schema([
                                        TextInput::make('student_label')
                                            ->label(__('academic.administrasi.student_exit.fields.student'))
                                            ->disabled()
                                            ->dehydrated(true),

                                        TextInput::make('study_program_label')
                                            ->label(__('academic.administrasi.student_exit.fields.study_program'))
                                            ->disabled()
                                            ->dehydrated(true),

                                        Select::make('exit_status')
                                            ->label(__('academic.administrasi.student_exit.fields.exit_status'))
                                            ->options(static fn (): array => StudentExitService::exitStatusOptions())
                                            ->native(false)
                                            ->required(),
                                    ]),

                                Grid::make(['default' => 1, 'md' => 4])
                                    ->schema([
                                        TextInput::make('sk_number')
                                            ->label(__('academic.administrasi.student_exit.fields.sk_number'))
                                            ->maxLength(100)
                                            ->nullable(),

                                        DatePicker::make('sk_date')
                                            ->label(__('academic.administrasi.student_exit.fields.sk_date'))
                                            ->displayFormat('d-m-Y')
                                            ->native(false)
                                            ->nullable(),

                                        DatePicker::make('exit_date')
                                            ->label(__('academic.administrasi.student_exit.fields.exit_date'))
                                            ->displayFormat('d-m-Y')
                                            ->native(false)
                                            ->required(),

                                        TextInput::make('notes')
                                            ->label(__('academic.administrasi.student_exit.fields.notes'))
                                            ->maxLength(255)
                                            ->nullable(),
                                    ]),
                            ]),
                    ]),
            ]);
    }

    /**
     * Parse pasted NIM/name tokens and stage matched students into the Repeater.
     */
    public function parseStudents(): void
    {
        $rawInput = trim((string) ($this->data['raw_input'] ?? ''));

        if ($rawInput === '') {
            Notification::make()
                ->warning()
                ->title(__('academic.administrasi.student_exit.collective.notifications.input_empty'))
                ->send();

            return;
        }

        $parsed = app(StudentExitService::class)->parseCollectiveTokens($rawInput);

        $defaultStatus = filled($this->data['default_exit_status'] ?? null)
            ? (string) $this->data['default_exit_status']
            : StudentExit::STATUS_WITHDRAWN;
        $defaultSkNumber = filled($this->data['default_sk_number'] ?? null)
            ? (string) $this->data['default_sk_number']
            : null;
        $defaultSkDate = filled($this->data['default_sk_date'] ?? null)
            ? (string) $this->data['default_sk_date']
            : null;
        $defaultExitDate = filled($this->data['default_exit_date'] ?? null)
            ? (string) $this->data['default_exit_date']
            : now()->toDateString();
        $defaultNotes = filled($this->data['default_notes'] ?? null)
            ? (string) $this->data['default_notes']
            : null;

        $stagedRows = [];
        foreach ($parsed['matched'] as $item) {
            $stagedRows[] = [
                'student_id' => (int) $item['student_id'],
                'student_label' => (string) $item['student_label'],
                'study_program_label' => (string) $item['study_program_label'],
                'exit_status' => $defaultStatus,
                'sk_number' => $defaultSkNumber,
                'sk_date' => $defaultSkDate,
                'exit_date' => $defaultExitDate,
                'notes' => $defaultNotes,
            ];
        }

        $this->hasParsed = true;
        $this->ambiguousMatches = $parsed['ambiguous'];
        $this->invalidMatches = $parsed['invalid'];
        $this->data['rows'] = $stagedRows;

        Notification::make()
            ->info()
            ->title(__('academic.administrasi.student_exit.collective.notifications.parsed', [
                'matched' => count($stagedRows),
                'ambiguous' => count($this->ambiguousMatches),
                'invalid' => count($this->invalidMatches),
            ]))
            ->send();
    }

    /**
     * Resolve a yellow ambiguous match by choosing a specific candidate student.
     */
    public function resolveAmbiguousCandidate(int $ambiguousIndex, int $studentId): void
    {
        if (! isset($this->ambiguousMatches[$ambiguousIndex])) {
            return;
        }

        $group = $this->ambiguousMatches[$ambiguousIndex];
        $chosen = null;

        foreach ($group['candidates'] ?? [] as $candidate) {
            if ((int) ($candidate['student_id'] ?? 0) === $studentId) {
                $chosen = $candidate;
                break;
            }
        }

        if ($chosen === null) {
            return;
        }

        $rows = $this->stagedRowsList();
        $alreadyPresent = false;
        foreach ($rows as $existing) {
            if ((int) ($existing['student_id'] ?? 0) === $studentId) {
                $alreadyPresent = true;
                break;
            }
        }

        if (! $alreadyPresent) {
            $rows[] = [
                'student_id' => (int) $chosen['student_id'],
                'student_label' => (string) $chosen['student_label'],
                'study_program_label' => (string) $chosen['study_program_label'],
                'exit_status' => filled($this->data['default_exit_status'] ?? null)
                    ? (string) $this->data['default_exit_status']
                    : StudentExit::STATUS_WITHDRAWN,
                'sk_number' => filled($this->data['default_sk_number'] ?? null) ? (string) $this->data['default_sk_number'] : null,
                'sk_date' => filled($this->data['default_sk_date'] ?? null) ? (string) $this->data['default_sk_date'] : null,
                'exit_date' => filled($this->data['default_exit_date'] ?? null) ? (string) $this->data['default_exit_date'] : now()->toDateString(),
                'notes' => filled($this->data['default_notes'] ?? null) ? (string) $this->data['default_notes'] : null,
            ];
            $this->data['rows'] = $rows;
        }

        unset($this->ambiguousMatches[$ambiguousIndex]);
        $this->ambiguousMatches = array_values($this->ambiguousMatches);
    }

    /**
     * Copy Step 2 "Isi untuk semua" default values to every staged student row.
     */
    public function applyDefaultsToAll(): void
    {
        $rows = is_array($this->data['rows'] ?? null) ? $this->data['rows'] : [];

        if ($rows === []) {
            return;
        }

        $defaultStatus = filled($this->data['default_exit_status'] ?? null)
            ? (string) $this->data['default_exit_status']
            : null;
        $defaultSkNumber = filled($this->data['default_sk_number'] ?? null)
            ? trim((string) $this->data['default_sk_number'])
            : null;
        $defaultSkDate = filled($this->data['default_sk_date'] ?? null)
            ? (string) $this->data['default_sk_date']
            : null;
        $defaultExitDate = filled($this->data['default_exit_date'] ?? null)
            ? (string) $this->data['default_exit_date']
            : null;
        $defaultNotes = filled($this->data['default_notes'] ?? null)
            ? trim((string) $this->data['default_notes'])
            : null;

        foreach ($rows as $key => $row) {
            if ($defaultStatus !== null) {
                $rows[$key]['exit_status'] = $defaultStatus;
            }
            if ($defaultSkNumber !== null) {
                $rows[$key]['sk_number'] = $defaultSkNumber;
            }
            if ($defaultSkDate !== null) {
                $rows[$key]['sk_date'] = $defaultSkDate;
            }
            if ($defaultExitDate !== null) {
                $rows[$key]['exit_date'] = $defaultExitDate;
            }
            if ($defaultNotes !== null) {
                $rows[$key]['notes'] = $defaultNotes;
            }
        }

        $this->data['rows'] = $rows;

        Notification::make()
            ->success()
            ->title(__('academic.administrasi.student_exit.collective.notifications.defaults_applied', [
                'count' => count($rows),
            ]))
            ->send();
    }

    /**
     * Persist all staged rows inside a StudentExitBatch transaction and redirect to the list page.
     */
    public function saveCollective(): void
    {
        $rows = $this->stagedRowsList();

        if ($rows === []) {
            Notification::make()
                ->warning()
                ->title(__('academic.administrasi.student_exit.validation.collective_rows_required'))
                ->send();

            return;
        }

        $defaults = [
            'exit_status' => $this->data['default_exit_status'] ?? null,
            'sk_number' => $this->data['default_sk_number'] ?? null,
            'sk_date' => $this->data['default_sk_date'] ?? null,
            'exit_date' => $this->data['default_exit_date'] ?? null,
            'notes' => $this->data['default_notes'] ?? null,
        ];

        $batch = app(StudentExitService::class)->saveCollectiveExit(
            rows: $rows,
            defaults: $defaults,
            userId: Auth::id(),
        );

        Notification::make()
            ->success()
            ->title(__('academic.administrasi.student_exit.collective.notifications.saved_title'))
            ->body(__('academic.administrasi.student_exit.collective.notifications.saved_body', [
                'batch_code' => (string) $batch->batch_code,
                'count' => (int) $batch->total_students,
            ]))
            ->send();

        $this->redirect(StudentExitResource::getUrl('index', panel: 'academic'));
    }

    /**
     * Return staged rows normalized as a 0-indexed list.
     *
     * @return list<array<string, mixed>>
     */
    public function stagedRowsList(): array
    {
        $rows = $this->data['rows'] ?? [];

        return is_array($rows) ? array_values($rows) : [];
    }
}
