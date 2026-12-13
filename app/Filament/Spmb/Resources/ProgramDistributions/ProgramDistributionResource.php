<?php

namespace App\Filament\Spmb\Resources\ProgramDistributions;

use App\Filament\Spmb\Resources\ProgramDistributions\Pages\ManageProgramDistributions;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackStudyProgram;
use App\Models\Admission\AdmissionWave;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\StudyProgram;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * SEVIMA-style Study Program Distribution resource (Sebaran Program Studi) under SPMB Settings
 * for configuring quotas, passing grades, NIM prefixes, and sequence digits per period/track.
 */
class ProgramDistributionResource extends Resource
{
    protected static ?string $model = AdmissionTrackStudyProgram::class;

    protected static ?string $slug = 'program-distributions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingLibrary;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.program_distributions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.program_distributions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.program_distributions.plural_label');
    }

    /**
     * Eager load parent track, wave, academic period, and study program to avoid N+1 queries.
     *
     * @return Builder<AdmissionTrackStudyProgram>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'track.wave.academicPeriod',
            'studyProgram',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('admission_track_id')
                ->label(__('spmb.program_distributions.fields.track'))
                ->options(static fn (): array => self::getTrackSelectOptions())
                ->searchable()
                ->preload()
                ->required()
                ->live()
                ->columnSpanFull(),
            Select::make('ref_study_program_id')
                ->label(__('spmb.program_distributions.fields.study_program'))
                ->options(static fn (): array => StudyProgram::query()
                    ->withoutUnitScope()
                    ->where('is_active', true)
                    ->orderBy('degree_level')
                    ->orderBy('name')
                    ->get()
                    ->mapWithKeys(static fn (StudyProgram $program): array => [
                        $program->getKey() => sprintf('%s - %s', $program->degree_level, $program->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackStudyProgram::class,
                    column: 'ref_study_program_id',
                    ignoreRecord: true,
                    modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where(
                        'admission_track_id',
                        (int) $get('admission_track_id'),
                    ),
                )
                ->columnSpanFull(),
            Select::make('choice_type')
                ->label(__('spmb.program_distributions.fields.choice_type'))
                ->options([
                    'Semua' => __('spmb.registration_periods.choice_types.Semua'),
                    'IPA' => __('spmb.registration_periods.choice_types.IPA'),
                    'IPS' => __('spmb.registration_periods.choice_types.IPS'),
                ])
                ->default('Semua')
                ->required(),
            TextInput::make('quota')
                ->label(__('spmb.program_distributions.fields.quota'))
                ->numeric()
                ->default(50)
                ->minValue(0)
                ->required(),
            TextInput::make('passing_grade')
                ->label(__('spmb.program_distributions.fields.passing_grade'))
                ->numeric()
                ->default(60.00)
                ->minValue(0)
                ->maxValue(100)
                ->step(0.01)
                ->required(),
            TextInput::make('nim_prefix')
                ->label(__('spmb.program_distributions.fields.nim_prefix'))
                ->maxLength(20),
            TextInput::make('nim_sequence_digits')
                ->label(__('spmb.program_distributions.fields.nim_sequence_digits'))
                ->numeric()
                ->default(3)
                ->minValue(1)
                ->maxValue(10)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('formatted_program_name')
                    ->label(__('spmb.program_distributions.columns.study_program'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static fn (AdmissionTrackStudyProgram $record): ?string => $record->track?->name)
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                        'studyProgram',
                        static fn (Builder $programQuery) => $programQuery->withoutUnitScope()
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('code', 'like', "%{$search}%"),
                    )),
                TextColumn::make('choice_type')
                    ->label(__('spmb.program_distributions.columns.choice_type'))
                    ->badge()
                    ->color(static fn (string $state): string => match ($state) {
                        'IPA' => 'info',
                        'IPS' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('quota')
                    ->label(__('spmb.program_distributions.columns.quota'))
                    ->numeric()
                    ->sortable(),
                TextColumn::make('passing_grade')
                    ->label(__('spmb.program_distributions.columns.passing_grade'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->sortable(),
                TextColumn::make('nim_prefix')
                    ->label(__('spmb.program_distributions.columns.nim_prefix'))
                    ->placeholder('-'),
                TextColumn::make('nim_sequence_digits')
                    ->label(__('spmb.program_distributions.columns.nim_sequence_digits'))
                    ->numeric()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('academic_period_id')
                    ->label(__('spmb.program_distributions.filters.period'))
                    ->options(static fn (): array => AcademicPeriod::query()
                        ->orderByDesc('code')
                        ->get()
                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                            $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                        ])
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static fn (Builder $q) => $q->whereHas(
                            'track.wave',
                            static fn (Builder $waveQuery) => $waveQuery->where('academic_period_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('admission_wave_id')
                    ->label(__('spmb.program_distributions.filters.wave'))
                    ->options(static fn (): array => AdmissionWave::query()
                        ->orderByDesc('id')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static fn (Builder $q) => $q->whereHas(
                            'track',
                            static fn (Builder $trackQuery) => $trackQuery->where('admission_wave_id', (int) $data['value']),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
                SelectFilter::make('admission_track_id')
                    ->label(__('spmb.program_distributions.filters.track'))
                    ->options(static fn (): array => self::getTrackSelectOptions())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('learning_system')
                    ->label(__('spmb.program_distributions.filters.learning_system'))
                    ->options(static fn (): array => AdmissionTrack::query()
                        ->whereNotNull('learning_system')
                        ->where('learning_system', '!=', '')
                        ->distinct()
                        ->orderBy('learning_system')
                        ->pluck('learning_system', 'learning_system')
                        ->all())
                    ->query(static fn (Builder $query, array $data): Builder => $query->when(
                        filled($data['value'] ?? null),
                        static fn (Builder $q) => $q->whereHas(
                            'track',
                            static fn (Builder $trackQuery) => $trackQuery->where('learning_system', (string) $data['value']),
                        ),
                    )),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    /**
     * Build formatted select options for registration period tracks including wave/period context.
     *
     * @return array<int, string>
     */
    public static function getTrackSelectOptions(): array
    {
        return AdmissionTrack::query()
            ->with('wave.academicPeriod')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static function (AdmissionTrack $track): array {
                $context = $track->wave !== null
                    ? sprintf('%s (%s)', $track->name, $track->wave->name)
                    : $track->name;

                return [$track->getKey() => $context];
            })
            ->all();
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageProgramDistributions::route('/'),
        ];
    }
}
