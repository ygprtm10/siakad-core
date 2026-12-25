<?php

namespace App\Filament\Academic\Resources\Departments;

use App\Filament\Academic\Resources\Departments\Pages\CreateDepartment;
use App\Filament\Academic\Resources\Departments\Pages\EditDepartment;
use App\Filament\Academic\Resources\Departments\Pages\ListDepartments;
use App\Filament\Academic\Resources\Departments\Pages\ViewDepartment;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefDepartment;
use App\Services\Academic\AcademicOfficialSuggestionService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing faculty departments (Jurusan / list-jurusan).
 */
class DepartmentResource extends Resource
{
    protected static ?string $model = RefDepartment::class;

    protected static ?string $slug = 'list-jurusan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?int $navigationSort = 14;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.departments.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.departments.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.departments.plural_label');
    }

    /**
     * Eager-load faculty and established period relations to avoid N+1 queries.
     *
     * @return Builder<RefDepartment>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['faculty', 'establishedPeriod']);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.departments.sections.detail'))
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('ref_faculty_id')
                                    ->label(__('academic.higher_education.departments.fields.faculty'))
                                    ->relationship('faculty', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->required(),
                                TextInput::make('code')
                                    ->label(__('academic.higher_education.departments.fields.code'))
                                    ->required()
                                    ->maxLength(30)
                                    ->unique(table: RefDepartment::class, column: 'code', ignoreRecord: true),
                                TextInput::make('name')
                                    ->label(__('academic.higher_education.departments.fields.name'))
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('name_en')
                                    ->label(__('academic.higher_education.departments.fields.name_en'))
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('short_name')
                                    ->label(__('academic.higher_education.departments.fields.short_name'))
                                    ->required()
                                    ->maxLength(80),
                                Textarea::make('address')
                                    ->label(__('academic.higher_education.departments.fields.address'))
                                    ->rows(3)
                                    ->nullable(),
                            ]),
                        Group::make()
                            ->schema([
                                TextInput::make('phone')
                                    ->label(__('academic.higher_education.departments.fields.phone'))
                                    ->tel()
                                    ->maxLength(50)
                                    ->nullable(),
                                Select::make('established_period_id')
                                    ->label(__('academic.higher_education.departments.fields.established_period'))
                                    ->options(static fn (): array => AcademicPeriod::query()
                                        ->orderByDesc('code')
                                        ->get()
                                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                            (int) $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->native(false)
                                    ->nullable(),
                                TextInput::make('establishment_permit_number')
                                    ->label(__('academic.higher_education.departments.fields.establishment_permit_number'))
                                    ->maxLength(100)
                                    ->nullable(),
                                DatePicker::make('establishment_permit_date')
                                    ->label(__('academic.higher_education.departments.fields.establishment_permit_date'))
                                    ->native(false)
                                    ->displayFormat('d M Y')
                                    ->nullable(),
                                Checkbox::make('is_active')
                                    ->label(__('academic.higher_education.departments.fields.status_active'))
                                    ->default(true),
                            ]),
                    ]),

                Section::make(__('academic.higher_education.departments.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextInput::make('head_of_department_name')
                            ->label(__('academic.higher_education.departments.fields.head_of_department_name'))
                            ->maxLength(150)
                            ->nullable()
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions(lecturersOnly: true)),
                        TextInput::make('secretary_of_department_name')
                            ->label(__('academic.higher_education.departments.fields.secretary_of_department_name'))
                            ->maxLength(150)
                            ->nullable()
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions(lecturersOnly: true)),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.departments.sections.detail'))
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('faculty.name')
                            ->label(__('academic.higher_education.departments.fields.faculty'))
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->label(__('academic.higher_education.departments.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('code')
                            ->label(__('academic.higher_education.departments.fields.code'))
                            ->weight(FontWeight::SemiBold)
                            ->placeholder('-'),
                        TextEntry::make('established_period_label')
                            ->label(__('academic.higher_education.departments.fields.established_period'))
                            ->placeholder('-'),
                        TextEntry::make('name')
                            ->label(__('academic.higher_education.departments.fields.name'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_permit_number')
                            ->label(__('academic.higher_education.departments.fields.establishment_permit_number'))
                            ->placeholder('-'),
                        TextEntry::make('name_en')
                            ->label(__('academic.higher_education.departments.fields.name_en'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_permit_date')
                            ->label(__('academic.higher_education.departments.fields.establishment_permit_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('short_name')
                            ->label(__('academic.higher_education.departments.fields.short_name'))
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label(__('academic.higher_education.departments.fields.status'))
                            ->boolean(),
                        TextEntry::make('address')
                            ->label(__('academic.higher_education.departments.fields.address'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make(__('academic.higher_education.departments.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('head_of_department_name')
                            ->label(__('academic.higher_education.departments.fields.head_of_department_name'))
                            ->placeholder('-'),
                        TextEntry::make('secretary_of_department_name')
                            ->label(__('academic.higher_education.departments.fields.secretary_of_department_name'))
                            ->placeholder('-'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.departments.columns.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.departments.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('academic.higher_education.departments.columns.short_name'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('academic.higher_education.departments.columns.address'))
                    ->placeholder('-')
                    ->limit(50)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.departments.columns.phone'))
                    ->placeholder('-')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label(__('academic.higher_education.departments.columns.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ref_faculty_id')
                    ->label(__('academic.higher_education.departments.fields.faculty'))
                    ->relationship('faculty', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                    ->searchable()
                    ->preload(),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListDepartments::route('/'),
            'create' => CreateDepartment::route('/create'),
            'view' => ViewDepartment::route('/{record}'),
            'edit' => EditDepartment::route('/{record}/edit'),
        ];
    }
}
