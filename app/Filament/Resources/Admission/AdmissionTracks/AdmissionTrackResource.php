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

    protected static ?int $navigationSort = 2;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.admission');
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
            Toggle::make('is_fee_waived')
                ->label(__('admission.tracks.fields.is_fee_waived'))
                ->default(false),
            Toggle::make('is_active')
                ->label(__('admission.tracks.fields.is_active'))
                ->default(true),
            Textarea::make('description')
                ->label(__('admission.tracks.fields.description'))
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
                IconColumn::make('is_active')
                    ->label(__('admission.tracks.fields.is_active'))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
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
