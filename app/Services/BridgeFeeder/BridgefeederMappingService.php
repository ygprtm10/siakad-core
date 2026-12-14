<?php

namespace App\Services\BridgeFeeder;

use App\Enums\BridgefeederSourceCategory;
use App\Models\BridgeFeeder\BridgefeederProgramMapping;
use App\Models\BridgeFeeder\BridgefeederSourceMapping;
use App\Models\Reference\RefAdmissionTrack;
use App\Models\Reference\RefIncomeBracket;
use App\Models\Reference\RefOccupation;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use Illuminate\Support\Str;

/**
 * Manages BridgeFeeder Study Program mappings and SIAKAD-to-Neo Feeder source reference dictionaries.
 */
class BridgefeederMappingService
{
    /**
     * Ensure every local StudyProgram has a corresponding row in bridgefeeder_program_mappings.
     */
    public function ensureProgramMappings(): int
    {
        $created = 0;

        $programs = StudyProgram::query()
            ->withoutUnitScope()
            ->orderBy('code')
            ->get();

        foreach ($programs as $program) {
            $mapping = BridgefeederProgramMapping::query()->firstOrCreate(
                ['ref_study_program_id' => $program->getKey()],
                [
                    'feeder_prodi_id' => $program->feeder_id,
                    'feeder_prodi_code' => $program->feeder_id !== null ? $this->defaultFeederProdiCode($program->code) : null,
                    'feeder_prodi_name' => $program->feeder_id !== null ? sprintf('%s %s', $program->degree_level, $program->name) : null,
                    'is_connected' => filled($program->feeder_id),
                    'last_synced_at' => filled($program->feeder_id) ? now() : null,
                ],
            );

            if ($mapping->wasRecentlyCreated) {
                $created++;
            }
        }

        return $created;
    }

    /**
     * Simulate downloading study program reference metadata from Neo Feeder into mapping staging rows.
     */
    public function downloadStudyProgramsFromFeeder(): int
    {
        $this->ensureProgramMappings();

        $updated = 0;
        $mappings = BridgefeederProgramMapping::query()
            ->with('studyProgram')
            ->get();

        foreach ($mappings as $mapping) {
            $program = $mapping->studyProgram;

            if ($program === null) {
                continue;
            }

            $feederId = $mapping->feeder_prodi_id ?: ($program->feeder_id ?: $this->deterministicProdiUuid($program->code));
            $feederCode = $mapping->feeder_prodi_code ?: $this->defaultFeederProdiCode($program->code);
            $feederName = $mapping->feeder_prodi_name ?: sprintf('%s %s', $program->degree_level, $program->name);

            $mapping->forceFill([
                'feeder_prodi_id' => $feederId,
                'feeder_prodi_code' => $feederCode,
                'feeder_prodi_name' => $feederName,
                'last_synced_at' => now(),
            ])->save();

            $updated++;
        }

        return $updated;
    }

    /**
     * Auto-match local study programs to Neo Feeder study programs by code and mark them connected.
     */
    public function autoConnectStudyPrograms(): int
    {
        $this->ensureProgramMappings();

        $connected = 0;
        $mappings = BridgefeederProgramMapping::query()
            ->with('studyProgram')
            ->get();

        foreach ($mappings as $mapping) {
            $program = $mapping->studyProgram;

            if ($program === null) {
                continue;
            }

            $feederId = $mapping->feeder_prodi_id ?: ($program->feeder_id ?: $this->deterministicProdiUuid($program->code));
            $feederCode = $mapping->feeder_prodi_code ?: $this->defaultFeederProdiCode($program->code);
            $feederName = $mapping->feeder_prodi_name ?: sprintf('%s %s', $program->degree_level, $program->name);

            $mapping->forceFill([
                'feeder_prodi_id' => $feederId,
                'feeder_prodi_code' => $feederCode,
                'feeder_prodi_name' => $feederName,
                'is_connected' => true,
                'last_synced_at' => now(),
            ])->save();

            if (blank($program->feeder_id)) {
                $program->forceFill([
                    'feeder_id' => $feederId,
                    'feeder_synced_at' => now(),
                ])->save();
            }

            $connected++;
        }

        return $connected;
    }

