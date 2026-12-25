<?php

namespace App\Filament\Spmb\Resources\SelectionRequirementVerifications;

use App\Enums\RequirementVerificationStatus;
use App\Filament\Spmb\Concerns\HasSpmbSelectionFilters;
use App\Filament\Spmb\Resources\SelectionRequirementVerifications\Pages\ManageSelectionRequirementVerifications;
use App\Models\Admission\AdmissionApplicantRequirement;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Filament\Support\Icons\Heroicon;

/**
 * SEVIMA-style Syarat Seleksi verification resource (list_syaratseleksi) under Seleksi
 * for reviewing applicant requirement documents, assigning points, and generating ADM scores.
 */
class SelectionRequirementVerificationResource extends Resource
{
    use HasSpmbSelectionFilters;

    protected static ?string $model = AdmissionApplicantRequirement::class;

    protected static ?string $slug = 'selection-requirements';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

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
        return __('spmb.selection.requirements.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection.requirements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection.requirements.plural_label');
    }

    /**
     * Eager load applicant, requirement type, and master selection requirement.
     *
     * @return Builder<AdmissionApplicantRequirement>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'applicant.wave.academicPeriod',
            'applicant.track.refAdmissionWave',
            'applicant.track.refAdmissionTrack',
            'applicant.track.refLearningSystem',
            'requirementType',
            'selectionRequirement',
            'verifiedBy',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('verification_status')
                ->label(__('spmb.selection.requirements.fields.verification_status'))
                ->options(RequirementVerificationStatus::class)
                ->required(),
            TextInput::make('selected_option')
                ->label(__('spmb.selection.requirements.fields.selected_option'))
                ->maxLength(150),
            TextInput::make('requirement_points')
                ->label(__('spmb.selection.requirements.fields.requirement_points'))
                ->numeric()
                ->minValue(0)
                ->maxValue(1000)
                ->step(0.01)
                ->default(0.00)
                ->required(),
            TextInput::make('choice_points')
                ->label(__('spmb.selection.requirements.fields.choice_points'))
                ->numeric()
                ->minValue(0)
                ->maxValue(1000)
                ->step(0.01)
                ->default(0.00)
                ->required(),
            Textarea::make('notes')
                ->label(__('spmb.selection.requirements.fields.notes'))
                ->maxLength(255)
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('applicant.full_name')
                    ->label(__('spmb.selection.requirements.columns.applicant'))
                    ->weight(FontWeight::Bold)
                    ->description(static fn (AdmissionApplicantRequirement $record): string => (string) ($record->applicant?->registration_number ?? '-'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->whereHas(
                        'applicant',
                        static fn (Builder $sub): Builder => $sub
                            ->where('full_name', 'like', "%{$search}%")
                            ->orWhere('registration_number', 'like', "%{$search}%"),
                    ))
                    ->sortable(),
                TextColumn::make('selectionRequirement.name')
                    ->label(__('spmb.selection.requirements.columns.requirement'))
                    ->weight(FontWeight::SemiBold)
                    ->description(static fn (AdmissionApplicantRequirement $record): ?string => $record->requirementType?->name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('document_display')
                    ->label(__('spmb.selection.requirements.columns.document'))
                    ->state(static function (AdmissionApplicantRequirement $record): string {
                        if (filled($record->file_path)) {
                            return basename((string) $record->file_path);
                        }

                        if (filled($record->selected_option)) {
                            return (string) $record->selected_option;
                        }

                        return __('spmb.selection.common.no_document');
                    })
                    ->badge()
                    ->color(static fn (AdmissionApplicantRequirement $record): string => filled($record->file_path)
                        ? 'info'
                        : (filled($record->selected_option) ? 'primary' : 'gray'))
                    ->url(static fn (AdmissionApplicantRequirement $record): ?string => filled($record->file_path)
                        ? Storage::disk('public')->url($record->file_path)
                        : null, shouldOpenInNewTab: true),
                TextColumn::make('notes')
                    ->label(__('spmb.selection.requirements.columns.notes'))
                    ->limit(35)
                    ->placeholder('-'),
                TextColumn::make('verification_status')
                    ->label(__('spmb.selection.requirements.columns.status'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('requirement_points')
                    ->label(__('spmb.selection.requirements.columns.requirement_points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('choice_points')
                    ->label(__('spmb.selection.requirements.columns.choice_points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('total_score')
                    ->label(__('spmb.selection.requirements.columns.total_score'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) $state, 2, ',', '.'))
                    ->weight(FontWeight::Bold)
                    ->alignEnd(),
            ])
            ->filters([
                ...self::buildCoreChannelFilters('applicant'),
                SelectFilter::make('ref_requirement_type_id')
                    ->label(__('spmb.selection.filters.requirement_type'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(static fn (): array => RefRequirementType::query()
                        ->orderBy('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('ref_selection_requirement_id')
                    ->label(__('spmb.selection.filters.requirement'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(static fn (): array => RefSelectionRequirement::query()
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->preload(),
                SelectFilter::make('verification_status')
                    ->label(__('spmb.selection.filters.document_status'))
                    ->placeholder(__('spmb.selection.filters.all'))
                    ->options(RequirementVerificationStatus::class),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(4)
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('spmb.selection.requirements.actions.edit'))
                    ->label(__('spmb.selection.requirements.actions.edit'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['verified_by'] = Auth::id();
                        $data['verified_at'] = now();

                        return $data;
                    })
                    ->successNotification(
                        Notification::make()
                            ->success()
                            ->title(__('spmb.selection.requirements.notifications.updated')),
                    ),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSelectionRequirementVerifications::route('/'),
        ];
    }
}
