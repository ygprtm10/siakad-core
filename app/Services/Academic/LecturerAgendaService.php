<?php

namespace App\Services\Academic;

use App\Models\Academic\Lecturer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class LecturerAgendaService
{
    public function events(Lecturer $lecturer, Carbon $start): Collection
    {
        $lecturerId = $lecturer->id;
        $end = $start->copy()->addWeek();
        $classes = \App\Models\Academic\LectureClass::withoutUnitScope()
            ->whereHas('lecturers', fn ($q) => $q->where('employee_id', $lecturerId))->get();
        $ids = $classes->modelKeys();
        $events = collect();

        $sessions = \App\Models\Academic\LectureClassSession::query()->whereIn('lecture_class_id', $ids)
            ->whereBetween('session_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->with('lectureClass.course')->get();
        foreach ($sessions as $session) {
            $class = $session->lectureClass;
            $events->push(['uid' => 'session-'.$session->id, 'start_time' => $session->start_time, 'end_time' => $session->end_time, 'date' => $session->session_date->toDateString(), 'time' => $session->time_range,
                'type' => 'timetable', 'label' => ($class->course?->name ?? '—').' · '.$class->name
                    .' · '.html_entity_decode(strip_tags((string) ($session->actual_topic ?: $session->planned_topic))),
                'url' => '?service=timetable&semester='.$class->ref_academic_period_id.'&week='.$start->toDateString(),
                'location' => $session->room_display_label ?: $session->location]);
        }

        $exams = \App\Models\Academic\LectureClassExam::query()->whereIn('lecture_class_id', $ids)
            ->whereBetween('exam_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->with('lectureClass.course')->get();
        foreach ($exams as $exam) {
            $class = $exam->lectureClass;
            $events->push(['uid' => 'exam-'.$exam->id, 'start_time' => $exam->start_time, 'end_time' => $exam->end_time, 'date' => $exam->exam_date->toDateString(), 'time' => $exam->time_range,
                'type' => 'exams', 'label' => strtoupper($exam->exam_type).' · '.($class->course?->name ?? '—').' · '.$class->name,
                'url' => '?service=exams&lecture='.$class->id, 'location' => $exam->room_display_label]);
        }

        $defenses = \App\Models\Academic\FinalProject::query()->whereNotNull('defense_date')
            ->whereBetween('defense_date', [$start->toDateString(), $end->copy()->subDay()->toDateString()])
            ->where(function ($q) use ($lecturerId): void {
                $q->where('first_supervisor_id', $lecturerId)->orWhere('second_supervisor_id', $lecturerId)
                    ->orWhere('first_examiner_id', $lecturerId)->orWhere('second_examiner_id', $lecturerId);
            })->get();
        $thesisUrl = \App\Filament\Academic\Resources\FinalTheses\FinalThesisResource::canViewAny()
            ? \App\Filament\Academic\Resources\FinalTheses\FinalThesisResource::getUrl('index', [], panel: 'academic')
            : null;
        foreach ($defenses as $project) {
            $events->push(['uid' => 'defense-'.$project->id, 'start_time' => null, 'end_time' => null, 'date' => $project->defense_date->toDateString(), 'time' => '',
                'type' => 'thesis', 'label' => $project->title, 'url' => $thesisUrl, 'location' => null]);
        }

        return $events->sortBy(['date', 'time'])->values();
    }
}
