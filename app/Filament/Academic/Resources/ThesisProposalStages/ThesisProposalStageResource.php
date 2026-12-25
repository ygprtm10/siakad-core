<?php

namespace App\Filament\Academic\Resources\ThesisProposalStages;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposalStages\Pages\ManageThesisProposalStages;
use App\Models\Academic\ThesisProposalStage;
use App\Models\User;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 modal-driven CRUD resource for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Tahap Proposal (slug: ms-reftahapajuta).
 */
class ThesisProposalStageResource extends Resource
{
    protected static ?string $model = ThesisProposalStage::class;

    protected static ?string $slug = 'ms-reftahapajuta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.proposal_tugas_akhir';
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.thesis_proposals.stages.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.thesis_proposals.stages.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.thesis_proposals.stages.plural_label');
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
                TextInput::make('name')
                    ->label(__('academic.thesis_proposals.stages.fields.name'))
                    ->maxLength(150)
                    ->unique(
                        table: ThesisProposalStage::class,
                        column: 'name',
                        ignoreRecord: true,
                    )
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->recordActionsColumnLabel(__('academic.thesis_proposals.stages.columns.actions'))
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.thesis_proposals.stages.columns.name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.stages.actions.edit'))
                    ->label(__('academic.thesis_proposals.stages.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->modalHeading(__('academic.thesis_proposals.stages.modals.edit_heading'))
                    ->modalWidth('md')
                    ->successNotificationTitle(__('academic.thesis_proposals.stages.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.stages.actions.delete'))
                    ->label(__('academic.thesis_proposals.stages.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.stages.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.stages.modals.delete_description'))
                    ->successNotificationTitle(__('academic.thesis_proposals.stages.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.stages.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageThesisProposalStages::route('/'),
        ];
    }
}
