<?php

namespace App\Filament\Academic\Resources\UniversityEducationLevels;

use App\Filament\Academic\Resources\UniversityEducationLevels\Pages\ManageUniversityEducationLevels;
use App\Models\Reference\RefUniversityEducationLevel;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing university education levels (Tingkat Pendidikan Universitas / ms-jenjang).
 */
class UniversityEducationLevelResource extends Resource
{
    protected static ?string $model = RefUniversityEducationLevel::class;

    protected static ?string $slug = 'ms-jenjang';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'degree_name';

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
        return __('academic.higher_education.education_levels.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.education_levels.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.education_levels.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('degree_code')
                ->label(__('academic.higher_education.education_levels.fields.degree_code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefUniversityEducationLevel::class, column: 'degree_code', ignoreRecord: true),
            TextInput::make('degree_name')
                ->label(__('academic.higher_education.education_levels.fields.degree_name'))
                ->required()
                ->maxLength(100),
            TextInput::make('normal_study_semesters')
                ->label(__('academic.higher_education.education_levels.fields.normal_study_semesters'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(24)
                ->default(8)
                ->required(),
            TextInput::make('max_study_semesters')
                ->label(__('academic.higher_education.education_levels.fields.max_study_semesters'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(30)
                ->default(14)
                ->required(),
            TextInput::make('max_leave_semesters')
                ->label(__('academic.higher_education.education_levels.fields.max_leave_semesters'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(12)
                ->default(4)
                ->required(),
            TextInput::make('min_graduation_credits')
                ->label(__('academic.higher_education.education_levels.fields.min_graduation_credits'))
                ->numeric()
                ->integer()
                ->minValue(1)
                ->maxValue(300)
                ->default(144)
                ->required()
                ->live()
                ->afterStateUpdated(static function (Set $set, mixed $state): void {
                    $set('max_rpl_transfer_credits', RefUniversityEducationLevel::calculateMaxRplCredits($state));
                }),
            TextInput::make('max_rpl_transfer_credits')
                ->label(__('academic.higher_education.education_levels.fields.max_rpl_transfer_credits'))
                ->helperText(__('academic.higher_education.education_levels.fields.max_rpl_transfer_credits_helper'))
                ->numeric()
                ->integer()
                ->minValue(0)
                ->maxValue(300)
                ->default(101)
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('degree_code')
            ->columns([
                TextColumn::make('degree_code')
                    ->label(__('academic.higher_education.education_levels.columns.degree'))
                    ->formatStateUsing(static fn (string $state, RefUniversityEducationLevel $record): string => $record->display_label)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $subQuery) use ($search): void {
                            $subQuery
                                ->where('degree_code', 'like', "%{$search}%")
                                ->orWhere('degree_name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                TextColumn::make('normal_study_semesters')
                    ->label(__('academic.higher_education.education_levels.columns.normal_study_semesters'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('max_study_semesters')
                    ->label(__('academic.higher_education.education_levels.columns.max_study_semesters'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('max_leave_semesters')
                    ->label(__('academic.higher_education.education_levels.columns.max_leave_semesters'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('max_rpl_transfer_credits')
                    ->label(__('academic.higher_education.education_levels.columns.max_rpl_transfer_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('min_graduation_credits')
                    ->label(__('academic.higher_education.education_levels.columns.min_graduation_credits'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->recordActions([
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
            'index' => ManageUniversityEducationLevels::route('/'),
        ];
    }
}
