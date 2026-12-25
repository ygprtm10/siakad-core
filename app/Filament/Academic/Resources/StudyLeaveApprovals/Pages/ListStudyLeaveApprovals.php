<?php

namespace App\Filament\Academic\Resources\StudyLeaveApprovals\Pages;

use App\Filament\Academic\Resources\StudyLeaveApprovals\StudyLeaveApprovalResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Berhenti Studi (set-berhentistudi).
 */
class ListStudyLeaveApprovals extends ListRecords
{
    protected static string $resource = StudyLeaveApprovalResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.study_leave_approval.title');
    }
}
