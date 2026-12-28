<?php

namespace App\Filament\Academic\Resources\StudentActivityTypes;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\StudentActivityTypes\Pages\ListStudentActivityTypes;
use App\Models\StudentAffairs\StudentActivityType;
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
 * 1st submenu under SIM Akademik Kemahasiswaan > Aktivitas:
 * Jenis Aktivitas dan Prestasi (slug: ms-jenisaktivitasmhs, sort: 1).
 *
 * Strictly read-only system reference table (AK, K, PKM) with zero create/edit/delete/bulk/row actions.
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class StudentActivityTypeResource extends Resource
{
    protected static ?string $model = StudentActivityType::class;

    protected static ?string $slug = 'ms-jenisaktivitasmhs';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 1;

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
        return __('student_activity.types.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('student_activity.types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('student_activity.types.plural_label');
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
            ->searchPlaceholder(__('student_activity.types.search_placeholder'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('student_activity.types.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('name')
                    ->label(__('student_activity.types.columns.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([])
            ->emptyStateHeading(__('student_activity.types.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStudentActivityTypes::route('/'),
        ];
    }
}
