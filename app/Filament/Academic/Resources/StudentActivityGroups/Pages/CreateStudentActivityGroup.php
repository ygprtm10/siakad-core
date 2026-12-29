<?php

namespace App\Filament\Academic\Resources\StudentActivityGroups\Pages;

use App\Filament\Academic\Resources\StudentActivityGroups\StudentActivityGroupResource;
use App\Models\StudentAffairs\StudentActivityGroup;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;

/**
 * Create page for Kelompok Aktivitas supporting pre-filled ?parent_id & ?activity_type_code
 * when opened from the row "+ Tambah Sub Kelompok" action.
 */
class CreateStudentActivityGroup extends CreateRecord
{
    protected static string $resource = StudentActivityGroupResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.groups.detail_heading');
    }

    protected function fillForm(): void
    {
        parent::fillForm();

        $prefill = [];

        $parentId = request()->query('parent_id');
        if (is_numeric($parentId) && (int) $parentId > 0) {
            $parent = StudentActivityGroup::query()->find((int) $parentId);
            if ($parent instanceof StudentActivityGroup) {
                $prefill['parent_id'] = (int) $parent->getKey();
                $prefill['activity_type_code'] = (string) $parent->activity_type_code;
            }
        }

        $typeCode = request()->query('activity_type_code');
        if (! isset($prefill['activity_type_code']) && is_string($typeCode) && trim($typeCode) !== '') {
            $prefill['activity_type_code'] = trim($typeCode);
        }

        if ($prefill !== []) {
            $this->form->fill(array_merge([
                'is_active' => true,
            ], $prefill));
        }
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('student_activity.actions.back_to_list'))
                ->color('gray')
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->url(static fn (): string => StudentActivityGroupResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('student_activity.actions.save'))
                ->color('success')
                ->icon(Heroicon::OutlinedCheck)
                ->visible(static fn (): bool => StudentActivityGroupResource::canCreate())
                ->action('create'),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordCreation(array $data): Model
    {
        return app(StudentActivityService::class)->saveGroup($data);
    }

    protected function getRedirectUrl(): string
    {
        /** @var StudentActivityGroup $record */
        $record = $this->getRecord();

        return StudentActivityGroupResource::getUrl('view', ['record' => $record], panel: 'academic');
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title(__('student_activity.groups.notifications.created'));
    }
}
