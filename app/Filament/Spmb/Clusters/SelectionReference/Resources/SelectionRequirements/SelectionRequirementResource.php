<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements;

use App\Enums\SelectionRequirementInputType;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\SelectionRequirements\Pages\ManageSelectionRequirements;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefRequirementType;
use App\Models\Reference\RefSelectionRequirement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Modal-driven master reference resource for SPMB Selection Requirements (Syarat Seleksi)
 * with top-bar filters, dynamic requirement sub-groups, template upload, and multi-stage mapping.
 */
class SelectionRequirementResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefSelectionRequirement::class;

    protected static ?string $slug = 'selection-requirements';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.selection_requirements.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.selection_requirements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.selection_requirements.plural_label');
    }

    /**
     * Eager load requirementType and stage mappings to avoid N+1 queries.
     *
     * @return Builder<RefSelectionRequirement>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['requirementType', 'typeMappings']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.selection_requirements.fields.code'))
                ->maxLength(30),
            TextInput::make('name')
                ->label(__('spmb.selection_references.selection_requirements.fields.name'))
                ->required()
                ->maxLength(180),
            Select::make('requirement_input_type')
                ->label(__('spmb.selection_references.selection_requirements.fields.requirement_input_type'))
                ->options(SelectionRequirementInputType::class)
                ->default(SelectionRequirementInputType::FileUpload->value)
                ->required()
                ->live(),
            Select::make('ref_requirement_type_id')
                ->label(__('spmb.selection_references.selection_requirements.fields.ref_requirement_type_id'))
                ->relationship('requirementType', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                ->searchable()
                ->preload()
                ->nullable()
                ->live()
                ->afterStateUpdated(static fn (Set $set): mixed => $set('requirement_group', null)),
            Select::make('requirement_group')
                ->label(__('spmb.selection_references.selection_requirements.fields.requirement_group'))
                ->options(static function (Get $get): array {
                    $typeId = $get('ref_requirement_type_id');

                    if (! filled($typeId)) {
                        return [];
                    }

                    $groups = RefRequirementType::query()
                        ->find((int) $typeId)
                        ?->requirement_groups ?? [];

                    $cleaned = array_values(array_filter(
                        array_map(static fn (mixed $item): string => trim((string) $item), $groups),
                        static fn (string $item): bool => $item !== '',
                    ));

                    return $cleaned === [] ? [] : array_combine($cleaned, $cleaned);
                })
                ->placeholder(__('spmb.selection_references.selection_requirements.placeholders.no_groups'))
                ->helperText(__('spmb.selection_references.selection_requirements.helpers.requirement_group'))
                ->searchable()
                ->nullable(),
            TextInput::make('points')
                ->label(__('spmb.selection_references.selection_requirements.fields.points'))
                ->numeric()
                ->default(0)
                ->step(0.01)
                ->minValue(0)
                ->maxValue(9999.99),
            TagsInput::make('choice_options')
                ->label(__('spmb.selection_references.selection_requirements.fields.choice_options'))
                ->placeholder(__('spmb.selection_references.selection_requirements.placeholders.choice_options'))
                ->helperText(__('spmb.selection_references.selection_requirements.helpers.choice_options'))
                ->visible(static function (Get $get): bool {
                    $type = $get('requirement_input_type');
                    $value = $type instanceof SelectionRequirementInputType ? $type->value : (string) $type;

                    return $value === SelectionRequirementInputType::OptionChoice->value;
                })
                ->dehydrateStateUsing(static function (?array $state): ?array {
                    $cleaned = array_values(array_unique(array_filter(
                        array_map(static fn (mixed $item): string => trim((string) $item), $state ?? []),
                        static fn (string $item): bool => $item !== '',
                    )));

                    return $cleaned === [] ? null : $cleaned;
                })
                ->columnSpanFull(),
            FileUpload::make('template_path')
                ->label(__('spmb.selection_references.selection_requirements.fields.template_path'))
                ->helperText(__('spmb.selection_references.selection_requirements.helpers.template_path'))
                ->disk('public')
                ->directory('spmb/requirement-templates')
                ->acceptedFileTypes([
                    'application/pdf',
                    'application/msword',
                    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    'image/jpeg',
                    'image/png',
                ])
                ->maxSize(5120)
                ->downloadable()
                ->openable()
                ->columnSpanFull(),
            Section::make(__('spmb.selection_references.selection_requirements.fields.stage_mappings'))
                ->description(__('spmb.selection_references.selection_requirements.helpers.stage_mappings'))
                ->columnSpanFull()
                ->schema(static function (): array {
                    $types = RefRequirementType::query()->orderBy('code')->get();
                    $rows = [];

                    foreach ($types as $type) {
                        $typeKey = (string) $type->getKey();

                        $rows[] = Grid::make(2)
                            ->schema([
                                Checkbox::make("stage_mappings.{$typeKey}.enabled")
                                    ->label($type->name)
                                    ->live(),
                                Toggle::make("stage_mappings.{$typeKey}.is_required")
                                    ->label(__('spmb.selection_references.selection_requirements.fields.stage_required'))
                                    ->default(true)
                                    ->visible(static fn (Get $get): bool => (bool) $get("stage_mappings.{$typeKey}.enabled")),
                            ]);
                    }

                    return $rows;
                }),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.selection_requirements.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.selection_requirements.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('requirement_input_type')
                    ->label(__('spmb.selection_references.selection_requirements.fields.requirement_input_type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('requirement_group')
                    ->label(__('spmb.selection_references.selection_requirements.fields.requirement_group'))
                    ->getStateUsing(static fn (RefSelectionRequirement $record): ?string => filled($record->requirement_group)
                        ? (string) $record->requirement_group
                        : $record->requirementType?->name)
                    ->description(static fn (RefSelectionRequirement $record): ?string => filled($record->requirement_group)
                        ? $record->requirementType?->name
                        : null)
                    ->placeholder('-')
                    ->searchable(),
                TextColumn::make('points')
                    ->label(__('spmb.selection_references.selection_requirements.fields.points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) ($state ?? 0), 2, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('choice_options')
                    ->label(__('spmb.selection_references.selection_requirements.fields.choice_options'))
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('ref_requirement_type_id')
                    ->label(__('spmb.selection_references.selection_requirements.filters.requirement_type'))
                    ->placeholder(__('spmb.selection_references.selection_requirements.filters.all'))
                    ->options(static fn (): array => RefRequirementType::query()
                        ->orderBy('code')
                        ->pluck('name', 'id')
                        ->all())
                    ->query(static function (Builder $query, array $data): Builder {
                        $value = $data['value'] ?? null;

                        if (! filled($value)) {
                            return $query;
                        }

                        $typeId = (int) $value;

                        return $query->where(static function (Builder $sub) use ($typeId): void {
                            $sub->where('ref_requirement_type_id', $typeId)
                                ->orWhereHas('typeMappings', static fn (Builder $mappingQuery): Builder => $mappingQuery->where('ref_requirement_type_id', $typeId));
                        });
                    })
                    ->searchable()
                    ->preload(),
                SelectFilter::make('requirement_input_type')
                    ->label(__('spmb.selection_references.selection_requirements.filters.input_type'))
                    ->placeholder(__('spmb.selection_references.selection_requirements.filters.all'))
                    ->options(SelectionRequirementInputType::class),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->mutateRecordDataUsing(static fn (RefSelectionRequirement $record, array $data): array => self::hydrateStageMappings($record, $data)),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateRecordDataUsing(static fn (RefSelectionRequirement $record, array $data): array => self::hydrateStageMappings($record, $data))
                    ->using(static fn (RefSelectionRequirement $record, array $data): RefSelectionRequirement => self::updateWithStageMappings($record, $data)),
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

    /**
     * Hydrate multi-stage checkbox mappings into modal form data for View/Edit actions.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function hydrateStageMappings(RefSelectionRequirement $record, array $data): array
    {
        $existing = $record->typeMappings()->get()->keyBy('ref_requirement_type_id');
        $stageMappings = [];

        foreach (RefRequirementType::query()->orderBy('code')->get() as $type) {
            $mapping = $existing->get($type->getKey());

            $stageMappings[(string) $type->getKey()] = [
                'enabled' => $mapping !== null,
                'is_required' => $mapping !== null ? (bool) $mapping->is_required : true,
            ];
        }

        $data['stage_mappings'] = $stageMappings;

        return $data;
    }

    /**
     * Persist a new selection requirement along with its multi-stage mappings atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public static function createWithStageMappings(array $data): RefSelectionRequirement
    {
        $stageMappings = is_array($data['stage_mappings'] ?? null) ? $data['stage_mappings'] : [];
        $attributes = self::normalizeAttributes($data);

        return DB::transaction(static function () use ($attributes, $stageMappings): RefSelectionRequirement {
            /** @var RefSelectionRequirement $record */
            $record = RefSelectionRequirement::query()->create($attributes);
            self::syncStageMappings($record, $stageMappings);

            return $record;
        });
    }

    /**
     * Update an existing selection requirement along with its multi-stage mappings atomically.
     *
     * @param  array<string, mixed>  $data
     */
    public static function updateWithStageMappings(RefSelectionRequirement $record, array $data): RefSelectionRequirement
    {
        $stageMappings = is_array($data['stage_mappings'] ?? null) ? $data['stage_mappings'] : [];
        $attributes = self::normalizeAttributes($data);

        return DB::transaction(static function () use ($record, $attributes, $stageMappings): RefSelectionRequirement {
            $record->update($attributes);
            self::syncStageMappings($record, $stageMappings);

            return $record;
        });
    }

    /**
     * Normalize non-pivot attributes prior to creating or updating a requirement record.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function normalizeAttributes(array $data): array
    {
        unset($data['stage_mappings']);

        $inputType = $data['requirement_input_type'] ?? SelectionRequirementInputType::FileUpload->value;
        $inputTypeValue = $inputType instanceof SelectionRequirementInputType ? $inputType->value : (string) $inputType;

        if ($inputTypeValue !== SelectionRequirementInputType::OptionChoice->value) {
            $data['choice_options'] = null;
        }

        $data['points'] = filled($data['points'] ?? null) ? round((float) $data['points'], 2) : 0.00;
        $data['code'] = filled(trim((string) ($data['code'] ?? ''))) ? trim((string) $data['code']) : null;
        $data['requirement_group'] = filled(trim((string) ($data['requirement_group'] ?? '')))
            ? trim((string) $data['requirement_group'])
            : null;

        return $data;
    }

    /**
     * Sync pivot rows in ref_requirement_type_mappings from the multi-stage checkbox matrix.
     *
     * @param  array<int|string, mixed>  $stageMappings
     */
    private static function syncStageMappings(RefSelectionRequirement $record, array $stageMappings): void
    {
        $validTypeIds = RefRequirementType::query()->pluck('id')->map(static fn (mixed $id): int => (int) $id)->all();
        $syncPayload = [];

        foreach ($stageMappings as $typeId => $config) {
            $intTypeId = (int) $typeId;

            if (! in_array($intTypeId, $validTypeIds, true) || ! is_array($config) || empty($config['enabled'])) {
                continue;
            }

            $syncPayload[$intTypeId] = [
                'is_required' => (bool) ($config['is_required'] ?? true),
            ];
        }

        $record->requirementTypes()->sync($syncPayload);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSelectionRequirements::route('/'),
        ];
    }
}
