<?php

namespace App\Filament\Academic\Resources\Faculties;

use App\Filament\Academic\Resources\Faculties\Pages\CreateFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\EditFaculty;
use App\Filament\Academic\Resources\Faculties\Pages\ListFaculties;
use App\Filament\Academic\Resources\Faculties\Pages\ViewFaculty;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\Faculty;
use App\Services\Academic\AcademicOfficialSuggestionService;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master faculties (ref_faculties).
 */
class FacultyResource extends Resource
{
    protected static ?string $model = Faculty::class;

    protected static ?string $slug = 'list-fakultas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice2;

    protected static ?int $navigationSort = 2;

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
        return __('academic.higher_education.faculties.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.faculties.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.faculties.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.faculties.sections.detail'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextInput::make('code')
                                    ->label(__('academic.higher_education.faculties.fields.code'))
                                    ->required()
                                    ->maxLength(20)
                                    ->unique(ignoreRecord: true),
                                TextInput::make('name')
                                    ->label(__('academic.higher_education.faculties.fields.name'))
                                    ->required()
                                    ->maxLength(150),
                                TextInput::make('name_en')
                                    ->label(__('academic.higher_education.faculties.fields.name_en'))
                                    ->required()
                                    ->maxLength(180),
                                TextInput::make('short_name')
                                    ->label(__('academic.higher_education.faculties.fields.short_name'))
                                    ->required()
                                    ->maxLength(50),
                                Textarea::make('address')
                                    ->label(__('academic.higher_education.faculties.fields.address'))
                                    ->rows(3),
                            ]),
                        Group::make()
                            ->schema([
                                TextInput::make('phone')
                                    ->label(__('academic.higher_education.faculties.fields.phone'))
                                    ->tel()
                                    ->maxLength(50),
                                Select::make('established_period_id')
                                    ->label(__('academic.higher_education.faculties.fields.established_period'))
                                    ->options(static fn (): array => AcademicPeriod::query()
                                        ->orderByDesc('code')
                                        ->get()
                                        ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                            (int) $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                                        ])
                                        ->all())
                                    ->searchable()
                                    ->preload()
                                    ->native(false),
                                TextInput::make('establishment_permit_number')
                                    ->label(__('academic.higher_education.faculties.fields.establishment_permit_number'))
                                    ->maxLength(100),
                                DatePicker::make('establishment_permit_date')
                                    ->label(__('academic.higher_education.faculties.fields.establishment_permit_date'))
                                    ->native(false)
                                    ->displayFormat('d M Y'),
                                Checkbox::make('is_active')
                                    ->label(__('academic.higher_education.faculties.fields.status_active'))
                                    ->default(true),
                            ]),
                    ]),

                Section::make(__('academic.higher_education.faculties.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextInput::make('dean_name')
                            ->label(__('academic.higher_education.faculties.fields.dean_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                        TextInput::make('vice_dean_1_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_1_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                        TextInput::make('vice_dean_2_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_2_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                        TextInput::make('vice_dean_3_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_3_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                        TextInput::make('vice_dean_4_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_4_name'))
                            ->maxLength(150)
                            ->datalist(static fn (): array => app(AcademicOfficialSuggestionService::class)->getNameSuggestions()),
                    ]),

                Section::make(__('academic.higher_education.faculties.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        RichEditor::make('vision')
                            ->label(__('academic.higher_education.faculties.fields.vision')),
                        RichEditor::make('mission')
                            ->label(__('academic.higher_education.faculties.fields.mission')),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.higher_education.faculties.sections.detail'))
                    ->icon(Heroicon::OutlinedBuildingOffice2)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('academic.higher_education.faculties.fields.code'))
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->label(__('academic.higher_education.faculties.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('name')
                            ->label(__('academic.higher_education.faculties.fields.name'))
                            ->placeholder('-'),
                        TextEntry::make('established_period_label')
                            ->label(__('academic.higher_education.faculties.fields.established_period'))
                            ->placeholder('-'),
                        TextEntry::make('name_en')
                            ->label(__('academic.higher_education.faculties.fields.name_en'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_permit_number')
                            ->label(__('academic.higher_education.faculties.fields.establishment_permit_number'))
                            ->placeholder('-'),
                        TextEntry::make('short_name')
                            ->label(__('academic.higher_education.faculties.fields.short_name'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_permit_date')
                            ->label(__('academic.higher_education.faculties.fields.establishment_permit_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('address')
                            ->label(__('academic.higher_education.faculties.fields.address'))
                            ->placeholder('-'),
                        IconEntry::make('is_active')
                            ->label(__('academic.higher_education.faculties.fields.status'))
                            ->boolean(),
                    ]),

                Section::make(__('academic.higher_education.faculties.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('dean_name')
                            ->label(__('academic.higher_education.faculties.fields.dean_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_dean_1_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_1_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_dean_2_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_2_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_dean_3_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_3_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_dean_4_name')
                            ->label(__('academic.higher_education.faculties.fields.vice_dean_4_name'))
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.higher_education.faculties.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        TextEntry::make('vision')
                            ->label(__('academic.higher_education.faculties.fields.vision'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('mission')
                            ->label(__('academic.higher_education.faculties.fields.mission'))
                            ->html()
                            ->prose()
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
                    ->label(__('academic.higher_education.faculties.columns.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.faculties.columns.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('short_name')
                    ->label(__('academic.higher_education.faculties.columns.short_name'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('academic.higher_education.faculties.columns.address'))
                    ->placeholder('-')
                    ->limit(50)
                    ->wrap()
                    ->searchable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.faculties.columns.phone'))
                    ->placeholder('-')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->label(__('academic.higher_education.faculties.columns.is_active'))
                    ->boolean()
                    ->sortable(),
            ])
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
            'index' => ListFaculties::route('/'),
            'create' => CreateFaculty::route('/create'),
            'view' => ViewFaculty::route('/{record}'),
            'edit' => EditFaculty::route('/{record}/edit'),
        ];
    }
}
