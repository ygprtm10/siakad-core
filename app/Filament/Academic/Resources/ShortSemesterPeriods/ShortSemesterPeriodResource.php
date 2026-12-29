<?php

namespace App\Filament\Academic\Resources\ShortSemesterPeriods;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\CreateShortSemesterPeriod;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\EditShortSemesterPeriod;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\ListShortSemesterPeriods;
use App\Filament\Academic\Resources\ShortSemesterPeriods\Pages\ViewShortSemesterPeriod;
use App\Models\Academic\ShortSemesterPeriod;
use App\Models\User;
use App\Services\Academic\ShortSemesterPeriodService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * 2nd submenu under SIM Akademik Perkuliahan > Semester Pendek:
 * Periode Semester Pendek (slug: list-semesterpendek, sort: 2).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class ShortSemesterPeriodResource extends Resource
{
    protected static ?string $model = ShortSemesterPeriod::class;

    protected static ?string $slug = 'list-semesterpendek';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDateRange;

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.semester_pendek';
    }

    public static function getNavigationLabel(): string
    {
        return __('short_semester.periods.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('short_semester.periods.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('short_semester.periods.plural_label');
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

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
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

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('short_semester.periods.sections.detail_period'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        TextInput::make('code')
                            ->label(__('short_semester.periods.fields.code'))
                            ->disabled()
                            ->dehydrated()
                            ->maxLength(20)
                            ->placeholder(__('short_semester.periods.placeholders.code')),

                        Select::make('academic_year')
                            ->label(__('short_semester.periods.fields.academic_year'))
                            ->options(static fn (): array => ShortSemesterPeriodService::academicYearOptions())
                            ->searchable()
                            ->native(false)
                            ->live()
                            ->required()
                            ->afterStateUpdated(static function (?string $state, Set $set, Get $get): void {
                                $year = is_string($state) ? trim($state) : '';

                                if ($year === '') {
                                    $set('code', '');

                                    return;
                                }

                                $derivedCode = ShortSemesterPeriodService::deriveCodeFromAcademicYear($year);
                                $set('code', $derivedCode);

                                $defaultName = ShortSemesterPeriodService::deriveDefaultNameFromAcademicYear($year);

                                if (blank($get('name')) && $defaultName !== '') {
                                    $set('name', $defaultName);
                                }

                                if (blank($get('short_name')) && $defaultName !== '') {
                                    $set('short_name', $defaultName);
                                }
                            }),

                        TextInput::make('name')
                            ->label(__('short_semester.periods.fields.name'))
                            ->required()
                            ->maxLength(120),

                        Checkbox::make('is_active')
                            ->label(__('short_semester.periods.fields.is_active'))
                            ->inline(false),

                        TextInput::make('short_name')
                            ->label(__('short_semester.periods.fields.short_name'))
                            ->required()
                            ->maxLength(60),
                    ]),

                Section::make(__('short_semester.periods.sections.detail_rules'))
                    ->columns(['default' => 1, 'md' => 2])
                    ->schema([
                        DatePicker::make('offering_start_date')
                            ->label(__('short_semester.periods.fields.offering_start_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->required(),

                        DatePicker::make('lecture_start_date')
                            ->label(__('short_semester.periods.fields.lecture_start_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->required(),

                        DatePicker::make('offering_end_date')
                            ->label(__('short_semester.periods.fields.offering_end_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->required()
                            ->afterOrEqual('offering_start_date'),

                        DatePicker::make('lecture_end_date')
                            ->label(__('short_semester.periods.fields.lecture_end_date'))
                            ->displayFormat('d-m-Y')
                            ->native(false)
                            ->required()
                            ->afterOrEqual('lecture_start_date'),

                        TextInput::make('min_applicants')
                            ->label(__('short_semester.periods.fields.min_applicants'))
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(0)
                            ->required(),

                        Checkbox::make('show_fee_estimation')
                            ->label(__('short_semester.periods.fields.show_fee_estimation'))
                            ->inline(false),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'desc')
            ->searchPlaceholder(__('short_semester.periods.search_placeholder'))
            ->recordActionsColumnLabel(__('short_semester.columns.actions'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('short_semester.periods.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(false),

                TextColumn::make('name')
                    ->label(__('short_semester.periods.columns.name'))
                    ->searchable(['name', 'short_name', 'academic_year'])
                    ->sortable()
                    ->wrap(),

                TextColumn::make('offering_date_range')
                    ->label(__('short_semester.periods.columns.offering_dates'))
                    ->state(static fn (ShortSemesterPeriod $record): string => $record->offering_date_range)
                    ->wrap(),

                TextColumn::make('lecture_date_range')
                    ->label(__('short_semester.periods.columns.lecture_dates'))
                    ->state(static fn (ShortSemesterPeriod $record): string => $record->lecture_date_range)
                    ->wrap(),

                TextColumn::make('min_applicants')
                    ->label(__('short_semester.periods.columns.min_applicants'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label(__('short_semester.periods.columns.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('short_semester.actions.detail'))
                    ->url(static fn (ShortSemesterPeriod $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('short_semester.actions.delete'))
                    ->visible(static fn (ShortSemesterPeriod $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('short_semester.periods.modals.delete.heading'))
                    ->modalDescription(__('short_semester.periods.modals.delete.description'))
                    ->modalCancelActionLabel(__('short_semester.actions.cancel'))
                    ->action(static function (ShortSemesterPeriod $record): void {
                        abort_unless(self::canDelete($record), 403);

                        try {
                            app(ShortSemesterPeriodService::class)->deletePeriod($record);
                        } catch (ValidationException $exception) {
                            $message = collect($exception->errors())->flatten()->first();

                            Notification::make()
                                ->danger()
                                ->title(is_string($message) ? $message : __('short_semester.periods.validation.cannot_delete_with_courses'))
                                ->send();

                            return;
                        }

                        Notification::make()
                            ->success()
                            ->title(__('short_semester.periods.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('short_semester.periods.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListShortSemesterPeriods::route('/'),
            'create' => CreateShortSemesterPeriod::route('/tambah'),
            'view' => ViewShortSemesterPeriod::route('/{record}'),
            'edit' => EditShortSemesterPeriod::route('/{record}/edit'),
        ];
    }
}
