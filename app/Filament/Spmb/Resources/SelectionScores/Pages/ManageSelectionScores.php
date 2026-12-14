<?php

namespace App\Filament\Spmb\Resources\SelectionScores\Pages;

use App\Filament\Spmb\Resources\SelectionScores\SelectionScoreResource;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\AdmissionTrack;
use App\Models\Reference\RefProgramType;
use App\Models\Reference\RefSelectionType;
use App\Services\Admission\SelectionScoreService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Management page for Nilai Seleksi (list_nilaiseleksi) providing modal score entry,
 * CSV/XLSX bulk import, and template download.
 */
class ManageSelectionScores extends ManageRecords
{
    protected static string $resource = SelectionScoreResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadTemplate')
                ->label(__('spmb.selection.scores.actions.download_template'))
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->color('gray')
                ->outlined()
                ->action(static fn (): StreamedResponse => app(SelectionScoreService::class)->streamImportTemplate()),
            Action::make('import')
                ->label(__('spmb.selection.scores.actions.import'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->color('primary')
                ->modalHeading(__('spmb.selection.scores.import.modal_heading'))
                ->modalDescription(__('spmb.selection.scores.import.modal_description'))
                ->modalSubmitActionLabel(__('spmb.selection.scores.import.submit_label'))
                ->schema([
                    FileUpload::make('file')
                        ->label(__('spmb.selection.scores.import.fields.file'))
                        ->disk('local')
                        ->directory('imports/selection-scores')
                        ->acceptedFileTypes([
                            'text/csv',
                            'text/plain',
                            'application/csv',
                            'application/vnd.ms-excel',
                            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                        ])
                        ->required(),
                    Select::make('admission_track_id')
                        ->label(__('spmb.selection.scores.import.fields.admission_track_id'))
                        ->placeholder(__('spmb.selection.filters.all'))
                        ->options(static fn (): array => AdmissionTrack::query()
                            ->orderBy('sort_order')
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all())
                        ->searchable()
                        ->preload(),
                    Select::make('ref_program_type_id')
                        ->label(__('spmb.selection.scores.import.fields.program_type_id'))
                        ->placeholder(__('spmb.selection.filters.all'))
                        ->options(static fn (): array => RefProgramType::query()
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(static fn (RefProgramType $type): array => [
                                $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                            ])
                            ->all())
                        ->searchable()
                        ->preload(),
                    Select::make('ref_selection_type_id')
                        ->label(__('spmb.selection.scores.import.fields.selection_type_id'))
                        ->options(static fn (): array => RefSelectionType::query()
                            ->orderBy('code')
                            ->get()
                            ->mapWithKeys(static fn (RefSelectionType $type): array => [
                                $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                ])
                ->extraModalFooterActions([
                    Action::make('downloadImportTemplate')
                        ->label(__('spmb.selection.scores.actions.download_template'))
                        ->icon(Heroicon::OutlinedArrowDownTray)
                        ->color('gray')
                        ->action(static fn (): StreamedResponse => app(SelectionScoreService::class)->streamImportTemplate()),
                ])
                ->action(function (array $data): void {
                    $filePath = is_array($data['file'])
                        ? (string) reset($data['file'])
                        : (string) ($data['file'] ?? '');

                    $result = app(SelectionScoreService::class)->importFromFile(
                        storedPath: $filePath,
                        selectionTypeId: (int) $data['ref_selection_type_id'],
                        admissionTrackId: filled($data['admission_track_id'] ?? null) ? (int) $data['admission_track_id'] : null,
                        programTypeId: filled($data['ref_program_type_id'] ?? null) ? (int) $data['ref_program_type_id'] : null,
                        disk: 'local',
                    );

                    if ($result['imported'] === 0 && $result['updated'] === 0 && $result['errors'] !== []) {
                        Notification::make()
                            ->title(__('spmb.selection.scores.import.notifications.failed'))
                            ->body(implode(' ', array_slice($result['errors'], 0, 3)))
                            ->danger()
                            ->send();

                        return;
                    }

                    $notification = Notification::make()
                        ->title(__('spmb.selection.scores.import.notifications.completed', [
                            'imported' => $result['imported'],
                            'updated' => $result['updated'],
                            'skipped' => $result['skipped'],
                        ]));

                    if ($result['errors'] !== []) {
                        $notification->body(implode(' ', array_slice($result['errors'], 0, 3)))->warning();
                    } else {
                        $notification->success();
                    }

                    $notification->send();
                }),
            CreateAction::make()
                ->label(__('spmb.selection.scores.actions.create'))
                ->after(static function (AdmissionApplicantSelection $record): void {
                    if ($record->applicant !== null) {
                        app(SelectionScoreService::class)->syncApplicantAggregateScore($record->applicant);
                    }
                }),
        ];
    }
}
