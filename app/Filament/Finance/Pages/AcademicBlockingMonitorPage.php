<?php

namespace App\Filament\Finance\Pages;

use App\Enums\FeeBlockingStage;
use App\Enums\StudentStatus;
use App\Models\Academic\Student;
use App\Models\Reference\AcademicPeriod;
use App\Services\Finance\AcademicBlockingService;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Dedicated Academic Blocking Monitor page inside SIM Keuangan (/finance)
 * reusing AcademicBlockingService to inspect student clearance for KRS, Exam Cards, and Graduation.
 */
class AcademicBlockingMonitorPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldExclamation;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.finance');
    }

    public static function getNavigationLabel(): string
    {
        return __('finance.blocking_monitor.navigation_label');
    }

    public function getTitle(): string
    {
        return __('finance.blocking_monitor.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(static fn (): Builder => Student::query()
                ->withoutUnitScope()
                ->with('studyProgram')
                ->where('status', StudentStatus::Active->value)
                ->orderBy('nim'))
            ->columns([
                TextColumn::make('nim')
                    ->label(__('finance.invoices.fields.nim'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('full_name')
                    ->label(__('admission.applicants.fields.full_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('studyProgram.name')
                    ->label(__('finance.fee_schedules.fields.study_program'))
                    ->sortable(),
                TextColumn::make('krs_clearance')
                    ->label(__('finance.student_portal.widget.krs_eligibility'))
                    ->badge()
                    ->color(fn (Student $record): string => $this->checkStage($record, 'krs')['eligible'] ? 'success' : 'danger')
                    ->state(fn (Student $record): string => $this->checkStage($record, 'krs')['eligible']
                        ? __('finance.blocking.eligible')
                        : __('finance.blocking.blocked')),
                TextColumn::make('exam_clearance')
                    ->label(__('finance.student_portal.widget.exam_card_eligibility'))
                    ->badge()
                    ->color(fn (Student $record): string => $this->checkStage($record, 'exam_card')['eligible'] ? 'success' : 'danger')
                    ->state(fn (Student $record): string => $this->checkStage($record, 'exam_card')['eligible']
                        ? __('finance.blocking.eligible')
                        : __('finance.blocking.blocked')),
                TextColumn::make('graduation_clearance')
                    ->label(__('finance.blocking_monitor.graduation_eligibility'))
                    ->badge()
                    ->color(fn (Student $record): string => $this->checkStage($record, FeeBlockingStage::Graduation)['eligible'] ? 'success' : 'danger')
                    ->state(fn (Student $record): string => $this->checkStage($record, FeeBlockingStage::Graduation)['eligible']
                        ? __('finance.blocking.eligible')
                        : __('finance.blocking.blocked')),
                TextColumn::make('outstanding_balance')
                    ->label(__('finance.student_portal.widget.outstanding_balance'))
                    ->state(function (Student $record): string {
                        $summary = app(AcademicBlockingService::class)
                            ->getStudentClearanceSummary($record, $this->resolveActivePeriod());

                        return 'Rp '.number_format((float) $summary['total_outstanding'], 0, ',', '.');
                    }),
            ])
            ->filters([
                SelectFilter::make('study_program_id')
                    ->label(__('finance.fee_schedules.fields.study_program'))
                    ->relationship('studyProgram', 'name')
                    ->preload(),
                TernaryFilter::make('has_unpaid_invoices')
                    ->label(__('finance.blocking_monitor.filter_blocked_only'))
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereHas('invoices', fn (Builder $invoiceQuery): Builder => $invoiceQuery
                            ->blockingUnsettled()
                            ->when(
                                $this->resolveActivePeriod() !== null,
                                fn (Builder $q): Builder => $q->forPeriod($this->resolveActivePeriod()->getKey()),
                            )),
                        false: fn (Builder $query): Builder => $query->whereDoesntHave('invoices', fn (Builder $invoiceQuery): Builder => $invoiceQuery
                            ->blockingUnsettled()
                            ->when(
                                $this->resolveActivePeriod() !== null,
                                fn (Builder $q): Builder => $q->forPeriod($this->resolveActivePeriod()->getKey()),
                            )),
                    ),
            ]);
    }

    /**
     * Evaluate clearance for a student and stage via AcademicBlockingService.
     *
     * @return array<string, mixed>
     */
    private function checkStage(Student $student, FeeBlockingStage|string $stage): array
    {
        return app(AcademicBlockingService::class)->check($student, $stage, $this->resolveActivePeriod());
    }

    /**
     * Resolve the currently active academic period.
     */
    private function resolveActivePeriod(): ?AcademicPeriod
    {
        return AcademicPeriod::query()->active()->first();
    }
}

