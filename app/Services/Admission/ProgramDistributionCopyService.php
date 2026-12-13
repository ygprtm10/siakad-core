<?php

namespace App\Services\Admission;

use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackStudyProgram;
use Illuminate\Support\Facades\DB;

/**
 * Copies study program distribution configurations (quotas, passing grades, NIM prefixes, sequence digits)
 * from a source registration period track into a target registration period track atomically.
 */
class ProgramDistributionCopyService
{
    /**
     * Copy all study program distributions from the source track into the target track.
     *
     * @return array{created: int, updated: int, skipped: int}
     *
     * @throws AdmissionException
     */
    public function copyFromTrack(
        AdmissionTrack $sourceTrack,
        AdmissionTrack $targetTrack,
        bool $overwriteExisting = false,
    ): array {
        if ($sourceTrack->getKey() === $targetTrack->getKey()) {
            throw new AdmissionException(__('spmb.program_distributions.notifications.same_track_error'));
        }

        $sourceRows = AdmissionTrackStudyProgram::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->get();

        if ($sourceRows->isEmpty()) {
            throw new AdmissionException(__('spmb.program_distributions.notifications.source_empty_error'));
        }

        return DB::transaction(static function () use ($sourceRows, $targetTrack, $overwriteExisting): array {
            $created = 0;
            $updated = 0;
            $skipped = 0;

            $existingByProgramId = AdmissionTrackStudyProgram::query()
                ->where('admission_track_id', $targetTrack->getKey())
                ->get()
                ->keyBy('ref_study_program_id');

            foreach ($sourceRows as $sourceRow) {
                $existing = $existingByProgramId->get($sourceRow->ref_study_program_id);

                $payload = [
                    'ref_program_type_id' => $sourceRow->ref_program_type_id,
                    'choice_type' => $sourceRow->choice_type,
                    'quota' => $sourceRow->quota,
                    'passing_grade' => $sourceRow->passing_grade,
                    'nim_prefix' => $sourceRow->nim_prefix,
                    'nim_sequence_digits' => $sourceRow->nim_sequence_digits,
                ];

                if ($existing !== null) {
                    if ($overwriteExisting) {
                        $existing->update($payload);
                        $updated++;
                    } else {
                        $skipped++;
                    }

                    continue;
                }

                AdmissionTrackStudyProgram::query()->create([
                    'admission_track_id' => $targetTrack->getKey(),
                    'ref_study_program_id' => $sourceRow->ref_study_program_id,
                    ...$payload,
                ]);
                $created++;
            }

            return [
                'created' => $created,
                'updated' => $updated,
                'skipped' => $skipped,
            ];
        });
    }
}
