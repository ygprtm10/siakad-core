<?php

namespace App\Filament\Academic\Resources\Employees;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureSession;
use App\Models\Academic\TeachingSchedule;
use App\Services\Academic\EmployeeScheduleService;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Support\Icons\Heroicon;

class ScheduleDetailAction
{
    public static function make(): Action
    {
        $labels = __('academic.employees.schedule');

        return Action::make('view')
            ->label($labels['view'])->button()->hiddenLabel()->size('sm')
            ->color('info')->icon(Heroicon::OutlinedEye)->tooltip($labels['view'])
            ->modalHidden(fn ($record) => self::url($record) !== null)
            ->action(function ($record) {
                $url = self::url($record);
                if ($url !== null) {
                    return redirect()->to($url);
                }
            })
            ->modalHeading($labels['detail'])
            ->modalDescription($labels['unlinked'])
            ->modalSubmitAction(false)
            ->schema(function ($record) use ($labels): array {
                $columns = $labels['columns'];
                $weekly = $record instanceof LectureSession;
                $entries = [
                    TextEntry::make('course_class_label')->label($columns['course_class_full']),
                    TextEntry::make('academicPeriod.name')->label(__('academic.employees.filters.academic_period'))->placeholder('-'),
                    TextEntry::make($weekly ? 'formatted_full_day_date' : 'day_name')->label($columns['day_date']),
                    TextEntry::make('time_range')->label($columns['time'])
                        ->state($weekly ? $record->start_time_formatted.' – '.$record->end_time_formatted : $record->time_range),
                    TextEntry::make($weekly ? 'resolved_print_room_name' : 'resolved_room_label')->label($columns['room'])->placeholder('-'),
                ];
                if ($weekly) {
                    $entries[] = TextEntry::make('topic')->label($columns['topic'])->placeholder('-');
                    $entries[] = TextEntry::make('status_label')->label($columns['status'])->badge();
                } else {
                    $entries[] = TextEntry::make('resolved_study_program_label')->label($columns['study_program']);
                    $entries[] = TextEntry::make('credits')->label($columns['credits']);
                }

                return $entries;
            });
    }

    private static function url(TeachingSchedule|LectureSession $record): ?string
    {
        $service = app(EmployeeScheduleService::class);
        if ($record instanceof LectureSession) {
            $session = $service->matchingSession($record);
            $class = $session?->lectureClass;
        } else {
            $class = $service->matchingClass($record);
        }
        if (! $class || ! LectureClassResource::canView($class)) {
            return null;
        }

        return isset($session)
            ? LectureClassResource::getUrl('view-schedule', ['record' => $class, 'session' => $session->id], panel: 'academic')
            : LectureClassResource::getUrl('view', ['record' => $class], panel: 'academic');
    }
}
