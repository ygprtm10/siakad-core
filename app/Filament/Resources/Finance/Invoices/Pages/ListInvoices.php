<?php

namespace App\Filament\Resources\Finance\Invoices\Pages;

use App\Filament\Resources\Finance\Invoices\InvoiceResource;
use App\Models\Finance\FeeType;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use App\Services\Finance\MassInvoiceGeneratorService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

/**
 * Lists student and applicant invoices with a Finance Admin bulk UKT/SPP generation action.
 */
class ListInvoices extends ListRecords
{
    protected static string $resource = InvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate_bulk_invoices')
                ->label(__('finance.actions.generate_bulk_invoices'))
                ->icon(Heroicon::OutlinedBolt)
                ->color('primary')
                ->form([
                    Select::make('academic_period_id')
                        ->label(__('finance.invoices.fields.academic_period'))
                        ->options(static fn (): array => AcademicPeriod::query()->orderByDesc('code')->pluck('name', 'id')->all())
                        ->default(static fn (): ?int => AcademicPeriod::query()->active()->value('id'))
                        ->searchable()
                        ->required(),
                    Select::make('fee_type_id')
                        ->label(__('finance.invoices.fields.fee_type'))
                        ->options(static fn (): array => FeeType::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id')->all())
                        ->default(static fn (): ?int => FeeType::query()->where('code', 'UKT')->value('id'))
                        ->searchable()
                        ->required(),
                    Select::make('study_program_id')
                        ->label(__('finance.fee_schedules.fields.study_program'))
                        ->options(static fn (): array => StudyProgram::query()->withoutUnitScope()->orderBy('name')->pluck('name', 'id')->all())
                        ->searchable()
                        ->nullable(),
                    TextInput::make('cohort_year')
                        ->label(__('finance.fee_schedules.fields.cohort_year'))
                        ->numeric()
                        ->minValue(2000)
                        ->maxValue(2100)
                        ->nullable(),
                    DatePicker::make('due_date')
                        ->label(__('finance.invoices.fields.due_date'))
                        ->default(now()->addDays(30))
                        ->required(),
                ])
                ->action(static function (array $data): void {
                    $period = AcademicPeriod::query()->findOrFail($data['academic_period_id']);
                    $feeType = FeeType::query()->findOrFail($data['fee_type_id']);

                    $summary = app(MassInvoiceGeneratorService::class)->generateForPeriod(
                        period: $period,
                        feeType: $feeType,
                        dueDate: (string) $data['due_date'],
                        studyProgramId: filled($data['study_program_id'] ?? null) ? (int) $data['study_program_id'] : null,
                        cohortYear: filled($data['cohort_year'] ?? null) ? (int) $data['cohort_year'] : null,
                    );

                    Notification::make()
                        ->title(__('finance.notifications.bulk_generation_complete'))
                        ->body(__('finance.notifications.bulk_generation_summary', [
                            'created' => $summary['created'],
                            'waived' => $summary['waived'],
                            'skipped_existing' => $summary['skipped_existing'],
                            'skipped_no_tariff' => $summary['skipped_no_tariff'],
                        ]))
                        ->success()
                        ->send();
                }),
        ];
    }
}
