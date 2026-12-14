<?php

namespace App\Services\Admission;

use App\Exceptions\AdmissionException;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackRequirement;
use App\Models\Admission\AdmissionTrackSelection;
use App\Models\Admission\AdmissionTrackSelectionComposition;
use Illuminate\Support\Facades\DB;

/**
 * Copies relational registration period sub-tab configurations (selection stages,
 * selection compositions, and registration requirements) from a source period
 * into a target period atomically.
 */
class RegistrationPeriodCopyService
{
    /**
     * Copy selection stage rows (Seleksi Pendaftaran) from source period into target period.
     *
     * @return array{created: int, updated: int, skipped: int}
     *
     * @throws AdmissionException
     */
    public function copySelections(
        AdmissionTrack $sourceTrack,
        AdmissionTrack $targetTrack,
        bool $overwriteExisting = false,
    ): array {
        $this->assertDifferentTracks($sourceTrack, $targetTrack);

        $sourceRows = AdmissionTrackSelection::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->orderBy('sequence_order')
            ->get();

        if ($sourceRows->isEmpty()) {
            throw new AdmissionException(__('spmb.registration_periods.copy.source_empty_selections'));
        }

        return DB::transaction(static function () use ($sourceRows, $targetTrack, $overwriteExisting): array {
            $created = 0;
            $updated = 0;
            $skipped = 0;

            $existingByKey = AdmissionTrackSelection::query()
                ->where('admission_track_id', $targetTrack->getKey())
                ->get()
                ->keyBy(static fn (AdmissionTrackSelection $row): string => sprintf(
                    '%d:%d',
                    $row->ref_study_program_id,
                    $row->ref_selection_type_id,
                ));

            foreach ($sourceRows as $sourceRow) {
                $compositeKey = sprintf(
                    '%d:%d',
                    $sourceRow->ref_study_program_id,
                    $sourceRow->ref_selection_type_id,
                );

                /** @var AdmissionTrackSelection|null $existing */
                $existing = $existingByKey->get($compositeKey);

                $payload = [
                    'sequence_order' => $sourceRow->sequence_order,
                    'weight_percentage' => $sourceRow->weight_percentage,
                    'start_date' => $sourceRow->start_date,
                    'end_date' => $sourceRow->end_date,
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

                AdmissionTrackSelection::query()->create([
                    'admission_track_id' => $targetTrack->getKey(),
                    'ref_study_program_id' => $sourceRow->ref_study_program_id,
                    'ref_selection_type_id' => $sourceRow->ref_selection_type_id,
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

    /**
     * Copy selection weight composition rows (Komposisi Seleksi) from source period into target period.
     *
     * @return array{created: int, updated: int, skipped: int}
     *
     * @throws AdmissionException
     */
    public function copySelectionCompositions(
        AdmissionTrack $sourceTrack,
        AdmissionTrack $targetTrack,
        bool $overwriteExisting = false,
    ): array {
        $this->assertDifferentTracks($sourceTrack, $targetTrack);

        $sourceRows = AdmissionTrackSelectionComposition::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->get();

        if ($sourceRows->isEmpty()) {
            throw new AdmissionException(__('spmb.registration_periods.copy.source_empty_compositions'));
        }

        return DB::transaction(static function () use ($sourceRows, $targetTrack, $overwriteExisting): array {
            $created = 0;
            $updated = 0;
            $skipped = 0;

            $existingByKey = AdmissionTrackSelectionComposition::query()
                ->where('admission_track_id', $targetTrack->getKey())
                ->get()
                ->keyBy(static fn (AdmissionTrackSelectionComposition $row): string => sprintf(
                    '%d:%d:%d',
                    $row->ref_selection_type_id,
                    $row->ref_program_type_id,
                    $row->ref_selection_composition_id,
                ));

            foreach ($sourceRows as $sourceRow) {
                $compositeKey = sprintf(
                    '%d:%d:%d',
                    $sourceRow->ref_selection_type_id,
                    $sourceRow->ref_program_type_id,
                    $sourceRow->ref_selection_composition_id,
                );

                /** @var AdmissionTrackSelectionComposition|null $existing */
                $existing = $existingByKey->get($compositeKey);

                $payload = [
                    'weight_percentage' => $sourceRow->weight_percentage,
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

                AdmissionTrackSelectionComposition::query()->create([
                    'admission_track_id' => $targetTrack->getKey(),
                    'ref_selection_type_id' => $sourceRow->ref_selection_type_id,
                    'ref_program_type_id' => $sourceRow->ref_program_type_id,
                    'ref_selection_composition_id' => $sourceRow->ref_selection_composition_id,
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

    /**
     * Copy registration requirement rows (Syarat Pendaftaran) from source period into target period.
     *
     * @return array{created: int, updated: int, skipped: int}
     *
     * @throws AdmissionException
     */
    public function copyRequirements(
        AdmissionTrack $sourceTrack,
        AdmissionTrack $targetTrack,
        bool $overwriteExisting = false,
    ): array {
        $this->assertDifferentTracks($sourceTrack, $targetTrack);

        $sourceRows = AdmissionTrackRequirement::query()
            ->where('admission_track_id', $sourceTrack->getKey())
            ->get();

        if ($sourceRows->isEmpty()) {
            throw new AdmissionException(__('spmb.registration_periods.copy.source_empty_requirements'));
        }

        return DB::transaction(static function () use ($sourceRows, $targetTrack, $overwriteExisting): array {
            $created = 0;
            $updated = 0;
            $skipped = 0;

            $existingByKey = AdmissionTrackRequirement::query()
                ->where('admission_track_id', $targetTrack->getKey())
                ->get()
                ->keyBy(static fn (AdmissionTrackRequirement $row): string => sprintf(
                    '%d:%d',
                    $row->ref_requirement_type_id,
                    $row->ref_selection_requirement_id,
                ));

            foreach ($sourceRows as $sourceRow) {
                $compositeKey = sprintf(
                    '%d:%d',
                    $sourceRow->ref_requirement_type_id,
                    $sourceRow->ref_selection_requirement_id,
                );

                /** @var AdmissionTrackRequirement|null $existing */
                $existing = $existingByKey->get($compositeKey);

                $payload = [
                    'is_mandatory' => $sourceRow->is_mandatory,
                    'requires_upload' => $sourceRow->requires_upload,
                    'document_count' => $sourceRow->document_count,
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

                AdmissionTrackRequirement::query()->create([
                    'admission_track_id' => $targetTrack->getKey(),
                    'ref_requirement_type_id' => $sourceRow->ref_requirement_type_id,
                    'ref_selection_requirement_id' => $sourceRow->ref_selection_requirement_id,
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

    /**
     * Guard against copying a registration period onto itself.
     *
     * @throws AdmissionException
     */
    private function assertDifferentTracks(AdmissionTrack $sourceTrack, AdmissionTrack $targetTrack): void
    {
        if ($sourceTrack->getKey() === $targetTrack->getKey()) {
            throw new AdmissionException(__('spmb.program_distributions.notifications.same_track_error'));
        }
    }
}
