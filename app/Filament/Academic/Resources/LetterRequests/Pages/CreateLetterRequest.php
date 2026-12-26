<?php

namespace App\Filament\Academic\Resources\LetterRequests\Pages;

use App\Filament\Academic\Resources\LetterRequests\LetterRequestResource;
use App\Models\Academic\LetterRequest;
use App\Models\Academic\LetterTemplate;
use App\Services\Academic\LetterRequestService;
use Filament\Actions\Action;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Create page for SIM Akademik Portal > Pengajuan Surat (Detail Pengajuan Surat / data-pengajuansurat).
 */
class CreateLetterRequest extends CreateRecord
{
    protected static string $resource = LetterRequestResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.letter_requests.titles.detail');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.letter_requests.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LetterRequestResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.letter_requests.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('create'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Resolve applicant unit hierarchy, snapshot applicant code/name, validate template selection,
     * and stamp default processing workflow metadata before insert.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $role = (string) ($data['applicant_role'] ?? LetterRequest::ROLE_STUDENT);
        $studentId = $role === LetterRequest::ROLE_STUDENT && is_numeric($data['student_id'] ?? null)
            ? (int) $data['student_id']
            : null;
        $employeeId = $role === LetterRequest::ROLE_LECTURER && is_numeric($data['employee_id'] ?? null)
            ? (int) $data['employee_id']
            : null;

        $resolved = app(LetterRequestService::class)->resolveApplicantUnit($role, $studentId, $employeeId);

        if ($resolved['unit_type'] === null || $resolved['unit_id'] === null) {
            throw ValidationException::withMessages([
                $role === LetterRequest::ROLE_STUDENT ? 'data.student_id' : 'data.employee_id' => __('academic.letter_requests.validation.applicant_required'),
            ]);
        }

        $templateId = is_numeric($data['letter_template_id'] ?? null)
            ? (int) $data['letter_template_id']
            : null;
        $template = $templateId !== null ? LetterTemplate::query()->find($templateId) : null;

        if (! $template instanceof LetterTemplate) {
            throw ValidationException::withMessages([
                'data.letter_template_id' => __('academic.letter_requests.validation.template_required'),
            ]);
        }

        $data['applicant_role'] = $role;
        $data['student_id'] = $studentId;
        $data['employee_id'] = $employeeId;
        $data['applicant_code'] = $resolved['applicant_code'];
        $data['applicant_name'] = $resolved['applicant_name'];
        $data['unit_type'] = $resolved['unit_type'];
        $data['unit_id'] = $resolved['unit_id'];
        $data['letter_template_id'] = (int) $template->getKey();
        $data['letter_type'] = (string) $template->page_file;
        $data['submitted_at'] = now();
        $data['is_validated'] = false;
        $data['status'] = LetterRequest::STATUS_PROCESSING;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LetterRequestResource::canView($this->record)
            ? LetterRequestResource::getUrl('view', ['record' => $this->record], panel: 'academic')
            : LetterRequestResource::getUrl('index', panel: 'academic');
    }
}
