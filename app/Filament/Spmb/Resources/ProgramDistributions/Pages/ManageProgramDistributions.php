<?php

namespace App\Filament\Spmb\Resources\ProgramDistributions\Pages;

use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Resources\ProgramDistributions\ProgramDistributionResource;
use App\Models\Admission\AdmissionTrack;
use App\Services\Admission\ProgramDistributionCopyService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Modal-driven management page for Study Program Distributions (Sebaran Program Studi)
 * with Create ("Tambah") and Copy Data ("Salin Data") header actions.
 */
class ManageProgramDistributions extends ManageRecords
{
    protected static string $resource = ProgramDistributionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('copyData')
                ->label(__('spmb.program_distributions.actions.copy_data'))
                ->icon(Heroicon::OutlinedDocumentDuplicate)
                ->color('gray')
                ->modalHeading(__('spmb.program_distributions.actions.copy_modal_heading'))
                ->modalDescription(__('spmb.program_distributions.actions.copy_modal_description'))
                ->modalSubmitActionLabel(__('spmb.program_distributions.actions.copy_submit'))
                ->fillForm(fn (): array => [
                    'target_track_id' => filled($this->tableFilters['admission_track_id']['value'] ?? null)
                        ? (int) $this->tableFilters['admission_track_id']['value']
                        : null,
                    'overwrite_existing' => false,
                ])
                ->schema([
                    Select::make('source_track_id')
                        ->label(__('spmb.program_distributions.fields.source_track'))
                        ->options(static fn (): array => ProgramDistributionResource::getTrackSelectOptions())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('target_track_id')
                        ->label(__('spmb.program_distributions.fields.target_track'))
                        ->options(static fn (): array => ProgramDistributionResource::getTrackSelectOptions())
                        ->searchable()
                        ->preload()
                        ->different('source_track_id')
                        ->required(),
                    Toggle::make('overwrite_existing')
                        ->label(__('spmb.program_distributions.fields.overwrite_existing'))
                        ->default(false),
                ])
                ->action(static function (array $data): void {
                    $sourceTrack = AdmissionTrack::query()->findOrFail((int) $data['source_track_id']);
                    $targetTrack = AdmissionTrack::query()->findOrFail((int) $data['target_track_id']);

                    try {
                        $result = app(ProgramDistributionCopyService::class)->copyFromTrack(
                            sourceTrack: $sourceTrack,
                            targetTrack: $targetTrack,
                            overwriteExisting: (bool) ($data['overwrite_existing'] ?? false),
                        );

                        Notification::make()
                            ->title(__('spmb.program_distributions.notifications.copied', [
                                'created' => $result['created'],
                                'updated' => $result['updated'],
                                'skipped' => $result['skipped'],
                            ]))
                            ->success()
                            ->send();
                    } catch (AdmissionException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
            CreateAction::make()
                ->label(__('spmb.program_distributions.actions.create')),
        ];
    }
}