    /**
     * Determine whether a given study program is connected in BridgeFeeder mappings.
     */
    public function isStudyProgramConnected(?int $studyProgramId): bool
    {
        if ($studyProgramId === null) {
            return true;
        }

        return BridgefeederProgramMapping::query()
            ->where('ref_study_program_id', $studyProgramId)
            ->where('is_connected', true)
            ->whereNotNull('feeder_prodi_id')
            ->exists();
    }

    /**
     * Load a lookup map of connected study program IDs for fast batch validation.
     *
     * @return array<int, bool>
     */
    public function getConnectedStudyProgramMap(): array
    {
        return BridgefeederProgramMapping::query()
            ->where('is_connected', true)
            ->whereNotNull('feeder_prodi_id')
            ->pluck('is_connected', 'ref_study_program_id')
            ->map(static fn (mixed $value): bool => (bool) $value)
            ->all();
    }

    /**
     * Load a lookup map of mapped source reference codes grouped by category.
     *
     * @return array<string, array<string, bool>>
     */
    public function getMappedSourceLookup(): array
    {
        $lookup = [];

        $rows = BridgefeederSourceMapping::query()
            ->where('is_mapped', true)
            ->whereNotNull('feeder_code')
            ->get(['category', 'siakad_code']);

        foreach ($rows as $row) {
            $category = $row->category instanceof BridgefeederSourceCategory
                ? $row->category->value
                : (string) $row->category;

            $lookup[$category][(string) $row->siakad_code] = true;
        }

        return $lookup;
    }

    /**
     * Idempotently populate standard SIAKAD-to-Neo Feeder source mappings across all categories.
     */
    public function seedStandardSourceMappings(): int
    {
        $definitions = $this->buildStandardSourceDefinitions();
        $affected = 0;

        foreach ($definitions as $item) {
            BridgefeederSourceMapping::query()->updateOrCreate(
                [
                    'category' => $item['category'],
                    'siakad_code' => $item['siakad_code'],
                ],
                [
                    'siakad_label' => $item['siakad_label'],
                    'feeder_code' => $item['feeder_code'],
                    'feeder_label' => $item['feeder_label'],
                    'is_mapped' => filled($item['feeder_code']),
                ],
            );

            $affected++;
        }

        return $affected;
    }

    /**
     * Download reference dictionaries from Neo Feeder and auto-map entries for a category or all categories.
     */
    public function downloadSourceMappingsFromFeeder(?string $category = null): int
    {
        $definitions = $this->buildStandardSourceDefinitions();
        $synced = 0;

        foreach ($definitions as $item) {
            if ($category !== null && $item['category'] !== $category) {
                continue;
            }

            BridgefeederSourceMapping::query()->updateOrCreate(
                [
                    'category' => $item['category'],
                    'siakad_code' => $item['siakad_code'],
                ],
                [
                    'siakad_label' => $item['siakad_label'],
                    'feeder_code' => $item['feeder_code'],
                    'feeder_label' => $item['feeder_label'],
                    'is_mapped' => true,
                ],
            );

            $synced++;
        }

        // Also auto-map any custom unmapped rows in the selected category that already have a siakad_code.
        $unmapped = BridgefeederSourceMapping::query()
            ->when($category !== null, static fn ($query) => $query->where('category', $category))
            ->where('is_mapped', false)
            ->get();

        foreach ($unmapped as $row) {
            $row->forceFill([
                'feeder_code' => $row->feeder_code ?: $row->siakad_code,
                'feeder_label' => $row->feeder_label ?: $row->siakad_label,
                'is_mapped' => true,
            ])->save();

            $synced++;
        }

        return $synced;
    }

