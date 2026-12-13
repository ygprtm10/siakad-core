<?php

namespace App\Filament\Resources\Admission\AdmissionInterests;

use App\Filament\Resources\Admission\AdmissionInterests\Pages\ListAdmissionInterests;
use App\Filament\Resources\Admission\AdmissionInterests\Pages\ViewAdmissionInterest;
use App\Models\Admission\AdmissionInterest;
use BackedEnum;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only Filament resource in /admission for PMB staff to inspect and follow up prospective interest leads.
 */
class AdmissionInterestResource extends Resource
{
    protected static ?string $model = AdmissionInterest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.interests.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.interests.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.interests.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.interests.sections.lead'))
                ->columns(2)
                ->schema([
                    TextEntry::make('full_name')
                        ->label(__('admission.interests.fields.full_name')),
                    TextEntry::make('whatsapp_number')
                        ->label(__('admission.interests.fields.whatsapp_number')),
                    TextEntry::make('email')
                        ->label(__('admission.interests.fields.email'))
                        ->placeholder('-'),
                    TextEntry::make('birth_date')
                        ->label(__('admission.interests.fields.birth_date'))
                        ->date('d M Y')
                        ->placeholder('-'),
                    TextEntry::make('school_origin')
                        ->label(__('admission.interests.fields.school_origin')),
                    TextEntry::make('degree_level')
                        ->label(__('admission.interests.fields.degree_level'))
                        ->badge(),
                    TextEntry::make('planned_entry_year')
                        ->label(__('admission.interests.fields.planned_entry_year')),
                    IconEntry::make('consent_given')
                        ->label(__('admission.interests.fields.consent_given'))
                        ->boolean(),
                    IconEntry::make('is_contacted')
                        ->label(__('admission.interests.fields.is_contacted'))
                        ->boolean(),
                    TextEntry::make('contacted_at')
                        ->label(__('admission.interests.fields.contacted_at'))
                        ->dateTime('d M Y H:i')
                        ->placeholder('-'),
                ]),
            Section::make(__('admission.interests.sections.preferences'))
                ->columns(2)
                ->schema([
                    TextEntry::make('track.name')
                        ->label(__('admission.interests.fields.track')),
                    TextEntry::make('created_at')
                        ->label(__('admission.interests.fields.created_at'))
                        ->dateTime('d M Y H:i'),
                    TextEntry::make('firstStudyProgram.name')
                        ->label(__('admission.interests.fields.first_study_program'))
                        ->placeholder('-'),
                    TextEntry::make('secondStudyProgram.name')
                        ->label(__('admission.interests.fields.second_study_program'))
                        ->placeholder('-'),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('full_name')
                    ->label(__('admission.interests.fields.full_name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('whatsapp_number')
                    ->label(__('admission.interests.fields.whatsapp_number'))
                    ->searchable(),
                TextColumn::make('track.name')
                    ->label(__('admission.interests.fields.track'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('degree_level')
                    ->label(__('admission.interests.fields.degree_level'))
                    ->badge(),
                TextColumn::make('planned_entry_year')
                    ->label(__('admission.interests.fields.planned_entry_year'))
                    ->sortable(),
                TextColumn::make('firstStudyProgram.name')
                    ->label(__('admission.interests.fields.first_study_program'))
                    ->placeholder('-'),
                IconColumn::make('consent_given')
                    ->label(__('admission.interests.fields.consent_given'))
                    ->boolean(),
                IconColumn::make('is_contacted')
                    ->label(__('admission.interests.fields.is_contacted'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->label(__('admission.interests.fields.created_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('admission_track_id')
                    ->label(__('admission.interests.fields.track'))
                    ->relationship('track', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAdmissionInterests::route('/'),
            'view' => ViewAdmissionInterest::route('/{record}'),
        ];
    }
}
