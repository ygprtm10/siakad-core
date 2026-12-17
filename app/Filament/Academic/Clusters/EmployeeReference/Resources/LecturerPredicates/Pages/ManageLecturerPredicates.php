<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\LecturerPredicates\Pages;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\LecturerPredicates\LecturerPredicateResource;
use App\Models\Reference\RefLecturerPredicate;
use App\Services\Academic\LecturerPredicateCopyService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Modal management page for lecturer predicates (Predikat Dosen) under SIM Akademik Data Pelengkap > Pegawai
 * with transactional Copy Data ("Salin Data") across academic periods.
 */
class ManageLecturerPredicates extends ManageRecords
{
    protected static string $resource = LecturerPredicateResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.employee_references.lecturer_predicates.page_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copyData')
                ->label(__('academic.employee_references.lecturer_predicates.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('warning')
                ->visible(static fn (): bool => Auth::user()?->can('create', RefLecturerPredicate::class) ?? false)
                ->modalHeading(__('academic.employee_references.lecturer_predicates.actions.copy_modal_heading'))
                ->modalDescription(__('academic.employee_references.lecturer_predicates.actions.copy_modal_description'))
                ->modalSubmitActionLabel(__('academic.employee_references.lecturer_predicates.actions.copy_submit'))
                ->fillForm(fn (): array => [
                    'target_period_id' => filled($this->tableFilters['ref_academic_period_id']['value'] ?? null)
                        ? (int) $this->tableFilters['ref_academic_period_id']['value']
                        : LecturerPredicateResource::getDefaultPeriodId(),
                ])
                ->schema([
                    Select::make('source_period_id')
                        ->label(__('academic.employee_references.lecturer_predicates.fields.source_period'))
                        ->options(static fn (): array => LecturerPredicateResource::getPeriodSelectOptions())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->required(),
                    Select::make('target_period_id')
                        ->label(__('academic.employee_references.lecturer_predicates.fields.target_period'))
                        ->options(static fn (): array => LecturerPredicateResource::getPeriodSelectOptions())
                        ->searchable()
                        ->preload()
                        ->native(false)
                        ->different('source_period_id')
                        ->required(),
                ])
                ->action(static function (array $data): void {
                    $result = app(LecturerPredicateCopyService::class)->copyPeriod(
                        sourcePeriodId: (int) $data['source_period_id'],
                        targetPeriodId: (int) $data['target_period_id'],
                    );

                    if ($result['source_count'] === 0) {
                        Notification::make()
                            ->title(__('academic.employee_references.lecturer_predicates.notifications.copy_empty_title'))
                            ->body(__('academic.employee_references.lecturer_predicates.notifications.copy_empty_body'))
                            ->warning()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__('academic.employee_references.lecturer_predicates.notifications.copied_title'))
                        ->body(__('academic.employee_references.lecturer_predicates.notifications.copied_body', [
                            'created' => $result['created'],
                            'updated' => $result['updated'],
                        ]))
                        ->success()
                        ->send();
                }),
            CreateAction::make()
                ->label(__('academic.employee_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus)
                ->fillForm(fn (): array => [
                    'ref_academic_period_id' => filled($this->tableFilters['ref_academic_period_id']['value'] ?? null)
                        ? (int) $this->tableFilters['ref_academic_period_id']['value']
                        : LecturerPredicateResource::getDefaultPeriodId(),
                    'min_score' => 0,
                    'max_score' => 0,
                ]),
        ];
    }
}
