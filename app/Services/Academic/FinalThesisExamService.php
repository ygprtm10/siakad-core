<?php

namespace App\Services\Academic;

use App\Models\Academic\FinalThesis;
use App\Models\Reference\RefClassroom;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class FinalThesisExamService
{
    public function state(FinalThesis $thesis): array
    {
        return [
            'exam_requirements' => $thesis->exam_requirements ?? [],
            'exam_date' => $thesis->exam_date?->format('Y-m-d'),
            'exam_start_time' => $thesis->exam_start_time,
            'exam_end_time' => $thesis->exam_end_time,
            'exam_room_id' => $thesis->exam_room_id,
        ];
    }

    public function save(FinalThesis $thesis, array $input, array $original): FinalThesis
    {
        $input = array_replace(array_fill_keys(array_keys($original), null), $input);
        $input['exam_requirements'] = array_values($input['exam_requirements'] ?? []);
        $schedule = ['exam_date', 'exam_start_time', 'exam_end_time', 'exam_room_id'];
        foreach ($schedule as $field) {
            if (blank($input[$field])) {
                $input[$field] = null;
            }
        }
        $required = collect($input)->only($schedule)->filter()->isEmpty() ? 'nullable' : 'required';
        $data = Validator::make(['data' => $input], [
            'data.exam_requirements' => ['array'],
            'data.exam_requirements.*' => ['array:name,met,notes'],
            'data.exam_requirements.*.name' => ['required', 'string', 'max:200', 'distinct:ignore_case'],
            'data.exam_requirements.*.met' => ['required', 'boolean'],
            'data.exam_requirements.*.notes' => ['nullable', 'string', 'max:500'],
            'data.exam_date' => [$required, 'date_format:Y-m-d'],
            'data.exam_start_time' => [$required, 'date_format:H:i'],
            'data.exam_end_time' => [$required, 'date_format:H:i', 'after:data.exam_start_time'],
            'data.exam_room_id' => [$required, 'integer', 'exists:ref_classrooms,id'],
        ])->validate()['data'];

        return DB::transaction(function () use ($thesis, $original, $data) {
            if ($data['exam_room_id']) {
                RefClassroom::query()->lockForUpdate()->findOrFail($data['exam_room_id']);
            }
            $current = FinalThesis::query()->lockForUpdate()->findOrFail($thesis->id);
            if ($this->state($current) != $original) {
                throw ValidationException::withMessages(['data.exam_date' => __('academic.final_theses.exams.stale')]);
            }

            $required = app(FinalThesisSettingsService::class)->checklist($current->stage_snapshots ?? []);
            $submitted = array_column($data['exam_requirements'], null, 'name');
            foreach ($required as $item) {
                $row = $submitted[$item['name']] ?? null;
                if (! $row || ($data['exam_date'] && ! $row['met'])) {
                    throw ValidationException::withMessages(['data.exam_requirements' => __('academic.thesis_settings.required')]);
                }
            }

            if ($data['exam_room_id'] && FinalThesis::query()->whereKeyNot($current->id)
                ->where('exam_room_id', $data['exam_room_id'])
                ->whereDate('exam_date', $data['exam_date'])
                ->where('exam_start_time', '<', $data['exam_end_time'])
                ->where('exam_end_time', '>', $data['exam_start_time'])->exists()) {
                throw ValidationException::withMessages(['data.exam_room_id' => __('academic.final_theses.exams.conflict')]);
            }

            $current->update($data);

            return $current->refresh();
        });
    }
}
