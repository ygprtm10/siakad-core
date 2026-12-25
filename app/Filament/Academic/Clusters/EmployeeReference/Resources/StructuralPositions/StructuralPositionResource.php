<?php

namespace App\Filament\Academic\Clusters\EmployeeReference\Resources\StructuralPositions;

use App\Filament\Academic\Clusters\EmployeeReference\Resources\StructuralPositions\Pages\ManageStructuralPositions;
use App\Filament\Academic\Clusters\EmployeeReferenceCluster;
use App\Models\Reference\RefStructuralPosition;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Pegawai
 * for managing hierarchical structural positions (Jabatan Struktural / ms-jabstruktural).
 */
class StructuralPositionResource extends Resource
{
    protected static ?string $cluster = EmployeeReferenceCluster::class;

    protected static ?string $model = RefStructuralPosition::class;

    protected static ?string $slug = 'ms-jabstruktural';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.employee_references.structural_positions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.employee_references.structural_positions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.employee_references.structural_positions.plural_label');
    }

    /**
     * Eager-load parent chain to compute hierarchy indentation without N+1 queries.
     *
     * @return Builder<RefStructuralPosition>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['parent.parent.parent']);
    }

    /**
     * Build searchable parent options while excluding self and descendants on edit.
     *
     * @return array<int, string>
     */
    public static function getParentOptions(?RefStructuralPosition $record = null): array
    {
        $excludedIds = [];

        if ($record instanceof RefStructuralPosition && $record->exists) {
            $excludedIds = array_merge([(int) $record->getKey()], $record->getDescendantIds());
        }

        return RefStructuralPosition::query()
            ->when($excludedIds !== [], static fn (Builder $query): Builder => $query->whereNotIn('id', $excludedIds))
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->mapWithKeys(static fn (RefStructuralPosition $position): array => [
                (int) $position->getKey() => sprintf('%s — %s', $position->code, $position->name),
            ])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.employee_references.structural_positions.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: RefStructuralPosition::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.employee_references.structural_positions.fields.name'))
                ->required()
                ->maxLength(180)
                ->columnSpanFull(),
            Select::make('parent_id')
                ->label(__('academic.employee_references.structural_positions.fields.parent'))
                ->options(static fn (?RefStructuralPosition $record): array => static::getParentOptions($record))
                ->searchable()
                ->preload()
                ->native(false)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort(static fn (Builder $query, string $direction): Builder => $query
                ->orderBy('sort_order', $direction)
                ->orderBy('code', $direction))
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.employee_references.structural_positions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.employee_references.structural_positions.fields.name'))
                    ->formatStateUsing(static fn (RefStructuralPosition $record): string => $record->indented_name)
                    ->weight(static fn (RefStructuralPosition $record): FontWeight => $record->parent_id === null ? FontWeight::Medium : FontWeight::Normal)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('parent.name')
                    ->label(__('academic.employee_references.structural_positions.fields.parent'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                Action::make('addChild')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.employee_references.structural_positions.actions.add_child'))
                    ->label(__('academic.employee_references.structural_positions.actions.add_child'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->visible(static fn (): bool => Auth::user()?->can('create', RefStructuralPosition::class) ?? false)
                    ->modalHeading(static fn (RefStructuralPosition $record): string => __('academic.employee_references.structural_positions.actions.add_child_heading', [
                        'parent' => $record->name,
                    ]))
                    ->schema(static fn (RefStructuralPosition $record): array => [
                        TextInput::make('parent_preview')
                            ->label(__('academic.employee_references.structural_positions.fields.parent'))
                            ->default(sprintf('%s — %s', $record->code, $record->name))
                            ->disabled()
                            ->dehydrated(false)
                            ->columnSpanFull(),
                        TextInput::make('code')
                            ->label(__('academic.employee_references.structural_positions.fields.code'))
                            ->required()
                            ->maxLength(30)
                            ->unique(table: RefStructuralPosition::class, column: 'code')
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->label(__('academic.employee_references.structural_positions.fields.name'))
                            ->required()
                            ->maxLength(180)
                            ->columnSpanFull(),
                    ])
                    ->action(static function (RefStructuralPosition $record, array $data): void {
                        RefStructuralPosition::query()->create([
                            'parent_id' => $record->getKey(),
                            'code' => trim((string) $data['code']),
                            'name' => trim((string) $data['name']),
                            'sort_order' => RefStructuralPosition::nextSortOrder(),
                        ]);

                        Notification::make()
                            ->title(__('academic.employee_references.structural_positions.notifications.child_created'))
                            ->success()
                            ->send();
                    }),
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
                    DeleteBulkAction::make()
                        ->label(__('academic.employee_references.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageStructuralPositions::route('/'),
        ];
    }
}
