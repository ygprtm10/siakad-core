<?php

namespace App\Filament\Student\Pages;

use App\Enums\RepeatCourseGradePolicy;
use App\Models\Academic\Student;
use App\Models\Academic\StudyPlanItem;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Student portal Academic Transcript page displaying deduplicated course grades, total earned SKS, and IPK.
 */
class StudentTranscriptPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 6;

    public static function getNavigationLabel(): string
    {
        return __('academic.student_portal.transcript.navigation_label');
    }

    public function getTitle(): string
    {
        return __('academic.student_portal.transcript.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.student_portal.transcript.summary_section'))
                ->columns(4)
                ->schema([
                    TextEntry::make('cumulative_gpa')
                        ->label(__('academic.student_activities.fields.cumulative_gpa'))
                        ->badge()
                        ->color('success')
                        ->state(fn (): string => number_format((float) $this->getTranscriptSummary()['cumulative_gpa'], 2)),
                    TextEntry::make('earned_credits')
                        ->label(__('academic.student_portal.transcript.earned_credits'))
                        ->state(fn (): string => (string) $this->getTranscriptSummary()['earned_credits'].' SKS'),
                    TextEntry::make('total_credits')
                        ->label(__('academic.student_portal.transcript.total_attempted_credits'))
                        ->state(fn (): string => (string) $this->getTranscriptSummary()['total_credits'].' SKS'),
                    TextEntry::make('repeat_policy')
                        ->label(__('academic.settings.fields.repeat_course_grade_policy'))
                        ->state(function (): string {
                            $policy = (string) $this->getTranscriptSummary()['policy'];

                            return RepeatCourseGradePolicy::tryFrom($policy)?->getLabel() ?? $policy;
                        }),
                ]),
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('print_transcript_pdf')
                ->label(__('academic.actions.print_transcript_pdf'))
                ->icon(Heroicon::OutlinedPrinter)
                ->color('primary')
                ->visible(fn (): bool => $this->getCurrentStudent() !== null)
                ->url(fn (): string => route('documents.transcript.pdf', [
                    'student' => $this->getCurrentStudent()?->getKey() ?? 0,
                ]))
                ->openUrlInNewTab(),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $summary = $this->getTranscriptSummary();
                $itemIds = $summary['transcript_items']->pluck('id')->all();

                if ($itemIds === []) {
                    return StudyPlanItem::query()->whereRaw('1 = 0');
                }

                return StudyPlanItem::query()
                    ->with(['course', 'studyPlan.academicPeriod'])
                    ->whereIn('id', $itemIds)
                    ->orderBy('course_id');
            })
            ->columns([
                TextColumn::make('studyPlan.academicPeriod.code')
                    ->label(__('academic.fields.academic_period')),
                TextColumn::make('course.code')
                    ->label(__('academic.courses.fields.code')),
                TextColumn::make('course.name')
                    ->label(__('academic.courses.fields.name')),
                TextColumn::make('credits')
                    ->label(__('academic.courses.fields.total_credits')),
                TextColumn::make('numeric_score')
                    ->label(__('academic.grades.fields.numeric_score'))
                    ->numeric(2),
                TextColumn::make('grade_letter')
                    ->label(__('academic.grades.fields.grade_letter'))
                    ->badge(),
                TextColumn::make('grade_point')
                    ->label(__('academic.grades.fields.grade_point'))
                    ->numeric(2),
                TextColumn::make('quality_points')
                    ->label(__('academic.grades.fields.quality_points'))
                    ->state(static fn (StudyPlanItem $record): string => number_format((int) $record->credits * (float) $record->grade_point, 2)),
                IconColumn::make('is_passing')
                    ->label(__('academic.grade_scales.fields.is_passing'))
                    ->boolean(),
            ]);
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
     * Compute cumulative transcript metrics using GradeCalculationService.
     *
     * @return array<string, mixed>
     */
    private function getTranscriptSummary(): array
    {
        $student = $this->getCurrentStudent();

        if ($student === null) {
            return [
                'cumulative_gpa' => 0.00,
                'total_credits' => 0,
                'earned_credits' => 0,
                'total_quality_points' => 0.00,
                'policy' => RepeatCourseGradePolicy::Best->value,
                'transcript_items' => collect(),
            ];
        }

        return app(GradeCalculationService::class)->calculateCumulativeGpa($student);
    }
}
