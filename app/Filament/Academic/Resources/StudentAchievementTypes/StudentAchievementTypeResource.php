<?php

namespace App\Filament\Academic\Resources\StudentAchievementTypes;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentAchievementTypes\Pages\ListStudentAchievementTypes;
use App\Models\StudentAffairs\StudentAchievementType;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * 6th submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Jenis Prestasi (slug: ms-jenisprestasimhs, sort: 6).
 *
 * Strictly read-only PDDIKTI Neo Feeder master table (1 Sains, 2 Seni, 3 Olahraga, 9 Lain-lain)
 * with zero actions/buttons. Uses the locked $navigationParentItem nested sidebar pattern.
 */
class StudentAchievementTypeResource extends Resource
{
    protected static ?string $model = StudentAchievementType::class;

    protected static ?string $slug = 'ms-jenisprestasimhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.aktivitas';
    }

    public static function getNavigationLabel(): string
    {
        return __('student_activity.achievement_types.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.achievement_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.achievement_types.plural_label');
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

    public static function canView(Model $record): bool
    {
        return false;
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
            ->defaultSort('sort_order', 'asc')
            ->paginated(false)
            ->searchPlaceholder(__('student_activity.achievement_types.search_placeholder'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('student_activity.achievement_types.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('student_activity.achievement_types.columns.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_activity.achievement_types.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentAchievementTypes::route('/'),
        ];
    }
}
