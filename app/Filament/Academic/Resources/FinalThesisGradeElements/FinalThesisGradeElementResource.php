<?php

namespace App\Filament\Academic\Resources\FinalThesisGradeElements;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\FinalThesisGradeElements\Pages\ListFinalThesisGradeElements;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\FinalThesisGradeElement;
use App\Models\User;
use App\Services\Academic\FinalThesisFinalGradeAndRulesService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 modal-driven CRUD resource for SIM Akademik
 * Perkuliahan > Data Tugas Akhir > Unsur Nilai (slug: ms-refnilaiskripsi).
 */
class FinalThesisGradeElementResource extends Resource
{
    protected static ?string $model = FinalThesisGradeElement::class;

    protected static ?string $slug = 'ms-refnilaiskripsi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 4;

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
        return __('academic.final_theses.grade_elements.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.final_theses.grade_elements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.final_theses.grade_elements.plural_label');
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
                TextInput::make('code')
                    ->label(__('academic.final_theses.grade_elements.fields.code'))
                    ->maxLength(30)
                    ->unique(
                        table: FinalThesisGradeElement::class,
                        column: 'code',
                        ignoreRecord: true,
                    )
                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                    ->required(),

                TextInput::make('name')
                    ->label(__('academic.final_theses.grade_elements.fields.name'))
                    ->maxLength(150)
                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder(__('academic.final_theses.grade_elements.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.final_theses.grade_elements.columns.actions'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.final_theses.grade_elements.columns.code'))
                    ->sortable()
                    ->searchable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('name')
                    ->label(__('academic.final_theses.grade_elements.columns.name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('academic.final_theses.grade_elements.actions.edit'))
                    ->label(__('academic.final_theses.grade_elements.actions.edit'))
                    ->visible(static fn (FinalThesisGradeElement $record): bool => self::canEdit($record))
                    ->modalHeading(__('academic.final_theses.grade_elements.modals.edit_heading'))
                    ->modalWidth('md')
                    ->after(static function (FinalThesisGradeElement $record): void {
                        app(FinalThesisFinalGradeAndRulesService::class)->syncGradeElementRename($record);
                    })
                    ->successNotificationTitle(__('academic.final_theses.grade_elements.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('academic.final_theses.grade_elements.actions.delete'))
                    ->label(__('academic.final_theses.grade_elements.actions.delete'))
                    ->visible(static fn (FinalThesisGradeElement $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalCancelActionLabel(__('academic.actions.cancel'))
                    ->modalHeading(__('academic.final_theses.grade_elements.modals.delete_heading'))
                    ->modalDescription(__('academic.final_theses.grade_elements.modals.delete_description'))
                    ->before(static function (DeleteAction $action, FinalThesisGradeElement $record): void {
                        if (app(FinalThesisFinalGradeAndRulesService::class)->isGradeElementInUse($record)) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.final_theses.grade_elements.notifications.delete_blocked_in_use'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('academic.final_theses.grade_elements.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.final_theses.grade_elements.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListFinalThesisGradeElements::route('/'),
        ];
    }
}
