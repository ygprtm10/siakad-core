<?php

namespace App\Filament\Resources\Admission\AdmissionTracks;

use App\Enums\AdmissionTrackType;
use App\Filament\Resources\Admission\AdmissionTracks\Pages\CreateAdmissionTrack;
use App\Filament\Resources\Admission\AdmissionTracks\Pages\EditAdmissionTrack;
use App\Filament\Resources\Admission\AdmissionTracks\Pages\ListAdmissionTracks;
use App\Models\Admission\AdmissionTrack;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for managing admission entry tracks (Regular, Scholarship, KIP-K).
 */
class AdmissionTrackResource extends Resource
{
    protected static ?string $model = AdmissionTrack::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static ?int $navigationSort = 4;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.tracks.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.tracks.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.tracks.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('admission.tracks.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('admission.tracks.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('type')
                ->label(__('admission.tracks.fields.type'))
                ->options(AdmissionTrackType::class)
                ->required(),
            Select::make('degree_level')
                ->label(__('admission.tracks.fields.degree_level'))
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
            TextInput::make('learning_system')
                ->label(__('admission.tracks.fields.learning_system'))
                ->maxLength(120),
            Select::make('default_scholarship_id')
                ->label(__('admission.tracks.fields.default_scholarship'))
                ->relationship('defaultScholarship', 'name')
                ->searchable()
                ->preload(),
            Select::make('registration_type_id')
                ->label(__('admission.tracks.fields.registration_type'))
                ->relationship('registrationType', 'name')
                ->searchable()
                ->preload(),
            TextInput::make('form_fee_override')
                ->label(__('admission.tracks.fields.form_fee_override'))
                ->numeric()
                ->prefix('Rp'),
            TextInput::make('promo_label')
                ->label(__('admission.tracks.fields.promo_label'))
                ->maxLength(100),
            TextInput::make('brochure_url')
                ->label(__('admission.tracks.fields.brochure_url'))
                ->url()
                ->maxLength(255),
            Toggle::make('is_fee_waived')
                ->label(__('admission.tracks.fields.is_fee_waived'))
                ->default(false),
            Toggle::make('is_promo')
                ->label(__('admission.tracks.fields.is_promo'))
                ->default(false),
            Toggle::make('is_kipk')
                ->label(__('admission.tracks.fields.is_kipk'))
                ->default(false),
            Toggle::make('is_active')
                ->label(__('admission.tracks.fields.is_active'))
                ->default(true),
            Textarea::make('short_summary')
                ->label(__('admission.tracks.fields.short_summary'))
                ->rows(2)
                ->columnSpanFull(),
            Textarea::make('description')
                ->label(__('admission.tracks.fields.description'))
                ->rows(3)
                ->columnSpanFull(),
            Textarea::make('benefits')
                ->label(__('admission.tracks.fields.benefits'))
                ->rows(3)
                ->columnSpanFull(),
            Textarea::make('requirements')
                ->label(__('admission.tracks.fields.requirements'))
                ->rows(3)
                ->columnSpanFull(),
            Textarea::make('selection_schedule')
                ->label(__('admission.tracks.fields.selection_schedule'))
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admission.tracks.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admission.tracks.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label(__('admission.tracks.fields.type'))
                    ->badge(),
                TextColumn::make('defaultScholarship.name')
                    ->label(__('admission.tracks.fields.default_scholarship'))
                    ->placeholder('-'),
                IconColumn::make('is_fee_waived')
                    ->label(__('admission.tracks.fields.is_fee_waived'))
                    ->boolean(),
                IconColumn::make('is_promo')
                    ->label(__('admission.tracks.fields.is_promo'))
                    ->boolean(),
                IconColumn::make('is_kipk')
                    ->label(__('admission.tracks.fields.is_kipk'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('admission.tracks.fields.is_active'))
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
            'index' => ListAdmissionTracks::route('/'),
            'create' => CreateAdmissionTrack::route('/create'),
            'edit' => EditAdmissionTrack::route('/{record}/edit'),
        ];
    }
}
