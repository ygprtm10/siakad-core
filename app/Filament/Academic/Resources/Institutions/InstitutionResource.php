<?php

namespace App\Filament\Academic\Resources\Institutions;

use App\Filament\Academic\Resources\Institutions\Pages\CreateInstitution;
use App\Filament\Academic\Resources\Institutions\Pages\EditInstitution;
use App\Filament\Academic\Resources\Institutions\Pages\ListInstitutions;
use App\Filament\Academic\Resources\Institutions\Pages\ManageInstitutionSupervisors;
use App\Filament\Academic\Resources\Institutions\Pages\ViewInstitution;
use App\Models\Reference\RefInstitution;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Pages\Enums\SubNavigationPosition;
use Filament\Resources\Pages\Page;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing partner institutions (Instansi / ms-perusahaan) with left sub-navigation
 * (Detail Instansi & Pembimbing).
 */
class InstitutionResource extends Resource
{
    protected static ?string $model = RefInstitution::class;

    protected static ?string $slug = 'ms-perusahaan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Start;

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
        return __('academic.higher_education.institutions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.institutions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.institutions.plural_label');
    }

    /**
     * Build the top summary card displayed above the Pembimbing (supervisors) table.
     */
    public static function buildSummaryHeaderSection(): Section
    {
        return Section::make(__('academic.higher_education.institutions.summary_title'))
            ->columnSpanFull()
            ->schema([
                Grid::make(['default' => 1, 'md' => 2])
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('academic.higher_education.institutions.fields.name'))
                            ->weight(FontWeight::SemiBold),
                        TextEntry::make('address')
                            ->label(__('academic.higher_education.institutions.fields.address')),
                    ]),
            ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.higher_education.institutions.detail_title'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextInput::make('name')
                                ->label(__('academic.higher_education.institutions.fields.name'))
                                ->required()
                                ->maxLength(200),
                            TextInput::make('phone')
                                ->label(__('academic.higher_education.institutions.fields.phone'))
                                ->tel()
                                ->maxLength(60)
                                ->nullable(),
                            Textarea::make('address')
                                ->label(__('academic.higher_education.institutions.fields.address'))
                                ->required()
                                ->rows(3)
                                ->columnSpanFull(),
                            Checkbox::make('is_active')
                                ->label(__('academic.higher_education.institutions.fields.is_active'))
                                ->default(true),
                        ]),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.higher_education.institutions.detail_title'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema([
                            TextEntry::make('name')
                                ->label(__('academic.higher_education.institutions.fields.name'))
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('phone')
                                ->label(__('academic.higher_education.institutions.fields.phone'))
                                ->placeholder('-'),
                            TextEntry::make('address')
                                ->label(__('academic.higher_education.institutions.fields.address'))
                                ->columnSpanFull(),
                        ]),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('academic.higher_education.institutions.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('address')
                    ->label(__('academic.higher_education.institutions.fields.address'))
                    ->wrap()
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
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

    /**
     * Render left vertical sub-navigation on institution detail pages (Detail Instansi & Pembimbing).
     *
     * @return array<int, \Filament\Navigation\NavigationItem>
     */
    public static function getRecordSubNavigation(Page $page): array
    {
        $items = $page->generateNavigationItems([
            ViewInstitution::class,
            ManageInstitutionSupervisors::class,
        ]);

        if ($page instanceof EditInstitution && isset($items[0])) {
            $items[0]->isActiveWhen(static fn (): bool => true);
        }

        return $items;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutions::route('/'),
            'create' => CreateInstitution::route('/create'),
            'view' => ViewInstitution::route('/{record}'),
            'edit' => EditInstitution::route('/{record}/edit'),
            'supervisors' => ManageInstitutionSupervisors::route('/{record}/supervisors'),
        ];
    }
}
