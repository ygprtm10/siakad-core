<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\Academic\RoomMonitoringService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 weekly room usage recap page for SIM Akademik
 * Perkuliahan > Data Kelas > Rekap Penggunaan Ruang (list-rekapruang).
 *
 * Displays an 8-column table (Ruang, Senin..Minggu) computing total weekly
 * scheduled lecture hours per room via RoomMonitoringService (zero @php in Blade).
 *
 * @property-read Schema $form
 */
class RoomUsageRecapPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'list-rekapruang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBarSquare;

    protected static ?int $navigationSort = 6;

    protected string $view = 'filament.academic.pages.room-usage-recap';

    /**
     * Native Filament 5 filter form state (Periode).
     *
     * @var array<string, mixed>|null
     */
    public ?array $filters = [
        'academic_period_id' => null,
    ];

    /**
     * Logic-free pre-computed weekly room usage recap payload.
     *
     * @var array<string, mixed>
     */
    public array $recap = [
        'days' => [],
        'rows' => [],
        'total_rooms' => 0,
    ];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.class_data.parent_label');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.room_usage_recap.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.room_usage_recap.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.room_usage_recap.subheading');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                $user->hasRole(UserRole::SuperAdmin->value)
                || $user->hasAnyRole([
                    UserRole::AcademicAdmin->value,
                    UserRole::FacultyAdmin->value,
                    UserRole::Lecturer->value,
                ])
                || $user->can('ViewAny:LectureClass')
                || $user->can('ViewAny:RefClassroom')
            );
    }

    public function mount(): void
    {
        $service = app(RoomMonitoringService::class);

        $this->form->fill([
            'academic_period_id' => $service->resolveDefaultAcademicPeriodId(),
        ]);

        $this->loadRecapData();
    }

    /**
     * Recompute recap rows whenever the selected academic period changes.
     */
    public function updatedFilters(): void
    {
        $this->loadRecapData();
    }

    /**
     * Native Filament 5 Periode filter card schema.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('filters')
            ->columns(1)
            ->components([
                Section::make()
                    ->compact()
                    ->schema([
                        Grid::make(['default' => 1, 'md' => 2])
                            ->schema([
                                Select::make('academic_period_id')
                                    ->label(__('academic.class_data.room_usage_recap.filters.period'))
                                    ->options(static fn (): array => app(RoomMonitoringService::class)->getAcademicPeriodOptions())
                                    ->selectablePlaceholder(false)
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateUpdated(fn () => $this->loadRecapData()),
                            ]),
                    ]),
            ]);
    }

    /**
     * Rebuild logic-free recap data from the selected academic period.
     */
    private function loadRecapData(): void
    {
        $rawPeriodId = $this->filters['academic_period_id'] ?? null;
        $periodId = is_numeric($rawPeriodId) && (int) $rawPeriodId > 0
            ? (int) $rawPeriodId
            : null;

        $this->recap = app(RoomMonitoringService::class)->buildRoomUsageRecap($periodId);
    }
}
