<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes;

use App\Filament\Spmb\Clusters\SelectionReference\Resources\RequirementTypes\Pages\ManageRequirementTypes;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefRequirementType;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * System-locked master reference resource for SPMB Requirement Types (Jenis Syarat).
 * Creation and deletion are disabled; admins may edit display labels and sub-groups.
 */
class RequirementTypeResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefRequirementType::class;

    protected static ?string $slug = 'requirement-types';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.requirement_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.requirement_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.requirement_types.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.requirement_types.fields.code'))
                ->disabled()
                ->dehydrated(false)
                ->helperText(__('spmb.selection_references.requirement_types.helpers.code_locked')),
            TextInput::make('name')
                ->label(__('spmb.selection_references.requirement_types.fields.name'))
                ->required()
                ->maxLength(100),
            TagsInput::make('requirement_groups')
                ->label(__('spmb.selection_references.requirement_types.fields.requirement_groups'))
                ->placeholder(__('spmb.selection_references.requirement_types.placeholders.requirement_groups'))
                ->helperText(__('spmb.selection_references.requirement_types.helpers.requirement_groups'))
                ->dehydrateStateUsing(static function (?array $state): ?array {
                    $cleaned = array_values(array_unique(array_filter(
                        array_map(static fn (mixed $item): string => trim((string) $item), $state ?? []),
                        static fn (string $item): bool => $item !== '',
                    )));

                    return $cleaned === [] ? null : $cleaned;
                })
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.requirement_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.requirement_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('requirement_groups')
                    ->label(__('spmb.selection_references.requirement_types.fields.requirement_groups'))
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->placeholder('-'),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRequirementTypes::route('/'),
        ];
    }
}
