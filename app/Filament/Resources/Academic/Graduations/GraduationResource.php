<?php

namespace App\Filament\Resources\Academic\Graduations;

use App\Enums\GraduationExitType;
use App\Enums\GraduationStatus;
use App\Exceptions\AcademicException;
use App\Filament\Resources\Academic\Graduations\Pages\CreateGraduation;
use App\Filament\Resources\Academic\Graduations\Pages\EditGraduation;
use App\Filament\Resources\Academic\Graduations\Pages\ListGraduations;
use App\Filament\Resources\Academic\Graduations\Pages\ViewGraduation;
use App\Models\Academic\Graduation;
use App\Models\Academic\Student;
use App\Models\User;
use App\Services\Academic\GraduationEligibilityService;
use App\Services\Academic\GraduationFinalizationService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Admin resource for Judicium (Yudisium) verification, clearance checklist enforcement,
 * decree/PISN recording, and graduation / drop-out / withdrawal finalization.
 */
class GraduationResource extends Resource
{
    protected static ?string $model = Graduation::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected static ?int $navigationSort = 14;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.graduations.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.graduations.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.graduations.plural_label');
    }

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['student.studyProgram', 'academicPeriod', 'approver']);
        $user = Auth::user();

        if ($user instanceof User && ! $user->hasFullUnitAccess()) {
            $scopedIds = $user->assignedStudyProgramIds();

            $query->whereHas('student', static function (Builder $studentQuery) use ($scopedIds): void {
                $studentQuery->withoutUnitScope()->whereIn('study_program_id', $scopedIds);
            });
        }

        return $query;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.graduations.sections.student_exit'))
                ->columns(2)
                ->schema([
                    Select::make('student_id')
                        ->label(__('admission.students.label'))
                        ->options(static fn (): array => Student::query()
                            ->orderBy('nim')
                            ->get()
                            ->mapWithKeys(static fn (Student $student): array => [
                                $student->getKey() => sprintf('%s — %s', $student->nim, $student->full_name),
                            ])
                            ->all())
                        ->searchable()
                        ->required(),
                    Select::make('academic_period_id')
                        ->label(__('academic.fields.academic_period'))
                        ->relationship('academicPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('exit_type')
                        ->label(__('academic.graduations.fields.exit_type'))
                        ->options(GraduationExitType::class)
                        ->default(GraduationExitType::Graduated)
                        ->required(),
                    Select::make('status')
                        ->label(__('academic.graduations.fields.status'))
                        ->options(GraduationStatus::class)
                        ->default(GraduationStatus::Pending)
                        ->disabled(),
                ]),
            Section::make(__('academic.graduations.sections.clearance'))
                ->columns(4)
                ->schema([
                    Toggle::make('library_cleared')
                        ->label(__('academic.graduations.fields.library_cleared')),
                    Toggle::make('finance_cleared')
                        ->label(__('academic.graduations.fields.finance_cleared'))
                        ->disabled(),
                    TextInput::make('total_credits')
                        ->label(__('academic.student_activities.fields.total_credits'))
                        ->numeric()
                        ->disabled(),
                    TextInput::make('final_gpa')
                        ->label(__('academic.student_activities.fields.cumulative_gpa'))
                        ->numeric()
                        ->disabled(),
                ]),
            Section::make(__('academic.graduations.sections.decree'))
                ->columns(2)
                ->schema([
                    TextInput::make('decree_number')
                        ->label(__('academic.graduations.fields.decree_number'))
                        ->maxLength(100),
                    DatePicker::make('decree_date')
                        ->label(__('academic.graduations.fields.decree_date')),
                    DatePicker::make('graduation_date')
                        ->label(__('academic.graduations.fields.graduation_date')),
                    TextInput::make('national_diploma_number')
                        ->label(__('academic.graduations.fields.national_diploma_number'))
                        ->maxLength(100),
                    Textarea::make('notes')
                        ->label(__('academic.graduations.fields.notes'))
                        ->rows(3)
                        ->columnSpanFull(),
                ]),
        ]);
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
                TextColumn::make('exit_type')
                    ->label(__('academic.graduations.fields.exit_type'))
                    ->badge(),
                TextColumn::make('status')
                    ->label(__('academic.graduations.fields.status'))
                    ->badge(),
                IconColumn::make('library_cleared')
                    ->label(__('academic.graduations.fields.library_cleared'))
                    ->boolean(),
                IconColumn::make('finance_cleared')
                    ->label(__('academic.graduations.fields.finance_cleared'))
                    ->boolean(),
                TextColumn::make('final_gpa')
                    ->label(__('academic.student_activities.fields.cumulative_gpa'))
                    ->numeric(2),
                TextColumn::make('total_credits')
                    ->label(__('academic.student_activities.fields.total_credits')),
                TextColumn::make('decree_number')
                    ->label(__('academic.graduations.fields.decree_number'))
                    ->placeholder('-'),
                TextColumn::make('national_diploma_number')
                    ->label(__('academic.graduations.fields.national_diploma_number'))
                    ->placeholder('-'),
                TextColumn::make('feeder_synced_at')
                    ->label(__('feeder.logs.fields.synced_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('academic.fields.academic_period'))
                    ->relationship('academicPeriod', 'name')
                    ->preload(),
                SelectFilter::make('exit_type')
                    ->label(__('academic.graduations.fields.exit_type'))
                    ->options(GraduationExitType::class),
                SelectFilter::make('status')
                    ->label(__('academic.graduations.fields.status'))
                    ->options(GraduationStatus::class),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                Action::make('update_clearance')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.verify_clearance'))
                    ->label(__('academic.actions.verify_clearance'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->color('info')
                    ->visible(static fn (Graduation $record): bool => $record->status !== GraduationStatus::Approved)
                    ->form(static fn (Graduation $record): array => [
                        Toggle::make('library_cleared')
                            ->label(__('academic.graduations.fields.library_cleared'))
                            ->default((bool) $record->library_cleared),
                        Textarea::make('notes')
                            ->label(__('academic.graduations.fields.notes'))
                            ->default($record->notes)
                            ->rows(2),
                    ])
                    ->action(static function (Graduation $record, array $data): void {
                        try {
                            app(GraduationFinalizationService::class)->updateClearance(
                                $record,
                                (bool) ($data['library_cleared'] ?? false),
                                filled($data['notes'] ?? null) ? (string) $data['notes'] : null,
                            );

                            Notification::make()
                                ->title(__('academic.notifications.graduation_clearance_updated'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('approve_finalize')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.approve_judicium'))
                    ->label(__('academic.actions.approve_judicium'))
                    ->icon(Heroicon::OutlinedCheckBadge)
                    ->color('success')
                    ->visible(static fn (Graduation $record): bool => $record->status !== GraduationStatus::Approved)
                    ->form(static function (Graduation $record): array {
                        $checklistHint = '';
                        if ($record->student !== null) {
                            $eval = app(GraduationEligibilityService::class)->evaluate($record->student, $record, $record->academicPeriod);
                            $checklistHint = $eval['eligible']
                                ? __('academic.graduations.checklist.all_met')
                                : implode(' ', $eval['missing_requirements']);
                        }

                        return [
                            Select::make('exit_type')
                                ->label(__('academic.graduations.fields.exit_type'))
                                ->options(GraduationExitType::class)
                                ->default($record->exit_type)
                                ->required()
                                ->helperText($checklistHint),
                            Toggle::make('library_cleared')
                                ->label(__('academic.graduations.fields.library_cleared'))
                                ->default((bool) $record->library_cleared),
                            TextInput::make('decree_number')
                                ->label(__('academic.graduations.fields.decree_number'))
                                ->default($record->decree_number)
                                ->required()
                                ->maxLength(100),
                            DatePicker::make('decree_date')
                                ->label(__('academic.graduations.fields.decree_date'))
                                ->default($record->decree_date?->toDateString() ?? now()->toDateString())
                                ->required(),
                            DatePicker::make('graduation_date')
                                ->label(__('academic.graduations.fields.graduation_date'))
                                ->default($record->graduation_date?->toDateString() ?? now()->toDateString())
                                ->required(),
                            TextInput::make('national_diploma_number')
                                ->label(__('academic.graduations.fields.national_diploma_number'))
                                ->default($record->national_diploma_number)
                                ->maxLength(100),
                            Textarea::make('notes')
                                ->label(__('academic.graduations.fields.notes'))
                                ->default($record->notes)
                                ->rows(2),
                        ];
                    })
                    ->action(static function (Graduation $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(GraduationFinalizationService::class)->approveAndFinalize($record, $actor, $data);

                            Notification::make()
                                ->title(__('academic.notifications.graduation_approved'))
                                ->success()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('reject_judicium')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.actions.reject_judicium'))
                    ->label(__('academic.actions.reject_judicium'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (Graduation $record): bool => $record->status === GraduationStatus::Pending)
                    ->form([
                        Textarea::make('notes')
                            ->label(__('academic.graduations.fields.notes'))
                            ->required()
                            ->rows(3),
                    ])
                    ->action(static function (Graduation $record, array $data): void {
                        try {
                            /** @var User $actor */
                            $actor = Auth::user();
                            app(GraduationFinalizationService::class)->rejectJudicium($record, $actor, (string) $data['notes']);

                            Notification::make()
                                ->title(__('academic.notifications.graduation_rejected'))
                                ->warning()
                                ->send();
                        } catch (AcademicException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListGraduations::route('/'),
            'create' => CreateGraduation::route('/create'),
            'view' => ViewGraduation::route('/{record}'),
            'edit' => EditGraduation::route('/{record}/edit'),
        ];
    }
}
