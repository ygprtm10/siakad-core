<?php

namespace App\Filament\Student\Pages;

use App\Enums\GraduationStatus;
use App\Exceptions\AcademicException;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Models\User;
use App\Services\Academic\GraduationEligibilityService;
use App\Services\Academic\GraduationFinalizationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Judicium (Yudisium) page displaying automatic graduation clearance checklist and SK/PISN status.
 */
class StudentGraduationPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCheckBadge;

    protected static ?int $navigationSort = 8;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.graduation.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.graduation.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.student_portal.graduation.checklist_section'))
                ->columns(5)
                ->schema([
                    TextEntry::make('credits_check')
                        ->label(__('academic.graduations.checklist.credits'))
                        ->badge()
                        ->color(fn (): string => $this->getEligibility()['credits_met'] ? 'success' : 'danger')
                        ->state(fn (): string => sprintf(
                            '%d / %d SKS',
                            $this->getEligibility()['earned_credits'],
                            $this->getEligibility()['min_graduation_credits'],
                        )),
                    TextEntry::make('gpa_check')
                        ->label(__('academic.graduations.checklist.gpa'))
                        ->badge()
                        ->color(fn (): string => $this->getEligibility()['gpa_met'] ? 'success' : 'danger')
                        ->state(fn (): string => sprintf(
                            '%s / %s',
                            number_format((float) $this->getEligibility()['cumulative_gpa'], 2),
                            number_format((float) $this->getEligibility()['min_graduation_gpa'], 2),
                        )),
                    TextEntry::make('thesis_check')
                        ->label(__('academic.graduations.checklist.thesis'))
                        ->badge()
                        ->color(fn (): string => $this->getEligibility()['thesis_passed'] ? 'success' : 'danger')
                        ->state(fn (): string => $this->getEligibility()['thesis_passed']
                            ? __('academic.graduations.checklist.passed')
                            : __('academic.graduations.checklist.incomplete')),
                    TextEntry::make('finance_check')
                        ->label(__('academic.graduations.checklist.finance'))
                        ->badge()
                        ->color(fn (): string => $this->getEligibility()['finance_cleared'] ? 'success' : 'danger')
                        ->state(fn (): string => $this->getEligibility()['finance_cleared']
                            ? __('academic.graduations.checklist.cleared')
                            : __('academic.graduations.checklist.blocked')),
                    TextEntry::make('library_check')
                        ->label(__('academic.graduations.checklist.library'))
                        ->badge()
                        ->color(fn (): string => $this->getEligibility()['library_cleared'] ? 'success' : 'warning')
                        ->state(fn (): string => $this->getEligibility()['library_cleared']
                            ? __('academic.graduations.checklist.cleared')
                            : __('academic.graduations.checklist.pending')),
                ]),
            Section::make(__('academic.student_portal.graduation.status_section'))
                ->columns(3)
                ->schema([
                    TextEntry::make('judicium_status')
                        ->label(__('academic.graduations.fields.status'))
                        ->badge()
                        ->color(fn (): string|array|null => $this->getGraduation()?->status?->getColor() ?? 'gray')
                        ->state(fn (): string => $this->getGraduation()?->status?->getLabel() ?? __('academic.student_portal.graduation.not_applied')),
                    TextEntry::make('decree_number')
                        ->label(__('academic.graduations.fields.decree_number'))
                        ->state(fn (): string => $this->getGraduation()?->decree_number ?: '-'),
                    TextEntry::make('national_diploma_number')
                        ->label(__('academic.graduations.fields.national_diploma_number'))
                        ->state(fn (): string => $this->getGraduation()?->national_diploma_number ?: '-'),
                    TextEntry::make('graduation_date')
                        ->label(__('academic.graduations.fields.graduation_date'))
                        ->state(fn (): string => $this->getGraduation()?->graduation_date?->translatedFormat('d F Y') ?? '-'),
                    TextEntry::make('notes')
                        ->label(__('academic.graduations.fields.notes'))
                        ->state(fn (): string => $this->getGraduation()?->notes ?: '-')
                        ->columnSpan(2),
                ]),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('apply_judicium')
                ->label(__('academic.actions.apply_judicium'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->color('primary')
                ->requiresConfirmation()
                ->visible(function (): bool {
                    $graduation = $this->getGraduation();

                    return $graduation === null || $graduation->status === GraduationStatus::Rejected;
                })
                ->action(function (): void {
                    $student = $this->getCurrentStudent();
                    $period = AcademicPeriod::query()->active()->first()
                        ?? AcademicPeriod::query()->orderByDesc('code')->first();

                    if ($student === null || $period === null) {
                        return;
                    }

                    try {
                        app(GraduationFinalizationService::class)->applyForJudicium($student, $period);

                        Notification::make()
                            ->title(__('academic.notifications.graduation_applied'))
                            ->success()
                            ->send();
                    } catch (AcademicException $exception) {
                        Notification::make()
                            ->title($exception->getMessage())
                            ->danger()
                            ->send();
                    }
                }),
        ];
    }

    /**
     * Resolve the currently authenticated student record.
     */
    private function getCurrentStudent(): ?Student
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Student::query()
            ->withoutUnitScope()
            ->where('user_id', $user->getKey())
            ->first();
    }

    /**
     * Retrieve the student's Judicium / graduation record, if any.
     */
    private function getGraduation(): ?Graduation
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return null;
        }

        return Graduation::query()
            ->with('academicPeriod')
            ->where('student_id', $student->getKey())
            ->first();
    }

    /**
     * Evaluate the student's live Judicium eligibility checklist.
     *
     * @return array<string, mixed>
     */
    private function getEligibility(): array
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return [
                'eligible' => false,
                'earned_credits' => 0,
                'min_graduation_credits' => 144,
                'credits_met' => false,
                'cumulative_gpa' => 0.00,
                'min_graduation_gpa' => 2.00,
                'gpa_met' => false,
                'thesis_passed' => false,
                'finance_cleared' => false,
                'library_cleared' => false,
                'missing_requirements' => [],
            ];
        }

        return app(GraduationEligibilityService::class)->evaluate($student, $this->getGraduation());
    }
}
