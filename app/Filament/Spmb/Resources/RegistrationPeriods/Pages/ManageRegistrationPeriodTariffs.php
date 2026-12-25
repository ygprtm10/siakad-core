<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrackTariff;
use App\Models\Reference\RefProgramType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Sub-navigation page managing Registration Form Tariffs (Tarif Formulir)
 * for a Registration Period with the shared 2-column Period Summary header.
 */
class ManageRegistrationPeriodTariffs extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'tariffs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.form_tariffs');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.tariffs.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $this->buildPeriodSubTabContent($schema);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_program_type_id')
                ->label(__('spmb.registration_periods.tariffs.program_type'))
                ->options(function (?AdmissionTrackTariff $record): array {
                    $assignedIds = $this->getOwnerRecord()
                        ->tariffs()
                        ->whereNotNull('ref_program_type_id')
                        ->when(
                            $record !== null,
                            static fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()),
                        )
                        ->pluck('ref_program_type_id')
                        ->all();

                    return RefProgramType::query()
                        ->whereNotIn('id', $assignedIds)
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (RefProgramType $type): array => [
                            $type->getKey() => $type->code === $type->name
                                ? $type->name
                                : sprintf('%s — %s', $type->code, $type->name),
                        ])
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackTariff::class,
                    column: 'ref_program_type_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                        'admission_track_id',
                        $this->getOwnerRecord()->getKey(),
                    ),
                )
                ->columnSpanFull(),
            TextInput::make('amount')
                ->label(__('spmb.registration_periods.tariffs.amount'))
                ->numeric()
                ->prefix('Rp')
                ->default(0)
                ->minValue(0)
                ->step(0.01)
                ->required(),
            DatePicker::make('end_date')
                ->label(__('spmb.registration_periods.tariffs.end_date'))
                ->nullable(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('programType'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('program_type_label')
                    ->label(__('spmb.registration_periods.tariffs.program_type'))
                    ->state(static fn (AdmissionTrackTariff $record): string => $record->programType?->name ?? (string) $record->program_type)
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('program_type', 'like', "%{$search}%")
                            ->orWhereHas('programType', static fn (Builder $typeQuery): Builder => $typeQuery->where('name', 'like', "%{$search}%"));
                    }))
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('program_type', $direction)),
                TextColumn::make('amount')
                    ->label(__('spmb.registration_periods.tariffs.amount'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('end_date')
                    ->label(__('spmb.registration_periods.tariffs.end_date'))
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.tariffs.actions.create'))
                    ->icon(Heroicon::OutlinedPlus),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
