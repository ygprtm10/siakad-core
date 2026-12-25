<?php

namespace App\Filament\Spmb\Resources\SelectionScores;

use App\Enums\Gender;
use App\Enums\SelectionPassingStatus;
use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Filament\Spmb\Resources\SelectionScores\Pages\ManageSelectionScores;
use App\Models\Admission\AdmissionApplicantSelection;
use App\Models\Admission\Applicant;
use App\Models\Reference\RefSelectionType;
use App\Services\Admission\SelectionScoreService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;
use Filament\Support\Icons\Heroicon;

/**
 * SEVIMA-style Nilai Seleksi resource (list_nilaiseleksi) under Seleksi navigation group
 * displaying applicant selection stage scores with multi-channel AboveContent filters,
 * modal score editing, and bulk CSV/XLSX import.
 */
class SelectionScoreResource extends Resource
{
    use HasSpmbSelectionFilters;

    protected static ?string $model = AdmissionApplicantSelection::class;

    protected static ?string $slug = 'selection-scores';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.selection');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection.scores.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection.scores.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection.scores.plural_label');
    }

    /**
     * Eager load applicant, wave, track, and selection type to prevent N+1 queries.
     *
     * @return Builder<AdmissionApplicantSelection>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'applicant.wave.academicPeriod',
            'applicant.track.refAdmissionWave',
            'applicant.track.refAdmissionTrack',
            'applicant.track.refLearningSystem',
            'selectionType',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('admission_applicant_id')
                ->label(__('spmb.selection.scores.fields.applicant'))
                ->options(static fn (): array => Applicant::query()
                    ->orderBy('registration_number')
                    ->get(['id', 'registration_number', 'full_name'])
                    ->mapWithKeys(static fn (Applicant $applicant): array => [
                        $applicant->getKey() => sprintf('%s - %s', $applicant->registration_number, $applicant->full_name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->disabledOn('edit')
                ->columnSpanFull(),
            Select::make('ref_selection_type_id')
                ->label(__('spmb.selection.scores.fields.selection_type'))
                ->options(static fn (): array => RefSelectionType::query()
                    ->orderBy('code')
                    ->get()
                    ->mapWithKeys(static fn (RefSelectionType $type): array => [
                        $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                    ])
                    ->all())
                ->searchable()
                ->preload()
                ->required()
                ->disabledOn('edit')
                ->columnSpanFull(),
            TextInput::make('exam_number')
                ->label(__('spmb.selection.scores.fields.exam_number'))
                ->maxLength(40),
            TextInput::make('score')
                ->label(__('spmb.selection.scores.fields.score'))
                ->numeric()
                ->minValue(0)
                ->maxValue(1000)
                ->step(0.01),
            Select::make('passing_status')
                ->label(__('spmb.selection.scores.fields.passing_status'))
                ->options(SelectionPassingStatus::class)
                ->default(SelectionPassingStatus::Pending)
                ->required(),
            FileUpload::make('document_path')
                ->label(__('spmb.selection.scores.fields.document_path'))
                ->disk('public')
                ->directory('spmb/selection-documents')
                ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                ->maxSize(4096),
            Textarea::make('notes')
                ->label(__('spmb.selection.scores.fields.notes'))
                ->maxLength(255)
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('applicant.registration_number')
                    ->label(__('spmb.selection.scores.columns.registration_number'))
                    ->weight(FontWeight::SemiBold)
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('exam_number')
                    ->label(__('spmb.selection.scores.columns.exam_number'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('applicant.full_name')
                    ->label(__('spmb.selection.scores.columns.full_name'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (AdmissionApplicantSelection $record): ?string => $record->selectionType?->name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('applicant_gender')
                    ->label(__('spmb.selection.scores.columns.gender'))
                    ->state(static fn (AdmissionApplicantSelection $record): string => match ($record->applicant?->gender) {
                        Gender::Male => 'L',
                        Gender::Female => 'P',
                        default => '-',
                    })
                    ->alignCenter(),
                TextColumn::make('score')
                    ->label(__('spmb.selection.scores.columns.score'))
                    ->formatStateUsing(static fn (mixed $state): string => $state !== null ? number_format((float) $state, 2, ',', '.') : '-')
                    ->alignEnd()
                    ->weight(FontWeight::SemiBold)
                    ->sortable(),
                TextColumn::make('passing_status')
                    ->label(__('spmb.selection.scores.columns.passing_status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label(__('spmb.selection.scores.columns.notes'))
                    ->limit(40)
                    ->placeholder('-'),
                TextColumn::make('document_path')
                    ->label(__('spmb.selection.scores.columns.document'))
                    ->formatStateUsing(static fn (?string $state): string => filled($state)
                        ? __('spmb.selection.common.view_document')
                        : __('spmb.selection.common.no_document'))
                    ->badge()
                    ->color(static fn (?string $state): string => filled($state) ? 'info' : 'gray')
                    ->url(static fn (AdmissionApplicantSelection $record): ?string => filled($record->document_path)
                        ? Storage::disk('public')->url($record->document_path)
                        : null, shouldOpenInNewTab: true),
            ])
            ->filters([
                ...self::buildCoreChannelFilters('applicant'),
                self::buildProgramTypeFilter('applicant'),
                SelectFilter::make('ref_selection_type_id')
                    ->label(__('spmb.selection.filters.selection_type'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(static fn (): array => RefSelectionType::query()
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (RefSelectionType $type): array => [
                            $type->getKey() => sprintf('%s - %s', $type->code, $type->name),
                        ])
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('passing_status')
                    ->label(__('spmb.selection.filters.passing_status'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(SelectionPassingStatus::class),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.scores.actions.edit'))
                    ->label(__('spmb.selection.scores.actions.edit'))
                    ->after(static function (AdmissionApplicantSelection $record): void {
                        if ($record->applicant !== null) {
                            app(SelectionScoreService::class)->syncApplicantAggregateScore($record->applicant);
                        }
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSelectionScores::route('/'),
        ];
    }
}
