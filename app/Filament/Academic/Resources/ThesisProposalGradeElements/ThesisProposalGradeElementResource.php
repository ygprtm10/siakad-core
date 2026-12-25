<?php

namespace App\Filament\Academic\Resources\ThesisProposalGradeElements;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposalGradeElements\Pages\ListThesisProposalGradeElements;
use App\Models\Academic\ThesisProposalGradeElement;
use App\Models\User;
use App\Services\Academic\ThesisProposalGradingAndRulesService;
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
 * Perkuliahan > Proposal Tugas Akhir > Unsur Nilai (slug: ms-refnilaiajuta).
 */
class ThesisProposalGradeElementResource extends Resource
{
    protected static ?string $model = ThesisProposalGradeElement::class;

    protected static ?string $slug = 'ms-refnilaiajuta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 4;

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
        return __('academic.thesis_proposals.grade_elements.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.thesis_proposals.grade_elements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.thesis_proposals.grade_elements.plural_label');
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
                    ->label(__('academic.thesis_proposals.grade_elements.fields.code'))
                    ->maxLength(30)
                    ->unique(
                        table: ThesisProposalGradeElement::class,
                        column: 'code',
                        ignoreRecord: true,
                    )
                    ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                    ->required(),

                TextInput::make('name')
                    ->label(__('academic.thesis_proposals.grade_elements.fields.name'))
                    ->maxLength(150)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->searchPlaceholder(__('academic.thesis_proposals.grade_elements.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.thesis_proposals.grade_elements.columns.actions'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.thesis_proposals.grade_elements.columns.code'))
                    ->sortable()
                    ->searchable()
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap; font-variant-numeric: tabular-nums;']),

                TextColumn::make('name')
                    ->label(__('academic.thesis_proposals.grade_elements.columns.name'))
                    ->sortable()
                    ->searchable()
                    ->wrap(),
            ])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.grade_elements.actions.edit'))
                    ->label(__('academic.thesis_proposals.grade_elements.actions.edit'))
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->color('warning')
                    ->modalHeading(__('academic.thesis_proposals.grade_elements.modals.edit_heading'))
                    ->modalWidth('md')
                    ->after(static function (ThesisProposalGradeElement $record): void {
                        app(ThesisProposalGradingAndRulesService::class)->syncElementRenameToComponents($record);
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.grade_elements.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('academic.thesis_proposals.grade_elements.actions.delete'))
                    ->label(__('academic.thesis_proposals.grade_elements.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.grade_elements.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.grade_elements.modals.delete_description'))
                    ->before(static function (DeleteAction $action, ThesisProposalGradeElement $record): void {
                        if (app(ThesisProposalGradingAndRulesService::class)->isGradeElementInUse($record)) {
                            Notification::make()
                                ->danger()
                                ->title(__('academic.thesis_proposals.grade_elements.notifications.delete_blocked_in_use'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('academic.thesis_proposals.grade_elements.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.grade_elements.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisProposalGradeElements::route('/'),
        ];
    }
}
