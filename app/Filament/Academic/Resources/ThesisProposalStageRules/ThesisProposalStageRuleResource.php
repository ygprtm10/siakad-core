<?php

namespace App\Filament\Academic\Resources\ThesisProposalStageRules;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ThesisProposalStageRules\Pages\ListThesisProposalStageRules;
use App\Models\Academic\ThesisProposal;
use App\Models\Academic\ThesisProposalStageRule;
use App\Models\User;
use App\Services\Academic\ThesisProposalService;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Read-only filtered list resource for SIM Akademik
 * Perkuliahan > Proposal Tugas Akhir > Aturan Tahap dan Syarat Ujian Proposal
 * (slug: ms-syaratajuta, heading: Pengaturan Tahap dan Syarat Ujian Proposal).
 *
 * Strictly read-only per current scope: ZERO create, edit, view, delete, or bulk action buttons.
 */
class ThesisProposalStageRuleResource extends Resource
{
    protected static ?string $model = ThesisProposalStageRule::class;

    protected static ?string $slug = 'ms-syaratajuta';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?int $navigationSort = 3;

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
        return false;
    }

    public static function canEdit(Model $record): bool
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

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->searchPlaceholder(__('academic.thesis_proposals.stage_rules.search_placeholder'))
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
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading(__('academic.thesis_proposals.stage_rules.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListThesisProposalStageRules::route('/'),
        ];
    }
}