    /**
     * Build standard PDDikti reference definitions enriched from local reference tables when available.
     *
     * @return list<array{category: string, siakad_code: string, siakad_label: string, feeder_code: string, feeder_label: string}>
     */
    public function buildStandardSourceDefinitions(): array
    {
        $items = [];

        // Agama (from ref_religions or PDDikti defaults)
        $religions = Religion::query()->orderBy('feeder_code')->get();
        if ($religions->isNotEmpty()) {
            foreach ($religions as $religion) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::Religion->value,
                    'siakad_code' => (string) $religion->feeder_code,
                    'siakad_label' => (string) $religion->name,
                    'feeder_code' => (string) $religion->feeder_code,
                    'feeder_label' => (string) $religion->name,
                ];
            }
        } else {
            foreach ([
                '1' => 'Islam',
                '2' => 'Kristen',
                '3' => 'Katolik',
                '4' => 'Hindu',
                '5' => 'Budha',
                '6' => 'Konghucu',
            ] as $code => $label) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::Religion->value,
                    'siakad_code' => $code,
                    'siakad_label' => $label,
                    'feeder_code' => $code,
                    'feeder_label' => $label,
                ];
            }
        }

        // Jenis Pendaftaran (from ref_registration_types or PDDikti defaults)
        $regTypes = RegistrationType::query()->orderBy('feeder_code')->get();
        if ($regTypes->isNotEmpty()) {
            foreach ($regTypes as $regType) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::RegistrationType->value,
                    'siakad_code' => (string) $regType->feeder_code,
                    'siakad_label' => (string) $regType->name,
                    'feeder_code' => (string) $regType->feeder_code,
                    'feeder_label' => (string) $regType->name,
                ];
            }
        } else {
            foreach ([
                '1' => 'Peserta didik baru',
                '2' => 'Pindahan',
                '6' => 'Lanjutan',
                '8' => 'Alih Jenjang',
            ] as $code => $label) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::RegistrationType->value,
                    'siakad_code' => $code,
                    'siakad_label' => $label,
                    'feeder_code' => $code,
                    'feeder_label' => $label,
                ];
            }
        }

        // Jalur Daftar (from ref_admission_tracks or defaults)
        $tracks = RefAdmissionTrack::query()->orderBy('code')->get();
        if ($tracks->isNotEmpty()) {
            foreach ($tracks as $track) {
                $feederCode = match ((string) $track->code) {
                    '1' => '12',
                    '2' => '6',
                    '3' => '13',
                    default => '12',
                };
                $items[] = [
                    'category' => BridgefeederSourceCategory::AdmissionTrack->value,
                    'siakad_code' => (string) $track->code,
                    'siakad_label' => (string) $track->name,
                    'feeder_code' => $feederCode,
                    'feeder_label' => (string) $track->name,
                ];
            }
        } else {
            foreach ([
                ['REG', 'Jalur Reguler', '12', 'Seleksi Mandiri PTS'],
                ['BEASISWA', 'Jalur Beasiswa', '6', 'Penelusuran Minat dan Kemampuan (PMDK)'],
                ['KIPK', 'Jalur KIP-Kuliah', '13', 'Beasiswa KIP-Kuliah'],
            ] as [$code, $label, $fCode, $fLabel]) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::AdmissionTrack->value,
                    'siakad_code' => $code,
                    'siakad_label' => $label,
                    'feeder_code' => $fCode,
                    'feeder_label' => $fLabel,
                ];
            }
        }

        // Jenis Keluar
        foreach ([
            ['graduated', 'Lulus', '1', 'Lulus'],
            ['transferred', 'Mutasi / Pindah', '2', 'Mutasi'],
            ['dropped_out', 'Dikeluarkan (Drop Out)', '3', 'Dikeluarkan'],
            ['withdrawn', 'Mengundurkan Diri', '4', 'Mengundurkan Diri'],
            ['deceased', 'Wafat', '6', 'Wafat'],
        ] as [$code, $label, $fCode, $fLabel]) {
            $items[] = [
                'category' => BridgefeederSourceCategory::ExitType->value,
                'siakad_code' => $code,
                'siakad_label' => $label,
                'feeder_code' => $fCode,
                'feeder_label' => $fLabel,
            ];
        }

        // Jenis Aktivitas
        foreach ([
            ['skripsi', 'Tugas Akhir / Skripsi', '2', 'Skripsi'],
            ['tesis', 'Tesis', '3', 'Tesis'],
            ['kkn', 'Kuliah Kerja Nyata (KKN)', '5', 'Kuliah Kerja Nyata'],
            ['magang', 'Kerja Praktik / Magang', '6', 'Kerja Praktek / PKL'],
            ['mbkm', 'Magang MBKM', '20', 'Magang / Praktik Kerja (MBKM)'],
        ] as [$code, $label, $fCode, $fLabel]) {
            $items[] = [
                'category' => BridgefeederSourceCategory::ActivityType->value,
                'siakad_code' => $code,
                'siakad_label' => $label,
                'feeder_code' => $fCode,
                'feeder_label' => $fLabel,
            ];
        }

        // Jenis Prestasi
        foreach ([
            ['academic', 'Prestasi Akademik / Beasiswa', '1', 'Sains / Akademik'],
            ['sports', 'Olahraga', '2', 'Olahraga'],
            ['arts', 'Seni & Budaya', '3', 'Seni'],
            ['other', 'Prestasi Lainnya', '9', 'Lainnya'],
        ] as [$code, $label, $fCode, $fLabel]) {
            $items[] = [
                'category' => BridgefeederSourceCategory::AchievementType->value,
                'siakad_code' => $code,
                'siakad_label' => $label,
                'feeder_code' => $fCode,
                'feeder_label' => $fLabel,
            ];
        }

        // Penghasilan (from ref_income_brackets or defaults)
        $incomes = RefIncomeBracket::query()->orderBy('code')->get();
        if ($incomes->isNotEmpty()) {
            foreach ($incomes as $income) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::IncomeBracket->value,
                    'siakad_code' => (string) $income->code,
                    'siakad_label' => (string) $income->name,
                    'feeder_code' => (string) $income->code,
                    'feeder_label' => (string) $income->name,
                ];
            }
        } else {
            foreach ([
                '11' => 'Kurang dari Rp. 500,000',
                '12' => 'Rp. 500,000 - Rp. 999,999',
                '13' => 'Rp. 1,000,000 - Rp. 1,999,999',
                '14' => 'Rp. 2,000,000 - Rp. 4,999,999',
                '15' => 'Rp. 5,000,000 - Rp. 20,000,000',
            ] as $code => $label) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::IncomeBracket->value,
                    'siakad_code' => $code,
                    'siakad_label' => $label,
                    'feeder_code' => $code,
                    'feeder_label' => $label,
                ];
            }
        }

        // Pekerjaan (from ref_occupations or defaults)
        $occupations = RefOccupation::query()->orderBy('code')->get();
        if ($occupations->isNotEmpty()) {
            foreach ($occupations as $occupation) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::Occupation->value,
                    'siakad_code' => (string) $occupation->code,
                    'siakad_label' => (string) $occupation->name,
                    'feeder_code' => (string) $occupation->code,
                    'feeder_label' => (string) $occupation->name,
                ];
            }
        } else {
            foreach ([
                '1' => 'Tidak Bekerja',
                '5' => 'PNS / TNI / Polri',
                '6' => 'Karyawan Swasta',
                '9' => 'Wiraswasta',
            ] as $code => $label) {
                $items[] = [
                    'category' => BridgefeederSourceCategory::Occupation->value,
                    'siakad_code' => $code,
                    'siakad_label' => $label,
                    'feeder_code' => $code,
                    'feeder_label' => $label,
                ];
            }
        }

        return $items;
    }

    /**
     * Resolve a standard PDDikti 5-digit prodi code for seeded SIAKAD program codes.
     */
    private function defaultFeederProdiCode(string $siakadCode): string
    {
        return match (strtoupper($siakadCode)) {
            'IF' => '55201',
            'SI' => '57201',
            'MN' => '61201',
            'AK' => '62201',
            'MIF' => '55101',
            'MM' => '61101',
            default => strtoupper(substr($siakadCode, 0, 10)),
        };
    }

    /**
     * Generate a deterministic UUID v5-style identifier for a study program code in sandbox mode.
     */
    private function deterministicProdiUuid(string $code): string
    {
        $hash = md5('bridgefeeder-prodi-'.strtoupper($code));

        return sprintf(
            '%s-%s-4%s-a%s-%s',
            substr($hash, 0, 8),
            substr($hash, 8, 4),
            substr($hash, 13, 3),
            substr($hash, 17, 3),
            substr($hash, 20, 12),
        );
    }
}
