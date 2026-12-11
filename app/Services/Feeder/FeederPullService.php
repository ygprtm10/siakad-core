<?php

namespace App\Services\Feeder;

use App\Enums\FeederBatchStatus;
use App\Enums\FeederEntityType;
use App\Enums\FeederLogStatus;
use App\Enums\FeederSyncDirection;
use App\Enums\RegionLevel;
use App\Exceptions\FeederException;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Feeder\FeederSyncBatch;
use App\Models\Feeder\FeederSyncLog;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Models\Reference\Region;
use App\Models\Reference\RegistrationType;
use App\Models\Reference\Religion;
use App\Models\Reference\StudyProgram;
use App\Models\User;
use App\Services\Feeder\Mappers\ReferenceMapper;
use App\Services\Reference\RegionService;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Handles Neo Feeder pull synchronization for national references and initial UUID matching without duplication.
 */
class FeederPullService
{
    public function __construct(
        private readonly NeoFeederClient $client,
        private readonly ReferenceMapper $referenceMapper,
        private readonly FeederErrorTranslator $errorTranslator,
        private readonly RegionService $regionService,
    ) {}

    /**
     * Pull administrative regions via GetWilayah and upsert ref_regions in province -> regency -> district order.
     */
    public function pullRegions(?User $actor = null, string $filter = '', int $limit = 0, int $offset = 0): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::Region, $actor);

        try {
            $requestPayload = [
                'filter' => $filter,
                'limit' => $limit,
                'offset' => $offset,
            ];
            $response = $this->client->post('GetWilayah', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $mappedRows = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromRegionRow($row);

                if ($mapped !== null) {
                    $mappedRows[] = $mapped;
                }
            }

            $levelRank = [
                RegionLevel::Province->value => 1,
                RegionLevel::Regency->value => 2,
                RegionLevel::District->value => 3,
            ];

            usort($mappedRows, static function (array $left, array $right) use ($levelRank): int {
                $leftRank = $levelRank[$left['level']->value] ?? 99;
                $rightRank = $levelRank[$right['level']->value] ?? 99;

                return $leftRank <=> $rightRank;
            });

            $batch->update(['total_records' => count($mappedRows)]);

            $syncedAt = now();
            $successCount = 0;

            DB::transaction(function () use ($mappedRows, $syncedAt, &$successCount): void {
                /** @var array<string, int> $feederToLocalId */
                $feederToLocalId = Region::query()->pluck('id', 'feeder_region_id')->all();

                foreach ($mappedRows as $item) {
                    $parentLocalId = null;

                    if ($item['parent_feeder_region_id'] !== null) {
                        $parentLocalId = $feederToLocalId[$item['parent_feeder_region_id']] ?? null;
                    }

                    $region = Region::query()->updateOrCreate(
                        ['feeder_region_id' => $item['feeder_region_id']],
                        [
                            'parent_id' => $parentLocalId,
                            'name' => $item['name'],
                            'level' => $item['level'],
                            'feeder_synced_at' => $syncedAt,
                        ],
                    );

                    $feederToLocalId[$item['feeder_region_id']] = $region->id;
                    $successCount++;
                }
            });

            $this->regionService->clearCache();

            $this->recordSuccessLog(
                $batch,
                FeederEntityType::Region,
                null,
                Region::class,
                'GetWilayah',
                $requestPayload,
                ['synced_count' => $successCount],
            );

            $batch->update([
                'success_count' => $successCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::Region, Region::class, 'GetWilayah', $exception);
        }
    }

    /**
     * Pull religion master records via GetAgama and upsert ref_religions.
     */
    public function pullReligions(?User $actor = null): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::Religion, $actor);

        try {
            $requestPayload = ['filter' => '', 'limit' => 0, 'offset' => 0];
            $response = $this->client->post('GetAgama', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $batch->update(['total_records' => count($rows)]);
            $syncedAt = now();
            $successCount = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromReligionRow($row);

                if ($mapped === null) {
                    continue;
                }

                Religion::query()->updateOrCreate(
                    ['feeder_code' => $mapped['feeder_code']],
                    [
                        'name' => $mapped['name'],
                        'is_active' => true,
                        'feeder_synced_at' => $syncedAt,
                    ],
                );
                $successCount++;
            }

            $this->recordSuccessLog($batch, FeederEntityType::Religion, null, Religion::class, 'GetAgama', $requestPayload, ['synced_count' => $successCount]);

            $batch->update([
                'success_count' => $successCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::Religion, Religion::class, 'GetAgama', $exception);
        }
    }

    /**
     * Pull student registration types via GetJenisPendaftaran and upsert ref_registration_types.
     */
    public function pullRegistrationTypes(?User $actor = null): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::RegistrationType, $actor);

        try {
            $requestPayload = ['filter' => '', 'limit' => 0, 'offset' => 0];
            $response = $this->client->post('GetJenisPendaftaran', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $batch->update(['total_records' => count($rows)]);
            $syncedAt = now();
            $successCount = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromRegistrationTypeRow($row);

                if ($mapped === null) {
                    continue;
                }

                RegistrationType::query()->updateOrCreate(
                    ['feeder_code' => $mapped['feeder_code']],
                    [
                        'name' => $mapped['name'],
                        'is_active' => true,
                        'feeder_synced_at' => $syncedAt,
                    ],
                );
                $successCount++;
            }

            $this->recordSuccessLog($batch, FeederEntityType::RegistrationType, null, RegistrationType::class, 'GetJenisPendaftaran', $requestPayload, ['synced_count' => $successCount]);

            $batch->update([
                'success_count' => $successCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::RegistrationType, RegistrationType::class, 'GetJenisPendaftaran', $exception);
        }
    }

    /**
     * Pull study programs via GetProdi, matching existing local programs by UUID or code to prevent duplicates.
     */
    public function pullStudyPrograms(?User $actor = null): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::StudyProgram, $actor);

        try {
            $requestPayload = ['filter' => '', 'limit' => 0, 'offset' => 0];
            $response = $this->client->post('GetProdi', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $batch->update(['total_records' => count($rows)]);
            $syncedAt = now();
            $successCount = 0;
            $skippedCount = 0;
            $defaultFacultyId = Faculty::query()->orderBy('id')->value('id');

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromStudyProgramRow($row);

                if ($mapped === null) {
                    $skippedCount++;

                    continue;
                }

                $program = StudyProgram::query()
                    ->withoutUnitScope()
                    ->where('feeder_id', $mapped['feeder_id'])
                    ->orWhere('code', $mapped['code'])
                    ->first();

                if ($program !== null) {
                    $program->forceFill([
                        'feeder_id' => $mapped['feeder_id'],
                        'name' => $mapped['name'],
                        'degree_level' => $mapped['degree_level'],
                        'is_active' => $mapped['is_active'],
                        'feeder_synced_at' => $syncedAt,
                    ])->save();
                    $successCount++;

                    continue;
                }

                if ($defaultFacultyId === null) {
                    $skippedCount++;

                    continue;
                }

                StudyProgram::query()->create([
                    'faculty_id' => $defaultFacultyId,
                    'code' => $mapped['code'],
                    'name' => $mapped['name'],
                    'degree_level' => $mapped['degree_level'],
                    'feeder_id' => $mapped['feeder_id'],
                    'feeder_synced_at' => $syncedAt,
                    'is_active' => $mapped['is_active'],
                ]);
                $successCount++;
            }

            $this->recordSuccessLog($batch, FeederEntityType::StudyProgram, null, StudyProgram::class, 'GetProdi', $requestPayload, [
                'synced_count' => $successCount,
                'skipped_count' => $skippedCount,
            ]);

            $batch->update([
                'success_count' => $successCount,
                'skipped_count' => $skippedCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::StudyProgram, StudyProgram::class, 'GetProdi', $exception);
        }
    }

    /**
     * Pull academic periods via GetSemester and upsert ref_academic_periods by period code.
     */
    public function pullAcademicPeriods(?User $actor = null): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::AcademicPeriod, $actor);

        try {
            $requestPayload = ['filter' => '', 'limit' => 0, 'offset' => 0];
            $response = $this->client->post('GetSemester', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $batch->update(['total_records' => count($rows)]);
            $syncedAt = now();
            $successCount = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromAcademicPeriodRow($row);

                if ($mapped === null) {
                    continue;
                }

                $period = AcademicPeriod::query()->where('code', $mapped['code'])->first();

                if ($period !== null) {
                    $period->forceFill([
                        'name' => $mapped['name'],
                        'academic_year' => $mapped['academic_year'],
                        'semester_type' => $mapped['semester_type'],
                        'start_date' => $mapped['start_date'] ?? $period->start_date,
                        'end_date' => $mapped['end_date'] ?? $period->end_date,
                        'feeder_id' => $mapped['feeder_id'],
                        'feeder_synced_at' => $syncedAt,
                    ])->save();
                } else {
                    AcademicPeriod::query()->create([
                        'code' => $mapped['code'],
                        'name' => $mapped['name'],
                        'academic_year' => $mapped['academic_year'],
                        'semester_type' => $mapped['semester_type'],
                        'start_date' => $mapped['start_date'],
                        'end_date' => $mapped['end_date'],
                        'is_active' => false,
                        'feeder_id' => $mapped['feeder_id'],
                        'feeder_synced_at' => $syncedAt,
                    ]);
                }

                $successCount++;
            }

            $this->recordSuccessLog($batch, FeederEntityType::AcademicPeriod, null, AcademicPeriod::class, 'GetSemester', $requestPayload, ['synced_count' => $successCount]);

            $batch->update([
                'success_count' => $successCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::AcademicPeriod, AcademicPeriod::class, 'GetSemester', $exception);
        }
    }

    /**
     * Pull all core national references (regions, religions, registration types, study programs, academic periods).
     *
     * @return array<string, FeederSyncBatch>
     */
    public function pullAllReferences(?User $actor = null): array
    {
        return [
            'regions' => $this->pullRegions($actor),
            'religions' => $this->pullReligions($actor),
            'registration_types' => $this->pullRegistrationTypes($actor),
            'study_programs' => $this->pullStudyPrograms($actor),
            'academic_periods' => $this->pullAcademicPeriods($actor),
        ];
    }

    /**
     * Pull existing student records via GetListMahasiswa and match UUIDs to local students by NIM/NIK without duplicating.
     */
    public function matchInitialStudents(?User $actor = null, ?AcademicPeriod $period = null, string $filter = ''): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::StudentMatch, $actor, $period);

        try {
            $requestPayload = ['filter' => $filter, 'limit' => 0, 'offset' => 0];
            $response = $this->client->post('GetListMahasiswa', $requestPayload);
            $rows = is_array($response['data'] ?? null) ? $response['data'] : [];

            $batch->update(['total_records' => count($rows)]);
            $syncedAt = now();
            $matchedCount = 0;
            $skippedCount = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromStudentMatchRow($row);

                if ($mapped === null) {
                    $skippedCount++;

                    continue;
                }

                $student = null;

                if ($mapped['nim'] !== '') {
                    $student = Student::query()
                        ->withoutUnitScope()
                        ->where('nim', $mapped['nim'])
                        ->first();
                }

                if ($student === null && $mapped['national_id_number'] !== null) {
                    $student = Student::query()
                        ->withoutUnitScope()
                        ->where('national_id_number', $mapped['national_id_number'])
                        ->first();
                }

                if ($student === null) {
                    $skippedCount++;

                    continue;
                }

                $updates = ['feeder_synced_at' => $syncedAt];

                if ($mapped['feeder_id'] !== null) {
                    $updates['feeder_id'] = $mapped['feeder_id'];
                }

                if ($mapped['feeder_registration_id'] !== null) {
                    $updates['feeder_registration_id'] = $mapped['feeder_registration_id'];
                }

                $student->forceFill($updates)->save();

                $this->recordSuccessLog(
                    $batch,
                    FeederEntityType::StudentMatch,
                    $student->id,
                    Student::class,
                    'GetListMahasiswa',
                    $requestPayload,
                    $row,
                );
                $matchedCount++;
            }

            $batch->update([
                'success_count' => $matchedCount,
                'skipped_count' => $skippedCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::StudentMatch, Student::class, 'GetListMahasiswa', $exception);
        }
    }

    /**
     * Pull existing lecturers and teaching assignments via GetListDosen & GetListPenugasanDosen and match UUIDs locally.
     */
    public function matchInitialLecturers(?User $actor = null, ?AcademicPeriod $period = null, string $filter = ''): FeederSyncBatch
    {
        $batch = $this->createPullBatch(FeederEntityType::LecturerMatch, $actor, $period);

        try {
            $requestPayload = ['filter' => $filter, 'limit' => 0, 'offset' => 0];
            $lecturerResponse = $this->client->post('GetListDosen', $requestPayload);
            $assignmentResponse = $this->client->post('GetListPenugasanDosen', $requestPayload);

            $lecturerRows = is_array($lecturerResponse['data'] ?? null) ? $lecturerResponse['data'] : [];
            $assignmentRows = is_array($assignmentResponse['data'] ?? null) ? $assignmentResponse['data'] : [];

            $allRows = array_merge(
                array_map(static fn (mixed $r): array => ['action' => 'GetListDosen', 'row' => $r], $lecturerRows),
                array_map(static fn (mixed $r): array => ['action' => 'GetListPenugasanDosen', 'row' => $r], $assignmentRows),
            );

            $batch->update(['total_records' => count($allRows)]);
            $syncedAt = now();
            $matchedCount = 0;
            $skippedCount = 0;

            foreach ($allRows as $entry) {
                $row = $entry['row'];
                $action = $entry['action'];

                if (! is_array($row)) {
                    continue;
                }

                $mapped = $this->referenceMapper->fromLecturerMatchRow($row);

                if ($mapped === null) {
                    $skippedCount++;

                    continue;
                }

                $lecturer = $this->findMatchingLecturer($mapped);

                if ($lecturer === null) {
                    $skippedCount++;

                    continue;
                }

                $updates = ['feeder_synced_at' => $syncedAt];

                if ($mapped['feeder_id'] !== null) {
                    $updates['feeder_id'] = $mapped['feeder_id'];
                }

                if ($mapped['feeder_assignment_id'] !== null) {
                    $updates['feeder_assignment_id'] = $mapped['feeder_assignment_id'];
                }

                $lecturer->forceFill($updates)->save();

                $this->recordSuccessLog(
                    $batch,
                    FeederEntityType::LecturerMatch,
                    $lecturer->id,
                    Lecturer::class,
                    $action,
                    $requestPayload,
                    $row,
                );
                $matchedCount++;
            }

            $batch->update([
                'success_count' => $matchedCount,
                'skipped_count' => $skippedCount,
                'status' => FeederBatchStatus::Completed,
                'finished_at' => now(),
            ]);

            return $batch->refresh();
        } catch (Throwable $exception) {
            return $this->failPullBatch($batch, FeederEntityType::LecturerMatch, Lecturer::class, 'GetListPenugasanDosen', $exception);
        }
    }

    /**
     * Find an existing local lecturer matching feeder_id, nidn, or nuptk.
     *
     * @param  array{feeder_id: ?string, feeder_assignment_id: ?string, nidn: ?string, nuptk: ?string, full_name: string}  $mapped
     */
    private function findMatchingLecturer(array $mapped): ?Lecturer
    {
        if ($mapped['feeder_id'] !== null) {
            $byFeeder = Lecturer::query()->withoutUnitScope()->where('feeder_id', $mapped['feeder_id'])->first();

            if ($byFeeder !== null) {
                return $byFeeder;
            }
        }

        if ($mapped['nidn'] !== null) {
            $byNidn = Lecturer::query()->withoutUnitScope()->where('nidn', $mapped['nidn'])->first();

            if ($byNidn !== null) {
                return $byNidn;
            }
        }

        if ($mapped['nuptk'] !== null) {
            return Lecturer::query()->withoutUnitScope()->where('nuptk', $mapped['nuptk'])->first();
        }

        return null;
    }

    /**
     * Create an initial running pull batch record.
     */
    private function createPullBatch(FeederEntityType $entityType, ?User $actor = null, ?AcademicPeriod $period = null): FeederSyncBatch
    {
        return FeederSyncBatch::query()->create([
            'academic_period_id' => $period?->id,
            'entity_type' => $entityType,
            'direction' => FeederSyncDirection::Pull,
            'status' => FeederBatchStatus::Running,
            'triggered_by' => $actor?->id,
            'started_at' => now(),
        ]);
    }

    /**
     * Record a successful pull log row.
     *
     * @param  array<string, mixed>  $requestPayload
     * @param  array<string, mixed>  $responsePayload
     */
    private function recordSuccessLog(
        FeederSyncBatch $batch,
        FeederEntityType $entityType,
        ?int $entityId,
        string $modelClass,
        string $action,
        array $requestPayload,
        array $responsePayload,
    ): void {
        FeederSyncLog::query()->create([
            'sync_batch_id' => $batch->id,
            'batch_id' => (string) $batch->id,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'local_model_type' => $modelClass,
            'action' => $action,
            'direction' => FeederSyncDirection::Pull,
            'status' => FeederLogStatus::Success,
            'raw_payload' => $requestPayload,
            'raw_response' => $responsePayload,
            'synced_at' => now(),
        ]);
    }

    /**
     * Record a failed pull batch and write its translated error log entry.
     */
    private function failPullBatch(
        FeederSyncBatch $batch,
        FeederEntityType $entityType,
        string $modelClass,
        string $action,
        Throwable $exception,
    ): FeederSyncBatch {
        $errorCode = $exception instanceof FeederException ? $exception->feederErrorCode : '900';
        $rawResponse = $exception instanceof FeederException ? $exception->rawResponse : null;
        $rawPayload = $exception instanceof FeederException ? $exception->requestPayload : null;
        $translated = $this->errorTranslator->translate($errorCode, $exception->getMessage());

        FeederSyncLog::query()->create([
            'sync_batch_id' => $batch->id,
            'batch_id' => (string) $batch->id,
            'entity_type' => $entityType,
            'entity_id' => null,
            'local_model_type' => $modelClass,
            'action' => $action,
            'direction' => FeederSyncDirection::Pull,
            'status' => FeederLogStatus::Failed,
            'raw_payload' => $rawPayload,
            'raw_response' => $rawResponse,
            'error_code' => $translated['error_code'],
            'raw_error_message' => $exception->getMessage(),
            'translated_message_key' => $translated['translation_key'],
            'translated_message' => $translated['message'],
            'synced_at' => now(),
        ]);

        $batch->update([
            'failed_count' => $batch->failed_count + 1,
            'status' => FeederBatchStatus::Failed,
            'finished_at' => now(),
        ]);

        return $batch->refresh();
    }
}
