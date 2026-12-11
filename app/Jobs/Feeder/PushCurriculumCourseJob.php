<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\CurriculumCourse;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\CurriculumCourseMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes Curriculum-Course pivot records to Neo Feeder via InsertMatkulKurikulum.
 */
class PushCurriculumCourseJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::CurriculumCourse;
    }

    protected function modelClass(): string
    {
        return CurriculumCourse::class;
    }

    protected function defaultAction(): string
    {
        return 'InsertMatkulKurikulum';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $curriculumCourse = CurriculumCourse::query()
            ->with(['curriculum', 'course'])
            ->find($recordId);

        if ($curriculumCourse === null) {
            throw new FeederException('Curriculum course record not found.', '900');
        }

        $mapper = app(CurriculumCourseMapper::class);
        $action = 'InsertMatkulKurikulum';
        $payload = ['record' => $mapper->toFeederPayload($curriculumCourse)];
        $response = $client->post($action, $payload);
        $data = is_array($response['data'] ?? null) ? $response['data'] : [];
        $feederId = $mapper->extractFeederId($data);

        $curriculumCourse->forceFill([
            'feeder_id' => $feederId ?? $curriculumCourse->feeder_id,
            'feeder_synced_at' => now(),
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
