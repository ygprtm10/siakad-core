<?php

namespace App\Filament\Academic\Resources\StudentActivityDocumentTypes\Pages;

use App\Filament\Academic\Resources\StudentActivityDocumentTypes\StudentActivityDocumentTypeResource;
use App\Services\Academic\StudentActivityService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Kemahasiswaan > Aktivitas > Jenis Dokumen Pendukung
 * (slug: ms-jenisdokumenaktivitasmhs, heading: Jenis Dokumen, subtitle: Daftar Jenis Dokumen Pendukung).
 */
class ListStudentActivityDocumentTypes extends ListRecords
{
    protected static string $resource = StudentActivityDocumentTypeResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('student_activity.document_types.heading');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('student_activity.document_types.subheading');
    }

    /**
     * Register all header actions unconditionally; visibility controlled via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('student_activity.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->visible(static fn (): bool => StudentActivityDocumentTypeResource::canCreate())
                ->modalHeading(__('student_activity.document_types.modals.create_heading'))
                ->modalWidth('md')
                ->modalSubmitActionLabel(__('student_activity.actions.save'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                ->modalCancelActionLabel(__('student_activity.actions.cancel'))
                ->createAnother(false)
                ->mutateDataUsing(static function (array $data): array {
                    $service = app(StudentActivityService::class);
                    $name = trim((string) ($data['name'] ?? ''));

                    $data['name'] = $name;
                    if (blank($data['code'] ?? null)) {
                        $data['code'] = $service->generateNextDocumentTypeCode($name);
                    }
                    $data['sort_order'] = $service->nextDocumentTypeSortOrder();

                    return $data;
                })
                ->successNotificationTitle(__('student_activity.document_types.notifications.created')),
        ];
    }
}
