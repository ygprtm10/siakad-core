<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use App\Services\Academic\StudentAcademicProgressService;
use App\Services\Academic\StudentTranscriptAndKhsService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Dedicated left sub-navigation page ("Transkrip", subheading "Transkrip Mahasiswa")
 * on StudentResource displaying the shared Student Summary Strip, official transcript
 * courses table with Total & IPK footer, Hitung Ulang Transkrip confirmation modal,
 * and Cetak Transkrip Sementara printable report link.
 */
class ViewStudentTranscript extends Page
{
    use InteractsWithRecord;

    protected static string $resource = StudentResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.students.view-student-transcript';

    /**
     * Logic-free Student Summary Strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free transcript table and summary payload.
     *
     * @var array<string, mixed>
     */
    public array $transcriptViewData = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.students.sub_navigation.transcript');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.student_transcript.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.student_transcript.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.student_transcript.breadcrumb');
    }

    /**
     * Authorize access using the parent StudentResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof Student) {
            return false;
        }

        return StudentResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->loadTranscriptData();
    }

    /**
     * Register all header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.student_transcript.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('info')
                ->url(static fn (): string => StudentResource::getUrl('index', panel: 'academic')),
            Action::make('recalculateTranscript')
                ->label(__('academic.student_transcript.actions.recalculate'))
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('warning')
                ->requiresConfirmation()
                ->modalHeading(__('academic.student_transcript.modals.recalculate_heading'))
                ->modalDescription(__('academic.student_transcript.modals.recalculate_description'))
                ->modalCancelActionLabel(__('academic.student_transcript.modals.cancel'))
                ->modalSubmitActionLabel(__('academic.student_transcript.modals.confirm'))
                ->action(function (): void {
                    if (! $this->record instanceof Student) {
                        return;
                    }

                    $result = app(StudentTranscriptAndKhsService::class)
                        ->recalculateStudentTranscript($this->record);

                    $this->record->refresh();
                    $this->loadTranscriptData();

                    Notification::make()
                        ->success()
                        ->title(__('academic.student_transcript.notifications.recalculated_title'))
                        ->body(__('academic.student_transcript.notifications.recalculated_body', [
                            'courses' => $result['transcript_courses'],
                            'sks' => $result['passed_sks'],
                            'ipk' => number_format((float) $result['ipk'], 2, ',', '.'),
                        ]))
                        ->send();
                }),
            Action::make('printTempTranscript')
                ->label(__('academic.student_transcript.actions.print_temp'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('info')
                ->url(fn (): string => route('academic.student-transcript.temp-print', [
                    'student' => $this->record,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    /**
     * Refresh the logic-free summary strip and transcript table payload.
     */
    public function loadTranscriptData(): void
    {
        if (! $this->record instanceof Student) {
            return;
        }

        $this->summaryViewData = app(StudentAcademicProgressService::class)
            ->buildStudentSummaryHeader($this->record);
        $this->transcriptViewData = app(StudentTranscriptAndKhsService::class)
            ->buildTranscriptViewData($this->record);
    }
}
