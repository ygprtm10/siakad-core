<?php

namespace App\Filament\Spmb\Pages;

use App\Enums\ApplicantStatus;
use App\Enums\Gender;
use App\Exceptions\AdmissionException;
use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Models\Admission\Applicant;
use App\Services\Admission\SpmbGraduationStudentService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;

/**
 * SEVIMA-style Generate Mahasiswa page (set_mahasiswa) under Kelulusan for executing
 * the 2-stage NIM generation / cancellation and Academic Student enrollment / rollback lifecycle.
 */
class GenerateStudentPage extends Page implements HasTable
{
    use HasSpmbSelectionFilters;
    use InteractsWithTable;

    protected static ?string $slug = 'set-mahasiswa';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.generate-student-page';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.graduation');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.graduation.generate_student.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.graduation.generate_student.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.graduation.generate_student.subheading');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generateNim')
                ->label(__('spmb.graduation.generate_student.actions.generate_nim'))
                ->icon(Heroicon::OutlinedIdentification)
                ->color('primary')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.graduation.generate_student.confirm.generate_nim_heading'))
                ->modalDescription(__('spmb.graduation.generate_student.confirm.generate_nim_description'))
                ->action(function (): void {
                    $targets = $this->resolveTargetApplicants();
                    $result = app(SpmbGraduationStudentService::class)->generateNimBulk($targets);
                    $this->deselectAllTableRecords();

                    Notification::make()
                        ->title(__('spmb.graduation.generate_student.notifications.nim_generated', [
                            'succeeded' => $result['succeeded'],
                            'failed' => count($result['failed']),
                        ]))
                        ->status($result['succeeded'] > 0 ? 'success' : 'warning')
                        ->send();
                }),
            Action::make('generateStudent')
                ->label(__('spmb.graduation.generate_student.actions.generate_student'))
                ->icon(Heroicon::OutlinedAcademicCap)
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading(__('spmb.graduation.generate_student.confirm.generate_student_heading'))
                ->modalDescription(__('spmb.graduation.generate_student.confirm.generate_student_description'))
                ->action(function (): void {
                    $targets = $this->resolveTargetApplicants();
                    $result = app(SpmbGraduationStudentService::class)->generateStudentBulk($targets);
                    $this->deselectAllTableRecords();

                    Notification::make()
                        ->title(__('spmb.graduation.generate_student.notifications.student_generated', [
                            'succeeded' => $result['succeeded'],
                            'failed' => count($result['failed']),
                        ]))
                        ->status($result['succeeded'] > 0 ? 'success' : 'warning')
                        ->send();
                }),
            Action::make('cancelNim')
                ->label(__('spmb.graduation.generate_student.actions.cancel_nim'))
                ->icon(Heroicon::OutlinedBackspace)
                ->color('warning')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading(__('spmb.graduation.generate_student.confirm.cancel_nim_heading'))
                ->modalDescription(__('spmb.graduation.generate_student.confirm.cancel_nim_description'))
                ->action(function (): void {
                    $targets = $this->resolveTargetApplicants();
                    $result = app(SpmbGraduationStudentService::class)->cancelNimBulk($targets, Auth::id());
                    $this->deselectAllTableRecords();

                    Notification::make()
                        ->title(__('spmb.graduation.generate_student.notifications.nim_cancelled', [
                            'succeeded' => $result['succeeded'],
                            'failed' => count($result['failed']),
                        ]))
                        ->warning()
                        ->send();
                }),
            Action::make('cancelStudent')
                ->label(__('spmb.graduation.generate_student.actions.cancel_student'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('danger')
                ->outlined()
                ->requiresConfirmation()
                ->modalHeading(__('spmb.graduation.generate_student.confirm.cancel_student_heading'))
                ->modalDescription(__('spmb.graduation.generate_student.confirm.cancel_student_description'))
                ->action(function (): void {
                    $targets = $this->resolveTargetApplicants();
                    $result = app(SpmbGraduationStudentService::class)->cancelStudentBulk($targets);
                    $this->deselectAllTableRecords();

                    Notification::make()
                        ->title(__('spmb.graduation.generate_student.notifications.student_cancelled', [
                            'succeeded' => $result['succeeded'],
                            'failed' => count($result['failed']),
                        ]))
                        ->warning()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Applicant::query()
                    ->with([
                        'wave.academicPeriod',
                        'track.refAdmissionWave',
                        'track.refAdmissionTrack',
                        'track.refLearningSystem',
                        'acceptedProgram',
                    ])
                    ->where(static function (Builder $query): void {
                        $query->whereNotNull('accepted_program_id')
                            ->orWhereIn('status', [
                                ApplicantStatus::Passed->value,
                                ApplicantStatus::Enrolled->value,
                            ])
                            ->orWhere('is_reregistered', true);
                    }),
            )
            ->defaultSort('registration_number')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.graduation.common.no'))
                    ->rowIndex()
                    ->alignCenter(),
                TextColumn::make('registration_number')
                    ->label(__('spmb.graduation.generate_student.columns.registration_number'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('spmb.graduation.generate_student.columns.full_name'))
                    ->weight(FontWeight::Bold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label(__('spmb.graduation.generate_student.columns.gender'))
                    ->formatStateUsing(static fn (?Gender $state): string => match ($state) {
                        Gender::Male => 'L',
                        Gender::Female => 'P',
                        default => '-',
                    })
                    ->alignCenter(),
                TextColumn::make('acceptedProgram.name')
                    ->label(__('spmb.graduation.generate_student.columns.accepted_program'))
                    ->formatStateUsing(static fn (mixed $state, Applicant $record): string => $record->acceptedProgram !== null
                        ? sprintf('%s - %s', $record->acceptedProgram->degree_level, $record->acceptedProgram->name)
                        : '-')
                    ->placeholder('-'),
                IconColumn::make('is_reregistered')
                    ->label(__('spmb.graduation.generate_student.columns.is_reregistered'))
                    ->boolean()
                    ->alignCenter(),
                TextColumn::make('nim')
                    ->label(__('spmb.graduation.generate_student.columns.nim'))
                    ->weight(FontWeight::Bold)
                    ->copyable()
                    ->searchable()
                    ->sortable()
                    ->placeholder('-'),
                IconColumn::make('is_student_generated')
                    ->label(__('spmb.graduation.generate_student.columns.is_student_generated'))
                    ->state(static fn (Applicant $record): bool => (bool) ($record->is_student_generated || $record->student_id !== null))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                ...self::buildCoreChannelFilters(),
                self::buildStudyProgramFilter(acceptedOnly: true, label: __('spmb.graduation.filters.study_program')),
                SelectFilter::make('generation_status')
                    ->label(__('spmb.graduation.filters.status'))
                    ->placeholder(__('spmb.graduation.filters.all'))
                    ->options([
                        'reregistered' => __('spmb.graduation.generate_student.status_options.reregistered'),
                        'has_nim' => __('spmb.graduation.generate_student.status_options.has_nim'),
                        'student_generated' => __('spmb.graduation.generate_student.status_options.student_generated'),
                    ])
                    ->query(static fn (Builder $query, array $data): Builder => match ($data['value'] ?? null) {
                        'reregistered' => $query->where('is_reregistered', true),
                        'has_nim' => $query->whereNotNull('nim'),
                        'student_generated' => $query->where(static function (Builder $sub): void {
                            $sub->where('is_student_generated', true)
                                ->orWhereNotNull('student_id');
                        }),
                        default => $query,
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                Action::make('generateNimRow')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.generate_student.actions.generate_nim_full'))
                    ->label(__('spmb.graduation.generate_student.actions.generate_nim_full'))
                    ->icon(Heroicon::OutlinedIdentification)
                    ->color('primary')
                    ->visible(static fn (Applicant $record): bool => $record->is_reregistered && blank($record->nim) && ! $record->is_student_generated)
                    ->action(static function (Applicant $record): void {
                        try {
                            $updated = app(SpmbGraduationStudentService::class)->generateNim($record);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.row_nim_generated', [
                                    'nim' => $updated->nim,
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
                Action::make('generateStudentRow')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.generate_student.actions.generate_student_full'))
                    ->label(__('spmb.graduation.generate_student.actions.generate_student_full'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->color('success')
                    ->visible(static fn (Applicant $record): bool => filled($record->nim) && ! $record->is_student_generated && $record->student_id === null)
                    ->requiresConfirmation()
                    ->action(static function (Applicant $record): void {
                        try {
                            $student = app(SpmbGraduationStudentService::class)->generateStudent($record);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.row_student_generated', [
                                    'nim' => $student->nim,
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
                Action::make('cancelNimRow')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.generate_student.actions.cancel_nim'))
                    ->label(__('spmb.graduation.generate_student.actions.cancel_nim'))
                    ->icon(Heroicon::OutlinedBackspace)
                    ->color('warning')
                    ->visible(static fn (Applicant $record): bool => filled($record->nim) && ! $record->is_student_generated && $record->student_id === null)
                    ->requiresConfirmation()
                    ->action(static function (Applicant $record): void {
                        try {
                            app(SpmbGraduationStudentService::class)->cancelNim($record, Auth::id());

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.row_nim_cancelled'))
                                ->warning()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
                Action::make('cancelStudentRow')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.graduation.generate_student.actions.cancel_student'))
                    ->label(__('spmb.graduation.generate_student.actions.cancel_student'))
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->color('danger')
                    ->visible(static fn (Applicant $record): bool => (bool) ($record->is_student_generated || $record->student_id !== null))
                    ->requiresConfirmation()
                    ->action(static function (Applicant $record): void {
                        try {
                            app(SpmbGraduationStudentService::class)->cancelStudent($record);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.row_student_cancelled'))
                                ->warning()
                                ->send();
                        } catch (AdmissionException $exception) {
                            Notification::make()
                                ->title($exception->getMessage())
                                ->danger()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('bulkGenerateNim')
                        ->label(__('spmb.graduation.generate_student.actions.generate_nim_full'))
                        ->icon(Heroicon::OutlinedIdentification)
                        ->color('primary')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(SpmbGraduationStudentService::class)->generateNimBulk($records);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.nim_generated', [
                                    'succeeded' => $result['succeeded'],
                                    'failed' => count($result['failed']),
                                ]))
                                ->status($result['succeeded'] > 0 ? 'success' : 'warning')
                                ->send();
                        }),
                    BulkAction::make('bulkGenerateStudent')
                        ->label(__('spmb.graduation.generate_student.actions.generate_student_full'))
                        ->icon(Heroicon::OutlinedAcademicCap)
                        ->color('success')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(SpmbGraduationStudentService::class)->generateStudentBulk($records);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.student_generated', [
                                    'succeeded' => $result['succeeded'],
                                    'failed' => count($result['failed']),
                                ]))
                                ->status($result['succeeded'] > 0 ? 'success' : 'warning')
                                ->send();
                        }),
                    BulkAction::make('bulkCancelNim')
                        ->label(__('spmb.graduation.generate_student.actions.cancel_nim'))
                        ->icon(Heroicon::OutlinedBackspace)
                        ->color('warning')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(SpmbGraduationStudentService::class)->cancelNimBulk($records, Auth::id());

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.nim_cancelled', [
                                    'succeeded' => $result['succeeded'],
                                    'failed' => count($result['failed']),
                                ]))
                                ->warning()
                                ->send();
                        }),
                    BulkAction::make('bulkCancelStudent')
                        ->label(__('spmb.graduation.generate_student.actions.cancel_student'))
                        ->icon(Heroicon::OutlinedArrowUturnLeft)
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(static function (Collection $records): void {
                            $result = app(SpmbGraduationStudentService::class)->cancelStudentBulk($records);

                            Notification::make()
                                ->title(__('spmb.graduation.generate_student.notifications.student_cancelled', [
                                    'succeeded' => $result['succeeded'],
                                    'failed' => count($result['failed']),
                                ]))
                                ->warning()
                                ->send();
                        }),
                ])->label(__('spmb.graduation.common.actions_dropdown')),
            ]);
    }

    /**
     * Resolve selected table rows, or fall back to all filtered rows when none are checked.
     *
     * @return Collection<int, Applicant>
     */
    private function resolveTargetApplicants(): Collection
    {
        /** @var Collection<int, Applicant> $selected */
        $selected = $this->getSelectedTableRecords();

        if ($selected->isNotEmpty()) {
            return $selected;
        }

        /** @var Collection<int, Applicant> $filtered */
        $filtered = $this->getFilteredTableQuery()->get();

        return $filtered;
    }
}
