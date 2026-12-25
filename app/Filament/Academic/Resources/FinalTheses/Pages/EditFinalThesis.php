<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Edit page for SIM Akademik Perkuliahan > Data Tugas Akhir > Daftar Tugas Akhir
 * (/academic/list-ta/{record}/edit).
 *
 * Includes selectable Progres Tahap stepper (saved on Simpan), editable Data Tugas Akhir
 * fields, and 3-slot Dosen Pembimbing editor (Pembimbing 1..3) with reactive NIP display,
 * Lihat Daftar Bimbingan modal, and solid red icon-only Hapus button.
 */
class EditFinalThesis extends EditRecord
{
    protected static string $resource = FinalThesisResource::class;

    protected string $view = 'filament.academic.pages.final-theses.edit-final-thesis';

    /**
     * @var list<array<string, mixed>>
     */
    public array $stageSteps = [];

    public function getTitle(): string|Htmlable
    {
        /** @var FinalThesis $record */
        $record = $this->record;

        return FinalThesisService::thesisTypeLabel((string) $record->thesis_type);
    }

    public function getSubheading(): string|Htmlable|null
    {
        /** @var FinalThesis $record */
        $record = $this->record;

        return __('academic.final_theses.detail_subheading', [
            'type' => FinalThesisService::thesisTypeLabel((string) $record->thesis_type),
        ]);
    }

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $selectedStage = is_string($this->data['current_stage_name'] ?? null)
            ? $this->data['current_stage_name']
            : $thesis->current_stage_name;
        $this->stageSteps = app(FinalThesisService::class)->buildStageProgressStepper($thesis, $selectedStage);
    }

    /**
     * Update selected stage in Livewire form state without immediately persisting until Simpan is clicked.
     */
    public function selectStage(string $stageName): void
    {
        /** @var FinalThesis $thesis */
        $thesis = $this->record;
        $trimmed = trim($stageName);

        if ($trimmed === '') {
            return;
        }

        $this->data['current_stage_name'] = $trimmed;
        $this->stageSteps = app(FinalThesisService::class)->buildStageProgressStepper($thesis, $trimmed);
    }

    /**
     * Register ALL header actions unconditionally; visibility controlled strictly via ->visible().
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.final_theses.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('academic.final_theses.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),

            Action::make('cancelEdit')
                ->label(__('academic.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->url(fn (): string => FinalThesisResource::getUrl('view', ['record' => $this->record], panel: 'academic')),

            DeleteAction::make()
                ->label(__('academic.final_theses.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->visible(fn (): bool => $this->record instanceof FinalThesis && FinalThesisResource::canDelete($this->record))
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->modalHeading(__('academic.final_theses.modals.delete.heading'))
                ->modalDescription(__('academic.final_theses.modals.delete.description'))
                ->successNotificationTitle(__('academic.final_theses.notifications.deleted'))
                ->successRedirectUrl(static fn (): string => FinalThesisResource::getUrl('index', panel: 'academic')),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Populate the 3 supervisor slot selects from persisted final_thesis_members.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        /** @var FinalThesis $record */
        $record = $this->record;
        $record->loadMissing('advisors');

        $advisors = $record->advisors->values();

        for ($slot = 1; $slot <= 3; $slot++) {
            $member = $advisors->get($slot - 1);
            $data["supervisor_{$slot}_id"] = $member !== null ? (int) $member->employee_id : null;
        }

        if (blank($data['current_stage_name'] ?? null)) {
            $data['current_stage_name'] = app(FinalThesisService::class)->resolveInitialStageName();
        }

        return $data;
    }

    /**
     * Persist FinalThesis attributes, chosen stage, and 3 supervisor slots transactionally.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRecordUpdate(Model $record, array $data): Model
    {
        /** @var FinalThesis $record */
        $supervisorSlots = [
            $data['supervisor_1_id'] ?? null,
            $data['supervisor_2_id'] ?? null,
            $data['supervisor_3_id'] ?? null,
        ];

        unset($data['supervisor_1_id'], $data['supervisor_2_id'], $data['supervisor_3_id']);

        return DB::transaction(static function () use ($record, $data, $supervisorSlots): FinalThesis {
            $record->update($data);
            app(FinalThesisService::class)->syncSupervisors($record, $supervisorSlots);

            return $record->fresh([
                'student.studyProgram',
                'startAcademicPeriod',
                'endAcademicPeriod',
                'advisors.lecturer',
                'examiners.lecturer',
            ]) ?? $record;
        });
    }

    protected function getSavedNotificationTitle(): ?string
    {
        return __('academic.final_theses.notifications.updated');
    }

    protected function getRedirectUrl(): string
    {
        return FinalThesisResource::getUrl('view', ['record' => $this->record], panel: 'academic');
    }
}
