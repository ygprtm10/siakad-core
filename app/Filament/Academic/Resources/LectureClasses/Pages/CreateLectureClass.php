<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Create page (Detail Kelas) for SIM Akademik Perkuliahan > Data Kelas > Kelas Kuliah.
 */
class CreateLectureClass extends CreateRecord
{
    protected static string $resource = LectureClassResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.lecture_classes.titles.detail');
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
                ->action('create'),

            Action::make('cancel')
                ->label(__('academic.class_data.lecture_classes.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Atomically create the LectureClass record and synchronize lecturers,
     * weekly schedules, and all three Sebaran pivots.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        $service = app(LectureClassService::class);
        $fillable = (new LectureClass)->getFillable();
        $modelData = Arr::only($data, $fillable);

        $payload = [
            'teaching_method' => $modelData['teaching_method'] ?? LectureClass::TEACHING_METHOD_SINGLE,
            'primary_employee_id' => $data['primary_employee_id'] ?? null,
            'team_lecturers' => $data['team_lecturers'] ?? [],
            'weekly_schedules' => $data['weekly_schedules'] ?? [],
            'distributed_study_program_ids' => $service->collectDistributedStudyProgramIdsFromForm($data),
            'distributed_lecture_system_ids' => $data['distributed_lecture_system_ids'] ?? [],
            'distributed_student_class_ids' => $data['distributed_student_class_ids'] ?? [],
        ];

        return DB::transaction(static function () use ($modelData, $payload, $service): LectureClass {
            /** @var LectureClass $class */
            $class = LectureClass::query()->create($modelData);
            $service->syncClassDetails($class, $payload);

            return $class;
        });
    }

    protected function getRedirectUrl(): string
    {
        return LectureClassResource::getUrl('view', ['record' => $this->record]);
    }
}
