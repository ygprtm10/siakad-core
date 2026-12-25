<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\CreateThesisProposalStageRule;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\EditThesisProposalStageRule;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ListThesisProposalStageRules;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ManageThesisProposalStageRuleRequirements;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ManageThesisProposalStageRuleStages;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ViewThesisProposalStageRule;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\User;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\TextEntry;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Unique;

/**
 * Native Filament 5 resource for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Aturan Tahap dan Syarat Ujian Proposal
 * (slug: ms-syaratajuta, heading: Pengaturan Tahap dan Syarat Ujian Proposal).
 *
 * Record sub-navigation (SubNavigationPosition::Start) exposes all 3 tabs:
 * 1. Detail Setting (ViewThesisProposalStageRule / EditThesisProposalStageRule)
 * 2. Detail Tahap (ManageThesisProposalStageRuleStages)
 * 3. Syarat Proposal (ManageThesisProposalStageRuleRequirements)
 */
class ThesisProposalStageRuleResource extends Resource
{
    protected static ?string $model = ThesisProposalStageRule::class;

    protected static ?string $slug = 'ms-syaratajuta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 3;

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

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
        return __('academic.thesis_proposals.stage_rules.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.thesis_proposals.stage_rules.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.thesis_proposals.stage_rules.plural_label');
    }

    /**
     * Register left record sub-navigation:
     * Detail Setting -> Detail Tahap -> Syarat Proposal.
     *
     * @return array<int, NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewThesisProposalStageRule::class,
            ManageThesisProposalStageRuleStages::class,
            ManageThesisProposalStageRuleRequirements::class,
        ]);

        if ($page instanceof EditThesisProposalStageRule && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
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
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        Select::make('unit_key')
                            ->label(__('academic.thesis_proposals.stage_rules.fields.unit'))
                            ->placeholder(__('academic.thesis_proposals.stage_rules.placeholders.select_unit'))
                            ->options(static fn (): array => app(ThesisProposalService::class)->getUnitFilterOptions())
                            ->searchable()
                            ->native(false)
                            ->required()
                            ->unique(
                                table: ThesisProposalStageRule::class,
                                column: 'unit_key',
                                ignoreRecord: true,
                                modifyRuleUsing: static fn (Unique $rule, Get $get): Unique => $rule->where(
                                    'thesis_type',
                                    (string) ($get('thesis_type') ?? ThesisProposal::TYPE_SKRIPSI),
                                ),
                            )
                            ->validationMessages([
                                'unique' => __('academic.thesis_proposals.stage_rules.validation.unit_type_unique'),
                            ]),

                        Select::make('thesis_type')
                            ->label(__('academic.thesis_proposals.stage_rules.fields.thesis_type'))
                            ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                            ->default(ThesisProposal::TYPE_SKRIPSI)
                            ->native(false)
                            ->live()
                            ->required(),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('unit_label')
                            ->label(__('academic.thesis_proposals.stage_rules.fields.unit'))
                            ->weight(FontWeight::Bold),

                        TextEntry::make('thesis_type')
                            ->label(__('academic.thesis_proposals.stage_rules.fields.thesis_type'))
                            ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::thesisTypeLabel(is_string($state) ? $state : null)),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->searchPlaceholder(__('academic.thesis_proposals.stage_rules.search_placeholder'))
            ->recordActionsColumnLabel(__('academic.thesis_proposals.stage_rules.columns.actions'))
            ->columns([
                TextColumn::make('unit_label')
                    ->label(__('academic.thesis_proposals.stage_rules.columns.unit'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('thesis_type')
                    ->label(__('academic.thesis_proposals.stage_rules.columns.thesis_type'))
                    ->formatStateUsing(static fn (mixed $state): string => ThesisProposalService::thesisTypeLabel(is_string($state) ? $state : null))
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('stage_count')
                    ->label(__('academic.thesis_proposals.stage_rules.columns.description'))
                    ->formatStateUsing(static fn (ThesisProposalStageRule $record): string => __(
                        'academic.thesis_proposals.stage_rules.stage_count_description',
                        ['count' => (int) $record->stage_count],
                    ))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('unit_key')
                    ->label(__('academic.thesis_proposals.stage_rules.filters.unit'))
                    ->options(static fn (): array => app(ThesisProposalService::class)->getUnitFilterOptions())
                    ->default(static fn (): string => app(ThesisProposalService::class)->resolveDefaultUnitKey())
                    ->searchable()
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        $unitKey = is_string($data['value'] ?? null) && trim($data['value']) !== ''
                            ? trim($data['value'])
                            : app(ThesisProposalService::class)->resolveDefaultUnitKey();

                        $keys = app(ThesisProposalService::class)->resolveStageRuleUnitKeys($unitKey);

                        if ($keys === []) {
                            return $query;
                        }

                        return $query->whereIn('unit_key', $keys);
                    }),

                SelectFilter::make('thesis_type')
                    ->label(__('academic.thesis_proposals.stage_rules.filters.thesis_type'))
                    ->options(static fn (): array => ThesisProposalService::thesisTypeOptions())
                    ->default(ThesisProposal::TYPE_SKRIPSI)
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.detail'))
                    ->tooltip(__('academic.thesis_proposals.actions.detail'))
                    ->icon(Heroicon::OutlinedEye)
                    ->color('info')
                    ->url(static fn (ThesisProposalStageRule $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->label(__('academic.thesis_proposals.actions.delete'))
                    ->tooltip(__('academic.thesis_proposals.actions.delete'))
                    ->icon(Heroicon::OutlinedTrash)
                    ->color('danger')
                    ->visible(static fn (ThesisProposalStageRule $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalHeading(__('academic.thesis_proposals.stage_rules.modals.delete_heading'))
                    ->modalDescription(__('academic.thesis_proposals.stage_rules.modals.delete_description'))
                    ->successNotificationTitle(__('academic.thesis_proposals.stage_rules.notifications.deleted')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.thesis_proposals.actions.bulk_delete'))
                        ->color('danger')
                        ->requiresConfirmation()
                        ->visible(static fn (): bool => self::canDeleteAny()),
                ]),
            ])
            ->emptyStateHeading(__('academic.thesis_proposals.stage_rules.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisProposalStageRules::route('/'),
            'create' => CreateThesisProposalStageRule::route('/tambah'),
            'view' => ViewThesisProposalStageRule::route('/{record}'),
            'edit' => EditThesisProposalStageRule::route('/{record}/edit'),
            'stages' => ManageThesisProposalStageRuleStages::route('/{record}/detail-tahap'),
            'requirements' => ManageThesisProposalStageRuleRequirements::route('/{record}/syarat-proposal'),
        ];
    }
}
