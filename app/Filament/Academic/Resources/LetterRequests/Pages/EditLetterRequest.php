<?php

namespace App\Filament\Academic\Resources\LetterRequests\Pages;

use App\Filament\Academic\Resources\LetterRequests\LetterRequestResource;
use App\Models\Academic\LetterRequest;
use App\Models\Academic\LetterTemplate;
use App\Services\Academic\LetterRequestService;
use Filament\Actions\Action;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Validation\ValidationException;

/**
 * Edit page for SIM Akademik Portal > Pengajuan Surat (Detail Pengajuan Surat / data-pengajuansurat).
 */
class EditLetterRequest extends EditRecord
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
                ->action('save'),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Re-synchronize applicant unit, identity snapshots, and selected letter template before saving.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $role = (string) ($data['applicant_role'] ?? LetterRequest::ROLE_STUDENT);
        $studentId = $role === LetterRequest::ROLE_STUDENT && is_numeric($data['student_id'] ?? null)
            ? (int) $data['student_id']
            : null;
        $employeeId = $role === LetterRequest::ROLE_LECTURER && is_numeric($data['employee_id'] ?? null)
            ? (int) $data['employee_id']
            : null;

        $resolved = app(LetterRequestService::class)->resolveApplicantUnit($role, $studentId, $employeeId);

        if ($resolved['unit_type'] !== null && $resolved['unit_id'] !== null) {
            $data['unit_type'] = $resolved['unit_type'];
            $data['unit_id'] = $resolved['unit_id'];
            $data['applicant_code'] = $resolved['applicant_code'];
            $data['applicant_name'] = $resolved['applicant_name'];
        }

        $data['applicant_role'] = $role;
        $data['student_id'] = $studentId;
        $data['employee_id'] = $employeeId;

        $templateId = is_numeric($data['letter_template_id'] ?? null)
            ? (int) $data['letter_template_id']
            : null;

        if ($templateId !== null) {
            $template = LetterTemplate::query()->find($templateId);

            if (! $template instanceof LetterTemplate) {
                throw ValidationException::withMessages([
                    'data.letter_template_id' => __('academic.letter_requests.validation.template_required'),
                ]);
            }

            $data['letter_template_id'] = (int) $template->getKey();
            $data['letter_type'] = (string) $template->page_file;
        }

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        return LetterRequestResource::canView($this->record)
            ? LetterRequestResource::getUrl('view', ['record' => $this->record], panel: 'academic')
            : LetterRequestResource::getUrl('index', panel: 'academic');
    }
}
