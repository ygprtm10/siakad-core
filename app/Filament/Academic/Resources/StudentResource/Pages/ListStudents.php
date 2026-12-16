<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Curriculum;
use App\Models\Academic\Student;
use App\Models\Reference\StudyProgram;
use App\Services\Academic\StudentManagementService;
use App\Services\Academic\StudentReportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * Daftar Mahasiswa list page with SEVIMA header actions (+ Tambah, Aksi, Cetak).
 */
class ListStudents extends ListRecords
{
    protected static string $resource = StudentResource::class;

    public function getTitle(): string
    {
        return __('academic.students.list_title');
    }

    /**
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.students.actions.create'))
                ->icon(Heroicon::OutlinedPlus),

            ActionGroup::make([
                Action::make('transfer_study_program')
                    ->label(__('academic.students.actions.transfer_study_program'))
                    ->icon(Heroicon::OutlinedArrowsRightLeft)
                    ->modalHeading(__('academic.students.modals.transfer_heading'))
                    ->modalDescription(__('academic.students.modals.transfer_description'))
                    ->schema([
                        Select::make('student_ids')
                            ->label(__('academic.students.fields.selected_students'))
                            ->options(static fn (): array => self::studentSelectOptions())
                            ->multiple()
                            ->searchable()
                            ->required(),
                        Select::make('target_study_program_id')
                            ->label(__('academic.students.fields.target_study_program'))
                            ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required()
                            ->live(),
                        Select::make('target_curriculum_id')
                            ->label(__('academic.students.fields.target_curriculum'))
                            ->options(static fn (Get $get): array => filled($get('target_study_program_id'))
                                ? Curriculum::query()->withoutUnitScope()->where('study_program_id', (int) $get('target_study_program_id'))->orderByDesc('id')->pluck('name', 'id')->all()
                                : [])
                            ->searchable()
                            ->nullable(),
                        Textarea::make('reason')
                            ->label(__('academic.students.fields.transfer_reason'))
                            ->rows(2),
                    ])
                    ->action(static function (array $data): void {
                        $students = Student::query()
                            ->whereIn('id', array_map('intval', (array) ($data['student_ids'] ?? [])))
                            ->get();

                        $targetProgram = StudyProgram::query()->withoutUnitScope()->findOrFail((int) $data['target_study_program_id']);
                        $targetCurriculum = filled($data['target_curriculum_id'] ?? null)
                            ? Curriculum::query()->withoutUnitScope()->find((int) $data['target_curriculum_id'])
                            : null;

                        $count = app(StudentManagementService::class)->transferStudyProgram(
                            students: $students,
                            targetProgram: $targetProgram,
                            targetCurriculum: $targetCurriculum,
                            reason: $data['reason'] ?? null,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.students.notifications.transferred', [
                                'count' => $count,
                                'program' => $targetProgram->name,
                            ]))
                            ->send();
                    }),

                Action::make('bulk_update_students')
                    ->label(__('academic.students.actions.bulk_update'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->modalHeading(__('academic.students.modals.bulk_update_heading'))
                    ->modalDescription(__('academic.students.fields.bulk_update_helper'))
                    ->schema(array_merge([
                        Select::make('student_ids')
                            ->label(__('academic.students.fields.selected_students'))
                            ->options(static fn (): array => self::studentSelectOptions())
                            ->multiple()
                            ->searchable()
                            ->required(),
                    ], StudentResource::bulkUpdateModalSchema()))
                    ->action(static function (array $data): void {
                        $students = Student::query()
                            ->whereIn('id', array_map('intval', (array) ($data['student_ids'] ?? [])))
                            ->get();

                        $count = app(StudentManagementService::class)->bulkUpdateStudents($students, $data);

                        if ($count === 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.students.notifications.bulk_update_empty'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('academic.students.notifications.bulk_updated', ['count' => $count]))
                            ->send();
                    }),

                Action::make('copy_student')
                    ->label(__('academic.students.actions.copy_student'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->modalHeading(__('academic.students.modals.copy_heading'))
                    ->modalDescription(__('academic.students.modals.copy_description'))
                    ->schema([
                        Select::make('source_student_id')
                            ->label(__('academic.students.fields.source_student'))
                            ->options(static fn (): array => self::studentSelectOptions())
                            ->searchable()
                            ->required(),
                        TextInput::make('new_nim')
                            ->label(__('academic.students.fields.new_nim'))
                            ->required()
                            ->maxLength(30)
                            ->unique(table: 'academic_students', column: 'nim'),
                        Select::make('target_study_program_id')
                            ->label(__('academic.students.fields.target_study_program'))
                            ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->required(),
                        TextInput::make('new_full_name')
                            ->label(__('academic.students.fields.new_full_name'))
                            ->maxLength(150),
                    ])
                    ->action(static function (array $data): void {
                        $source = Student::query()->findOrFail((int) $data['source_student_id']);

                        $cloned = app(StudentManagementService::class)->duplicateStudent(
                            source: $source,
                            newNim: (string) $data['new_nim'],
                            targetStudyProgramId: (int) $data['target_study_program_id'],
                            newFullName: $data['new_full_name'] ?? null,
                        );

                        Notification::make()
                            ->success()
                            ->title(__('academic.students.notifications.copied', ['nim' => $cloned->nim]))
                            ->send();
                    }),
            ])
                ->label(__('academic.students.actions.aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),

            ActionGroup::make([
                Action::make('print_student_list')
                    ->label(__('academic.students.actions.print_student_list'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => $this->reportUrl(StudentReportService::TYPE_STUDENT_LIST))
                    ->openUrlInNewTab(),
                Action::make('print_transfer_students')
                    ->label(__('academic.students.actions.print_transfer_students'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => $this->reportUrl(StudentReportService::TYPE_TRANSFER_STUDENTS))
                    ->openUrlInNewTab(),
                Action::make('print_krs')
                    ->label(__('academic.students.actions.print_krs'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => $this->reportUrl(StudentReportService::TYPE_KRS))
                    ->openUrlInNewTab(),
                Action::make('print_khs')
                    ->label(__('academic.students.actions.print_khs'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => $this->reportUrl(StudentReportService::TYPE_KHS))
                    ->openUrlInNewTab(),
                Action::make('print_provisional_transcript')
                    ->label(__('academic.students.actions.print_provisional_transcript'))
                    ->icon(Heroicon::OutlinedPrinter)
                    ->url(fn (): string => $this->reportUrl(StudentReportService::TYPE_PROVISIONAL_TRANSCRIPT))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.students.actions.print'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Build a report route URL forwarding any currently active table filters.
     */
    private function reportUrl(string $reportType): string
    {
        $filters = is_array($this->tableFilters) ? $this->tableFilters : [];

        $query = array_filter([
            'study_program_id' => $filters['study_program_id']['value'] ?? null,
            'cohort_year' => $filters['cohort_year']['value'] ?? null,
            'status_code' => $filters['status_code']['value'] ?? null,
            'learning_system' => $filters['learning_system']['value'] ?? null,
            'ref_registration_type_id' => $filters['ref_registration_type_id']['value'] ?? null,
            'admission_track_id' => $filters['admission_track_id']['value'] ?? null,
            'admission_wave_id' => $filters['admission_wave_id']['value'] ?? null,
            'curriculum_year' => $filters['curriculum_year']['value'] ?? null,
        ], static fn (mixed $value): bool => filled($value));

        return route('academic.reports.students', array_merge(['reportType' => $reportType], $query));
    }

    /**
     * Build unit-scoped student selector options ("NIM - Full Name").
     *
     * @return array<int, string>
     */
    private static function studentSelectOptions(): array
    {
        return Student::query()
            ->orderBy('nim')
            ->get()
            ->mapWithKeys(static fn (Student $student): array => [
                $student->getKey() => sprintf('%s - %s', $student->nim, $student->full_name),
            ])
            ->all();
    }
}
