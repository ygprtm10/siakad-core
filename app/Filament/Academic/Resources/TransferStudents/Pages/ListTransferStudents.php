<?php

namespace App\Filament\Academic\Resources\TransferStudents\Pages;

use App\Filament\Academic\Pages\Reports\TransferStudentsReportPage;
use App\Filament\Academic\Resources\TransferStudents\TransferStudentResource;
use App\Models\Academic\AcademicUnitSetting;
use App\Services\Academic\StudyProgramSettingService;
use App\Services\Academic\TransferStudentService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * List page for SIM Akademik Perkuliahan > Administrasi > Transfer Mahasiswa
 * (slug: set-transfermhs, heading: Mahasiswa Pindahan, subheading: Mahasiswa Pindahan dan Konversi Nilai).
 *
 * Registers ALL header actions unconditionally:
 * 1. Green Hitung Ulang confirmation modal
 * 2. Amber Pindah Program Studi (Pindah / Mutasi Mahasiswa) modal
 * 3. Cyan Cetak dropdown with 1 item ONLY: Laporan Daftar Mahasiswa Pindahan
 */
class ListTransferStudents extends ListRecords
{
    protected static string $resource = TransferStudentResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.administrasi.transfer_student.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.administrasi.transfer_student.subheading');
    }

    /**
     * Register all 3 header actions unconditionally; visibility is controlled via ->visible().
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            // 1. Green Hitung Ulang confirmation modal
            Action::make('recalculateTransferCredits')
                ->label(__('academic.administrasi.transfer_student.actions.recalculate'))
                ->icon(Heroicon::OutlinedCalculator)
                ->color('success')
                ->visible(static fn (): bool => TransferStudentResource::canManage())
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedArrowPath)
                ->modalHeading(__('academic.administrasi.transfer_student.modals.recalculate.heading'))
                ->modalDescription(__('academic.administrasi.transfer_student.modals.recalculate.description'))
                ->modalSubmitActionLabel(__('academic.administrasi.transfer_student.modals.recalculate.confirm_button'))
                ->modalCancelActionLabel(__('academic.administrasi.transfer_student.actions.cancel'))
                ->action(static function (): void {
                    $result = app(TransferStudentService::class)->recalculateTransferCredits();

                    Notification::make()
                        ->success()
                        ->title(__('academic.administrasi.transfer_student.notifications.recalculated', [
                            'count' => $result['updated'],
                            'credits' => $result['total_credits'],
                        ]))
                        ->send();
                }),

            // 2. Amber Pindah Program Studi modal (Pindah / Mutasi Mahasiswa)
            Action::make('transferStudyProgram')
                ->label(__('academic.administrasi.transfer_student.actions.transfer_program'))
                ->icon(Heroicon::OutlinedArrowRightCircle)
                ->color('warning')
                ->visible(static fn (): bool => TransferStudentResource::canManage())
                ->modalHeading(__('academic.administrasi.transfer_student.modals.transfer_program.heading'))
                ->modalWidth('lg')
                ->modalSubmitActionLabel(__('academic.administrasi.transfer_student.modals.transfer_program.submit_button'))
                ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                ->modalCancelActionLabel(__('academic.administrasi.transfer_student.actions.cancel'))
                ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                ->schema([
                    Select::make('student_id')
                        ->label(__('academic.administrasi.transfer_student.modals.transfer_program.fields.student'))
                        ->placeholder(__('academic.administrasi.transfer_student.modals.transfer_program.placeholders.student'))
                        ->options(static fn (): array => app(TransferStudentService::class)->getTransferableStudentOptions())
                        ->searchable()
                        ->native(false)
                        ->required(),

                    Select::make('new_study_program_id')
                        ->label(__('academic.administrasi.transfer_student.modals.transfer_program.fields.new_program'))
                        ->options(static fn (): array => app(TransferStudentService::class)->getStudyProgramOptions())
                        ->searchable()
                        ->native(false)
                        ->required(),

                    TextInput::make('new_nim')
                        ->label(__('academic.administrasi.transfer_student.modals.transfer_program.fields.new_nim'))
                        ->placeholder(__('academic.administrasi.transfer_student.modals.transfer_program.placeholders.new_nim'))
                        ->maxLength(30)
                        ->required(),
                ])
                ->action(static function (array $data): void {
                    $updated = app(TransferStudentService::class)->transferStudyProgram(
                        studentId: (int) $data['student_id'],
                        newStudyProgramId: (int) $data['new_study_program_id'],
                        newNim: (string) $data['new_nim'],
                    );

                    Notification::make()
                        ->success()
                        ->title(__('academic.administrasi.transfer_student.notifications.transferred_title'))
                        ->body(__('academic.administrasi.transfer_student.notifications.transferred_body', [
                            'name' => (string) $updated->full_name,
                            'nim' => (string) $updated->nim,
                            'program' => (string) ($updated->studyProgram?->formatted_name ?? '-'),
                        ]))
                        ->send();
                }),

            // 3. Cyan Cetak dropdown with 1 item ONLY: Laporan Daftar Mahasiswa Pindahan
            ActionGroup::make([
                Action::make('printTransferStudentsReport')
                    ->label(__('academic.administrasi.transfer_student.actions.print_report_item'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(fn (): string => TransferStudentsReportPage::getUrl($this->currentReportQueryParams(), panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.administrasi.transfer_student.actions.print_group'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }

    /**
     * Collect active filters to prefill Laporan > Mahasiswa > Mahasiswa Transfer.
     *
     * @return array<string, mixed>
     */
    public function currentReportQueryParams(): array
    {
        $filters = is_array($this->tableFilters ?? null) ? $this->tableFilters : [];
        $prodiId = $filters['study_program_id']['value'] ?? null;

        return array_filter([
            'unit' => is_numeric($prodiId) && (int) $prodiId > 0
                ? StudyProgramSettingService::buildUnitKey(AcademicUnitSetting::UNIT_TYPE_STUDY_PROGRAM, (int) $prodiId)
                : null,
            'entry_year' => $filters['entry_year']['value'] ?? null,
            'registration_type' => $filters['transfer_type']['value'] ?? null,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');
    }
}
