<?php

namespace App\Filament\Academic\Resources\AcademicActivities;

use App\Filament\Academic\Resources\AcademicActivities\Pages\ManageAcademicActivities;
use App\Models\Reference\RefAcademicActivity;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing master academic activities (Kegiatan Akademik / ms-kegiatan).
 */
class AcademicActivityResource extends Resource
{
    protected static ?string $model = RefAcademicActivity::class;

    protected static ?string $slug = 'ms-kegiatan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 8;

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
        return __('academic.higher_education.academic_activities.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.academic_activities.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.academic_activities.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.higher_education.academic_activities.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefAcademicActivity::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('academic.higher_education.academic_activities.fields.name'))
                ->required()
                ->maxLength(120),
            ColorPicker::make('background_color')
                ->label(__('academic.higher_education.academic_activities.fields.background_color'))
                ->nullable(),
            Checkbox::make('is_active')
                ->label(__('academic.higher_education.academic_activities.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.higher_education.academic_activities.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.higher_education.academic_activities.fields.name'))
                    ->searchable()
                    ->sortable(),
                ColorColumn::make('background_color')
                    ->label(__('academic.higher_education.academic_activities.fields.background_color'))
                    ->copyable()
                    ->placeholder('-')
                    ->tooltip(static fn (RefAcademicActivity $record): ?string => $record->background_color),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
            'index' => ManageAcademicActivities::route('/'),
        ];
    }
}
