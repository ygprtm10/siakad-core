<?php

namespace App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\Pages;

use App\Filament\Academic\Clusters\CurriculumManagement\Resources\Courses\CourseResource;
use App\Filament\Academic\Pages\CourseReportPage;
use App\Services\Academic\CourseCatalogService;
use App\Services\Academic\CourseRpsExcelService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\Callout;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Storage;
use Throwable;
use UnexpectedValueException;

/**
 * Daftar Mata Kuliah list page under Perkuliahan > Manajemen Kurikulum with native Filament 5
 * toolbar dropdowns (Aksi: Salin MK & Import RPS; Cetak: Laporan Matakuliah).
 */
class ListCourses extends ListRecords
{
    protected static string $resource = CourseResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('academic.curriculum_management.courses.list_title');
    }

    /**
     * Header toolbar actions providing SEVIMA-aligned Aksi and Cetak dropdowns.
     *
     * @return array<int, Action|ActionGroup>
     */
    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('academic.curriculum_management.courses.actions.add'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success'),

            ActionGroup::make([
                Action::make('copyCourses')
                    ->label(__('academic.curriculum_management.courses.actions.copy_courses'))
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->visible(static fn (): bool => CourseResource::canManageCatalog())
                    ->modalHeading(__('academic.curriculum_management.courses.modals.copy_courses.heading'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.courses.modals.copy_courses.submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.courses.modals.copy_courses.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('danger'))
                    ->schema([
                        Select::make('source_year')
                            ->label(__('academic.curriculum_management.courses.fields.source_curriculum_year'))
                            ->options(static fn (): array => app(CourseCatalogService::class)->getCurriculumYearOptions())
                            ->placeholder(__('academic.curriculum_management.courses.placeholders.all_curriculum_years'))
                            ->searchable()
                            ->native(false)
                            ->required(),
                        Select::make('target_year')
                            ->label(__('academic.curriculum_management.courses.fields.target_curriculum_year'))
                            ->options(static fn (): array => app(CourseCatalogService::class)->getCurriculumYearOptions())
                            ->placeholder(__('academic.curriculum_management.courses.placeholders.select_target_year'))
                            ->searchable()
                            ->native(false)
                            ->different('source_year')
                            ->required(),
                    ])
                    ->action(function (array $data, CourseCatalogService $catalogService): void {
                        $activeProdiFilter = $this->tableFilters['prodi_pengampu']['value'] ?? null;
                        $unitFilterKey = is_string($activeProdiFilter) ? $activeProdiFilter : null;

                        $result = $catalogService->copyCoursesToCurriculumYear(
                            sourceYear: (string) $data['source_year'],
                            targetYear: (string) $data['target_year'],
                            activeUnitFilterKey: $unitFilterKey,
                        );

                        if ($result['total'] === 0) {
                            Notification::make()
                                ->warning()
                                ->title(__('academic.curriculum_management.courses.notifications.copy_empty', [
                                    'source' => $data['source_year'],
                                ]))
                                ->send();

                            return;
                        }

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.courses.notifications.copy_summary_title', [
                                'source' => $data['source_year'],
                                'target' => $data['target_year'],
                            ]))
                            ->body(__('academic.curriculum_management.courses.notifications.copy_summary_body', [
                                'copied' => $result['copied'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['copied'] > 0) {
                            $notification->success();
                        } else {
                            $notification->info();
                        }

                        $notification->send();
                        $this->resetTable();
                    }),

                Action::make('importRps')
                    ->label(__('academic.curriculum_management.courses.actions.import_rps'))
                    ->icon(Heroicon::OutlinedArrowUpTray)
                    ->visible(static fn (): bool => CourseResource::canManageCatalog())
                    ->modalHeading(__('academic.curriculum_management.courses.modals.import_rps.heading'))
                    ->modalSubmitActionLabel(__('academic.curriculum_management.courses.modals.import_rps.submit'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success'))
                    ->modalCancelActionLabel(__('academic.curriculum_management.courses.modals.import_rps.cancel'))
                    ->modalCancelAction(static fn (Action $action): Action => $action->color('warning'))
                    ->schema([
                        Callout::make(__('academic.curriculum_management.courses.modals.import_rps.callout_heading'))
                            ->info()
                            ->description(__('academic.curriculum_management.courses.modals.import_rps.instructions')),
                        Actions::make([
                            Action::make('downloadRpsTemplate')
                                ->label(__('academic.curriculum_management.courses.actions.download_template'))
                                ->icon(Heroicon::OutlinedArrowDownTray)
                                ->color('info')
                                ->url(static fn (): string => route('academic.courses.rps-template')),
                        ]),
                        FileUpload::make('file')
                            ->label(__('academic.curriculum_management.courses.fields.upload_file'))
                            ->disk('local')
                            ->directory('tmp-rps-imports')
                            ->visibility('private')
                            ->preventFilePathTampering()
                            ->acceptedFileTypes([
                                CourseRpsExcelService::MIME_TYPE_XLSX,
                                CourseRpsExcelService::MIME_TYPE_XLS,
                            ])
                            ->maxSize(2048)
                            ->required()
                            ->helperText(__('academic.curriculum_management.courses.modals.import_rps.file_helper')),
                    ])
                    ->action(function (array $data, CourseRpsExcelService $excelService): void {
                        $relativePath = (string) ($data['file'] ?? '');
                        $disk = Storage::disk('local');

                        try {
                            $result = $excelService->importFromFile($disk->path($relativePath));
                        } catch (UnexpectedValueException $exception) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.courses.notifications.import_failed_title'))
                                ->body($exception->getMessage())
                                ->send();

                            return;
                        } catch (Throwable $exception) {
                            report($exception);

                            Notification::make()
                                ->danger()
                                ->title(__('academic.curriculum_management.courses.notifications.import_failed_title'))
                                ->body(__('academic.curriculum_management.courses.import.invalid_workbook'))
                                ->send();

                            return;
                        } finally {
                            if ($relativePath !== '' && $disk->exists($relativePath)) {
                                $disk->delete($relativePath);
                            }
                        }

                        $notification = Notification::make()
                            ->title(__('academic.curriculum_management.courses.notifications.import_summary_title', [
                                'imported' => $result['imported'],
                                'skipped' => $result['skipped'],
                            ]));

                        if ($result['errors'] !== []) {
                            $previewErrors = array_slice($result['errors'], 0, 5);
                            $remainingCount = count($result['errors']) - count($previewErrors);

                            if ($remainingCount > 0) {
                                $previewErrors[] = __('academic.curriculum_management.courses.import.more_errors', [
                                    'count' => $remainingCount,
                                ]);
                            }

                            $notification
                                ->warning()
                                ->persistent()
                                ->body(implode("\n", $previewErrors));
                        } else {
                            $notification->success();
                        }

                        $notification->send();
                        $this->resetTable();
                    }),
            ])
                ->label(__('academic.curriculum_management.courses.actions.group_aksi'))
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('warning')
                ->button(),

            ActionGroup::make([
                Action::make('courseReport')
                    ->label(__('academic.curriculum_management.courses.actions.course_report'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->url(static fn (): string => CourseReportPage::getUrl(panel: 'academic'))
                    ->openUrlInNewTab(),
            ])
                ->label(__('academic.curriculum_management.courses.actions.group_cetak'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->button(),
        ];
    }
}
