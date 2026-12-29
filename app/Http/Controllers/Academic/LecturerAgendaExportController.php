<?php

namespace App\Http\Controllers\Academic;

use App\Enums\UserRole;
use App\Services\Academic\LecturerAgendaService;
use Filament\Facades\Filament;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class LecturerAgendaExportController
{
    public function __invoke(Request $request, LecturerAgendaService $agenda): Response
    {
        $user = $request->user();
        abort_unless($user && $user->is_active && ! $user->isExpired()
            && $user->hasRole(UserRole::Lecturer->value) && $user->lecturer
            && $user->canAccessPanel(Filament::getPanel('academic')), 403);

        $data = $request->validate(['week' => ['nullable', 'date_format:Y-m-d']]);
        $start = isset($data['week']) ? Carbon::parse($data['week']) : today();
        $start = $start->startOfWeek(1);
        $events = $agenda->events($user->lecturer, $start);
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//SiakadCore//Lecturer Agenda//EN', 'CALSCALE:GREGORIAN'];

        foreach ($events as $event) {
            $lines[] = 'BEGIN:VEVENT';
            $lines[] = 'UID:'.$event['uid'].'-lecturer-'.$user->lecturer->id.'@siakadcore';
            $lines[] = 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z');
            $date = Carbon::parse($event['date'], config('app.timezone'));
            if ($event['start_time'] && $event['end_time']) {
                $from = Carbon::parse($event['date'].' '.$event['start_time'], config('app.timezone'));
                $to = Carbon::parse($event['date'].' '.$event['end_time'], config('app.timezone'));
                if ($to->lte($from)) {
                    $to->addDay();
                }
                $lines[] = 'DTSTART:'.$from->utc()->format('Ymd\THis\Z');
                $lines[] = 'DTEND:'.$to->utc()->format('Ymd\THis\Z');
            } else {
                $lines[] = 'DTSTART;VALUE=DATE:'.$date->format('Ymd');
                $lines[] = 'DTEND;VALUE=DATE:'.$date->copy()->addDay()->format('Ymd');
            }
            $lines[] = 'SUMMARY:'.$this->escape($event['label']);
            if ($event['location']) {
                $lines[] = 'LOCATION:'.$this->escape($event['location']);
            }
            $lines[] = 'END:VEVENT';
        }
        $lines[] = 'END:VCALENDAR';
        $content = implode("\r\n", array_map($this->fold(...), $lines))."\r\n";

        return response($content, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="agenda-'.$start->toDateString().'.ics"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function escape(string $value): string
    {
        return str_replace(["\\", "\r\n", "\r", "\n", ';', ','], ["\\\\", '\n', '\n', '\n', '\;', '\,'], $value);
    }

    private function fold(string $line): string
    {
        $parts = [];
        while (strlen($line) > 75) {
            $part = mb_strcut($line, 0, 75, 'UTF-8');
            $parts[] = $part;
            $line = substr($line, strlen($part));
            if (strlen($line) > 74) {
                $part = mb_strcut($line, 0, 74, 'UTF-8');
                $parts[] = ' '.$part;
                $line = substr($line, strlen($part));
            }
        }
        $parts[] = ($parts ? ' ' : '').$line;

        return implode("\r\n", $parts);
    }
}
