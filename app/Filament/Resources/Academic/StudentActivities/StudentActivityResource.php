<?php

namespace App\Filament\Resources\Academic\StudentActivities;

use App\Enums\StudentActivityStatus;
use App\Filament\Resources\Academic\StudentActivities\Pages\ListStudentActivities;
use App\Models\Academic\StudentActivity;
use App\Models\User;
use App\Services\Academic\GradeCalculationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Admin monitoring resource for Student Semester Activities (AKM: IPS, IPK, SKS), scoped by unit scope.
 */
class StudentActivityResource extends Resource
{
    protected static ?string $model = StudentActivity::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 11;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.student_activities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.student_activities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.student_activities.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.studyProgram', 'academicPeriod']);
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasFullUnitAccess()) {
            $scopedIds = $user->assignedStudyProgramIds();

            $query->whereHas('student', static function (Builder $studentQuery) use ($scopedIds): void {
                $studentQuery->withoutUnitScope()->whereIn('study_program_id', $scopedIds);
            });
        }

        return $query;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('academicPeriod.code')
                    ->label(__('academic.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('student.nim')
                    ->label(__('admission.applicants.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('student.full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable(),
                TextColumn::make('student.studyProgram.code')
                    ->label(__('academic.fields.study_program')),
                TextColumn::make('status')
                    ->label(__('academic.student_activities.fields.status'))
                    ->badge(),
                TextColumn::make('semester_credits')
                    ->label(__('academic.student_activities.fields.semester_credits')),
                TextColumn::make('semester_gpa')
                    ->label(__('academic.student_activities.fields.semester_gpa'))
                    ->numeric(2),
                TextColumn::make('total_credits')
                    ->label(__('academic.student_activities.fields.total_credits')),
                TextColumn::make('cumulative_gpa')
                    ->label(__('academic.student_activities.fields.cumulative_gpa'))
                    ->numeric(2),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('status')
                    ->label(__('academic.student_activities.fields.status'))
                    ->options(StudentActivityStatus::class),
            ])
            ->recordActions([
                Action::make('recalculate')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.recalculate_akm'))
                    ->label(__('academic.actions.recalculate_akm'))
                    ->icon(Heroicon::OutlinedArrowPath)
                    ->color('primary')
                    ->action(static function (StudentActivity $record): void {
                        if ($record->student !== null && $record->academicPeriod !== null) {
                            app(GradeCalculationService::class)->syncStudentActivity(
                                $record->student,
                                $record->academicPeriod,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.akm_recalculated'))
                                ->success()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivities::route('/'),
        ];
    }
}
