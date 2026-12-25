<?php

namespace App\Filament\Academic\Resources\AcademicPeriods\Pages;

use App\Filament\Academic\Resources\AcademicPeriods\AcademicPeriodResource;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Services\Reference\AcademicPeriodService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Edit page for an academic period including per-study-program lecture date overrides.
 */
class EditAcademicPeriod extends EditRecord
{
    protected static string $resource = AcademicPeriodResource::class;

    /**
     * Per-study-program lecture date override state keyed by study_program_id.
     *
     * @var array<int|string, array{lecture_start_date: ?string, lecture_end_date: ?string}>
     */
    public array $studyProgramDates = [];

    public function getTitle(): string|Htmlable
    {
        return __('academic.academic_periods.titles.detail');
    }

    protected function afterFill(): void
    {
        /** @var AcademicPeriod $record */
        $record = $this->record;

        $this->studyProgramDates = app(AcademicPeriodService::class)->getInitialStudyProgramDatesState($record);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.academic_periods.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => AcademicPeriodResource::getUrl('index')),
            Action::make('save')
                ->label(__('academic.academic_periods.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
            Action::make('cancel')
                ->label(__('academic.academic_periods.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->url(fn (): string => AcademicPeriodResource::getUrl('view', ['record' => $this->record])),
            Action::make('delete')
                ->label(__('academic.academic_periods.actions.delete'))
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->requiresConfirmation()
                ->modalIcon(Heroicon::OutlinedTrash)
                ->modalCancelActionLabel(__('academic.actions.cancel'))
                ->visible(fn (): bool => AcademicPeriodResource::canDelete($this->record))
                ->action(function (): void {
                    /** @var AcademicPeriod $record */
                    $record = $this->record;

                    if (AcademicPeriodResource::handleSingleDelete($record)) {
                        $this->redirect(AcademicPeriodResource::getUrl('index'));
                    }
                }),
        ];
    }

    protected function getFormActions(): array
    {
        return [];
    }

    /**
     * Validate per-study-program lecture date overrides before persisting the academic period.
     *
     * @throws ValidationException
     */
    protected function beforeSave(): void
    {
        $programNames = StudyProgram::query()
            ->withoutUnitScope()
            ->pluck('name', 'id')
            ->all();

        $errors = [];

        foreach ($this->studyProgramDates as $programId => $dates) {
            $id = (int) $programId;
            $programName = (string) ($programNames[$id] ?? ('#'.$id));

            $rawStart = $dates['lecture_start_date'] ?? null;
            $rawEnd = $dates['lecture_end_date'] ?? null;

            $startDate = null;
            $endDate = null;

            if (filled($rawStart)) {
                try {
                    $startDate = Carbon::parse((string) $rawStart)->startOfDay();
                } catch (Throwable) {
                    $errors["studyProgramDates.{$id}.lecture_start_date"] = __(
                        'academic.academic_periods.validation.study_program_invalid_date',
                        ['program' => $programName],
                    );
                }
            }

            if (filled($rawEnd)) {
                try {
                    $endDate = Carbon::parse((string) $rawEnd)->startOfDay();
                } catch (Throwable) {
                    $errors["studyProgramDates.{$id}.lecture_end_date"] = __(
                        'academic.academic_periods.validation.study_program_invalid_date',
                        ['program' => $programName],
                    );
                }
            }

            if ($startDate !== null && $endDate !== null && $endDate->lt($startDate)) {
                $errors["studyProgramDates.{$id}.lecture_end_date"] = __(
                    'academic.academic_periods.validation.study_program_end_date_after_or_equal',
                    ['program' => $programName],
                );
            }
        }

        if ($errors !== []) {
            Notification::make()
                ->danger()
                ->title((string) reset($errors))
                ->send();

            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Persist per-study-program lecture date overrides atomically after saving the academic period.
     */
    protected function afterSave(): void
    {
        /** @var AcademicPeriod $record */
        $record = $this->record;

        app(AcademicPeriodService::class)->syncStudyProgramDates($record, $this->studyProgramDates);
    }

    protected function getRedirectUrl(): string
    {
        return AcademicPeriodResource::getUrl('view', ['record' => $this->record]);
    }
}
