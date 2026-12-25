<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Edit page (Detail Kelas) for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah.
 */
class EditLectureClass extends EditRecord
{
    protected static string $resource = LectureClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_classes.titles.detail');
    }

    /**
     * Hydrate virtual lecturer, schedule, and Sebaran pivot fields into the Edit form state.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var LectureClass $record */
        $record = $this->record;

        return array_merge(
            $data,
            app(LectureClassService::class)->extractFormStateFromRecord($record),
        );
    }

    /**
     * Register all header actions unconditionally so Filament's cachedHeaderActions
     * evaluates dynamic visibility cleanly.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.lecture_classes.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('save')
                ->label(__('academic.class_data.lecture_classes.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancel')
                ->label(__('academic.class_data.lecture_classes.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => LectureClassResource::getUrl('view', ['record' => $this->record])),

            Action::make('delete')
                ->label(__('academic.class_data.lecture_classes.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.class_data.lecture_classes.modals.delete_heading'))
                ->modalDescription(__('academic.class_data.lecture_classes.modals.delete_description'))
                ->modalSubmitActionLabel(__('academic.class_data.lecture_classes.actions.delete'))
                ->visible(fn (): bool => LectureClassResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var LectureClass $record */
                    $record = $this->record;

                    if (LectureClassResource::handleSingleDelete($record)) {
                        $this->redirect(LectureClassResource::getUrl('index'));
                    }
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Atomically update mutable LectureClass fields (preserving read-only period/course keys)
     * and synchronize lecturers, weekly schedules, and all three Sebaran pivots.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var LectureClass $record */
        $service = app(LectureClassService::class);
        $mutableColumns = [
            'name',
            'lecture_system_id',
            'student_class_id',
            'capacity',
            'class_type',
            'start_date',
            'end_date',
            'meeting_count',
            'is_impactful_campus',
            'teaching_method',
            'is_biweekly_schedule',
        ];
        $modelData = Arr::only($data, $mutableColumns);

        $payload = [
            'teaching_method' => $modelData['teaching_method'] ?? $record->teaching_method,
            'primary_employee_id' => $data['primary_employee_id'] ?? null,
            'team_lecturers' => $data['team_lecturers'] ?? [],
            'weekly_schedules' => $data['weekly_schedules'] ?? [],
            'distributed_study_program_ids' => $service->collectDistributedStudyProgramIdsFromForm($data),
            'distributed_lecture_system_ids' => $data['distributed_lecture_system_ids'] ?? [],
            'distributed_student_class_ids' => $data['distributed_student_class_ids'] ?? [],
        ];

        return DB::transaction(static function () use ($record, $modelData, $payload, $service): LectureClass {
            $record->update($modelData);
            $service->syncClassDetails($record, $payload);

            return $record;
        });
    }

    protected function getRedirectUrl(): string
    {
        return LectureClassResource::getUrl('view', ['record' => $this->record]);
    }
}
