<?php

namespace Database\Seeders;

use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackProgramType;
use App\Models\Reference\RefProgramType;
use Illuminate\Database\Seeder;

/**
 * Idempotently seeds default AdmissionTrackProgramType rows (SEVIMA ms_jenispilihan)
 * for open AdmissionTrack registration periods.
 */
class AdmissionTrackProgramTypeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $programTypes = RefProgramType::query()->get()->keyBy('code');
        $ipa = $programTypes->get('IPA');
        $ips = $programTypes->get('IPS');
        $rpl = $programTypes->get('RPL');

        if ($ipa === null && $ips === null && $rpl === null) {
            return;
        }

        $openTracks = AdmissionTrack::query()
            ->active()
            ->with('wave')
            ->get()
            ->filter(static fn (AdmissionTrack $track): bool => $track->resolveLiveStatus() === 'open');

        foreach ($openTracks as $track) {
            if ($track->code === 'RPL_TRANSFER' && $rpl !== null) {
                AdmissionTrackProgramType::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_program_type_id' => $rpl->getKey(),
                    ],
                    [
                        'max_program_choices' => 1,
                        'mandatory_program_choices' => 1,
                        'notes' => 'Pilihan program studi jalur Rekognisi Pembelajaran Lampau (RPL)',
                    ],
                );

                continue;
            }

            foreach ([$ipa, $ips] as $type) {
                if ($type === null) {
                    continue;
                }

                AdmissionTrackProgramType::query()->updateOrCreate(
                    [
                        'admission_track_id' => $track->getKey(),
                        'ref_program_type_id' => $type->getKey(),
                    ],
                    [
                        'max_program_choices' => 2,
                        'mandatory_program_choices' => 1,
                        'notes' => sprintf('Pilihan program studi kelompok %s', $type->name),
                    ],
                );
            }
        }
    }
}
