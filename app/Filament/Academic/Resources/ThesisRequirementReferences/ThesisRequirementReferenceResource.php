<?php

namespace App\Filament\Academic\Resources\ThesisRequirementReferences;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisRequirementReferences\Pages\ListThesisRequirementReferences;
use App\Models\Academic\ThesisRequirementReference;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 modal-driven CRUD resource for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Referensi Syarat TA/Proposal (slug: ms-refsyaratskripsi).
 *
 * Uses native Filament 5 ToggleColumn on the Aktif? column (strictly no Set Aktif / Set Nonaktif buttons).
 */
class ThesisRequirementReferenceResource extends Resource
{
    protected static ?string $model = ThesisRequirementReference::class;

    protected static ?string $slug = 'ms-refsyaratskripsi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.data_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.requirement_references.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_theses.requirement_references.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_theses.requirement_references.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDeleteAny(): bool
    {
        return self::canManage();
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('name')
                    ->label(__('academic.final_theses.requirement_references.fields.name'))
                    ->maxLength(255)
                    ->unique(
                        table: ThesisRequirementReference::class,
                        column: 'name',
                        ignoreRecord: true,
                    )
                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                    ->required(),

                Toggle::make('is_active')
                    ->label(__('academic.final_theses.requirement_references.fields.is_active'))
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name', 'asc')
            ->searchPlaceholder(__('academic.final_theses.requirement_references.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.final_theses.requirement_references.columns.actions'))
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('academic.final_theses.requirement_references.columns.no'))
                    ->rowIndex()
                    ->alignCenter()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('name')
                    ->label(__('academic.final_theses.requirement_references.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                ToggleColumn::make('is_active')
                    ->label(__('academic.final_theses.requirement_references.columns.is_active'))
                    ->alignCenter()
                    ->disabled(static fn (ThesisRequirementReference $record): bool => ! self::canEdit($record)),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label(__('academic.final_theses.requirement_references.filters.is_active'))
                    ->placeholder(__('academic.final_theses.requirement_references.filters.all_statuses'))
                    ->options([
                        1 => __('academic.final_theses.requirement_references.statuses.active'),
                        0 => __('academic.final_theses.requirement_references.statuses.inactive'),
                    ])
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('academic.final_theses.requirement_references.actions.edit'))
                    ->label(__('academic.final_theses.requirement_references.actions.edit'))
                    ->visible(static fn (ThesisRequirementReference $record): bool => self::canEdit($record))
                    ->modalHeading(__('academic.final_theses.requirement_references.modals.edit_heading'))
                    ->modalWidth('md')
                    ->successNotificationTitle(__('academic.final_theses.requirement_references.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('academic.final_theses.requirement_references.actions.delete'))
                    ->label(__('academic.final_theses.requirement_references.actions.delete'))
                    ->visible(static fn (ThesisRequirementReference $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.final_theses.requirement_references.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.requirement_references.modals.delete_description'))
                    ->successNotificationTitle(__('academic.final_theses.requirement_references.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.final_theses.requirement_references.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalIcon(Heroicon::OutlinedTrash)
                        ->modalCancelActionLabel(__('academic.actions.cancel'))
                        ->visible(static fn (): bool => self::canDeleteAny()),
                ]),
            ])
            ->emptyStateHeading(__('academic.final_theses.requirement_references.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisRequirementReferences::route('/'),
        ];
    }
}
