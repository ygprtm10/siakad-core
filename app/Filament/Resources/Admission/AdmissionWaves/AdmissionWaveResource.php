<?php

namespace App\Filament\Resources\Admission\AdmissionWaves;

use App\Filament\Resources\Admission\AdmissionWaves\Pages\CreateAdmissionWave;
use App\Filament\Resources\Admission\AdmissionWaves\Pages\EditAdmissionWave;
use App\Filament\Resources\Admission\AdmissionWaves\Pages\ListAdmissionWaves;
use App\Models\Admission\AdmissionWave;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for managing admission registration waves, fees, and NIM prefix configuration.
 */
class AdmissionWaveResource extends Resource
{
    protected static ?string $model = AdmissionWave::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?int $navigationSort = 3;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.waves.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.waves.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.waves.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.waves.sections.general'))
                ->columns(2)
                ->schema([
                    Select::make('academic_period_id')
                        ->label(__('admission.waves.fields.academic_period'))
                        ->relationship('academicPeriod', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('code')
                        ->label(__('admission.waves.fields.code'))
                        ->required()
                        ->maxLength(30)
                        ->unique(ignoreRecord: true),
                    TextInput::make('name')
                        ->label(__('admission.waves.fields.name'))
                        ->required()
                        ->maxLength(150),
                    TextInput::make('wave_number')
                        ->label(__('admission.waves.fields.wave_number'))
                        ->numeric()
                        ->default(1)
                        ->required(),
                    Select::make('degree_level')
                        ->label(__('admission.waves.fields.degree_level'))
                        ->options([
                            'D3' => __('reference.degree_levels.D3'),
                            'D4' => __('reference.degree_levels.D4'),
                            'S1' => __('reference.degree_levels.S1'),
                            'RPL' => __('pmb.degrees.RPL'),
                            'S2' => __('reference.degree_levels.S2'),
                            'S3' => __('reference.degree_levels.S3'),
                            'Profesi' => __('reference.degree_levels.Profesi'),
                        ])
                        ->placeholder(__('admission.waves.fields.all_degrees')),
                    DatePicker::make('start_date')
                        ->label(__('admission.waves.fields.start_date'))
                        ->required(),
                    DatePicker::make('end_date')
                        ->label(__('admission.waves.fields.end_date'))
                        ->required(),
                    DatePicker::make('start_lecture_date')
                        ->label(__('admission.waves.fields.start_lecture_date')),
                    TextInput::make('brochure_url')
                        ->label(__('admission.waves.fields.brochure_url'))
                        ->url()
                        ->maxLength(255)
                        ->columnSpanFull(),
                    Textarea::make('short_summary')
                        ->label(__('admission.waves.fields.short_summary'))
                        ->rows(2)
                        ->columnSpanFull(),
                    Textarea::make('selection_schedule')
                        ->label(__('admission.waves.fields.selection_schedule'))
                        ->rows(3)
                        ->columnSpanFull(),
                    Toggle::make('is_active')
                        ->label(__('admission.waves.fields.is_active'))
                        ->default(true),
                ]),
            Section::make(__('admission.waves.sections.fees_and_nim'))
                ->columns(2)
                ->schema([
                    TextInput::make('registration_fee')
                        ->label(__('admission.waves.fields.registration_fee'))
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->required(),
                    TextInput::make('reregistration_fee')
                        ->label(__('admission.waves.fields.reregistration_fee'))
                        ->numeric()
                        ->prefix('Rp')
                        ->default(0)
                        ->required(),
                    TextInput::make('nim_prefix')
                        ->label(__('admission.waves.fields.nim_prefix'))
                        ->helperText(__('admission.waves.fields.nim_prefix_helper'))
                        ->maxLength(30),
                    TextInput::make('nim_sequence_length')
                        ->label(__('admission.waves.fields.nim_sequence_length'))
                        ->numeric()
                        ->default(4)
                        ->minValue(2)
                        ->maxValue(8)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admission.waves.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admission.waves.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('academicPeriod.name')
                    ->label(__('admission.waves.fields.academic_period'))
                    ->sortable(),
                TextColumn::make('registration_fee')
                    ->label(__('admission.waves.fields.registration_fee'))
                    ->money('IDR'),
                TextColumn::make('reregistration_fee')
                    ->label(__('admission.waves.fields.reregistration_fee'))
                    ->money('IDR'),
                TextColumn::make('nim_prefix')
                    ->label(__('admission.waves.fields.nim_prefix'))
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label(__('admission.waves.fields.is_active'))
                    ->boolean(),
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissionWaves::route('/'),
            'create' => CreateAdmissionWave::route('/create'),
            'edit' => EditAdmissionWave::route('/{record}/edit'),
        ];
    }
}
