<?php

namespace App\Jobs\Feeder;

use App\Enums\FeederEntityType;
use App\Exceptions\FeederException;
use App\Models\Academic\StudyPlanItem;
use App\Models\Reference\AcademicPeriod;
use App\Services\Feeder\FeederPreFlightService;
use App\Services\Feeder\Mappers\StudyPlanItemMapper;
use App\Services\Feeder\NeoFeederClient;

/**
 * Pushes finalized course grades to Neo Feeder via UpdateNilaiPerkuliahanKelas.
 */
class PushCourseGradeJob extends AbstractFeederPushJob
{
    protected function entityType(): FeederEntityType
    {
        return FeederEntityType::CourseGrade;
    }

    protected function modelClass(): string
    {
        return StudyPlanItem::class;
    }

    protected function defaultAction(): string
    {
        return 'UpdateNilaiPerkuliahanKelas';
    }

    protected function syncRecord(
        int $recordId,
        NeoFeederClient $client,
        FeederPreFlightService $preFlightService,
        ?AcademicPeriod $period,
    ): array {
        $item = StudyPlanItem::query()
            ->with(['studyPlan.student', 'courseClass'])
            ->find($recordId);

        if ($item === null) {
            throw new FeederException('Study plan item record not found.', '900');
        }

        $mapper = app(StudyPlanItemMapper::class);
        $action = 'UpdateNilaiPerkuliahanKelas';
        $payload = [
            'key' => $mapper->toGradeKey($item),
            'record' => $mapper->toGradePayload($item),
        ];
        $response = $client->post($action, $payload);
        $syncedAt = now();

        $item->forceFill([
            'feeder_grade_synced_at' => $syncedAt,
            'feeder_synced_at' => $syncedAt,
        ])->save();

        return ['action' => $action, 'payload' => $payload, 'response' => $response];
    }
}
