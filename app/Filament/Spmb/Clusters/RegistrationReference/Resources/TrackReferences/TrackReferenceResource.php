<?php

namespace App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences;

use App\Filament\Spmb\Clusters\RegistrationReference\Resources\TrackReferences\Pages\ManageTrackReferences;
use App\Filament\Spmb\Clusters\RegistrationReferenceCluster;
use App\Models\Reference\RefAdmissionTrack;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * Modal-driven master reference resource for SPMB Admission Tracks (Jalur Pendaftaran)
 * with native Filament table grouping by Registration Type (Jenis Pendaftaran).
 */
class TrackReferenceResource extends Resource
{
    protected static ?string $cluster = RegistrationReferenceCluster::class;

    protected static ?string $model = RefAdmissionTrack::class;

    protected static ?string $slug = 'tracks';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMap;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_references.tracks.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.registration_references.tracks.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.registration_references.tracks.plural_label');
    }

    /**
     * Eager load registrationType to avoid N+1 queries during table rendering and grouping.
     *
     * @return Builder<RefAdmissionTrack>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('registrationType');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.registration_references.tracks.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefAdmissionTrack::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.registration_references.tracks.fields.name_input'))
                ->required()
                ->maxLength(100),
            Select::make('ref_registration_type_id')
                ->label(__('spmb.registration_references.tracks.fields.registration_type_input'))
                ->relationship('registrationType', 'name')
                ->searchable()
                ->preload()
                ->required()
                ->columnSpanFull(),
            Textarea::make('description')
                ->label(__('spmb.registration_references.tracks.fields.description'))
                ->maxLength(100)
                ->rows(2)
                ->columnSpanFull(),
            TextInput::make('track_group')
                ->label(__('spmb.registration_references.tracks.fields.track_group'))
                ->helperText(__('spmb.registration_references.tracks.helpers.track_group'))
                ->dehydrateStateUsing(static fn (?string $state): ?string => filled(trim((string) $state)) ? trim((string) $state) : null)
                ->maxLength(80)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->searchPlaceholder(__('spmb.registration_references.tracks.search_placeholder'))
            ->groups([
                Group::make('track_group')
                    ->label(__('spmb.registration_references.tracks.groups.track_group'))
                    ->getTitleFromRecordUsing(static fn (RefAdmissionTrack $record): string => filled($record->track_group)
                        ? (string) $record->track_group
                        : __('spmb.registration_references.tracks.groups.ungrouped'))
                    ->getDescriptionFromRecordUsing(static function (RefAdmissionTrack $record): string {
                        $count = RefAdmissionTrack::query()
                            ->when(
                                filled($record->track_group),
                                static fn (Builder $query): Builder => $query->where('track_group', $record->track_group),
                                static fn (Builder $query): Builder => $query->where(static function (Builder $sub): void {
                                    $sub->whereNull('track_group')->orWhere('track_group', '');
                                }),
                            )
                            ->count();

                        return __('spmb.registration_references.tracks.groups.track_count', ['count' => $count]);
                    })
                    ->collapsible(),
                Group::make('registrationType.name')
                    ->label(__('spmb.registration_references.tracks.fields.registration_type'))
                    ->getTitleFromRecordUsing(static fn (RefAdmissionTrack $record): string => $record->registrationType?->name ?? '-')
                    ->getDescriptionFromRecordUsing(static function (RefAdmissionTrack $record): string {
                        $count = RefAdmissionTrack::query()
                            ->where('ref_registration_type_id', $record->ref_registration_type_id)
                            ->count();

                        return __('spmb.registration_references.tracks.groups.track_count', ['count' => $count]);
                    })
                    ->collapsible(),
            ])
            ->defaultGroup('track_group')
            ->groupingSettingsInDropdownOnDesktop()
            ->groupRecordsTriggerAction(static fn (Action $action): Action => $action
                ->button()
                ->label(__('spmb.registration_references.actions.group')))
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.registration_references.tracks.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.registration_references.tracks.fields.name'))
                    ->description(static fn (RefAdmissionTrack $record): ?string => filled($record->track_group) ? $record->track_group : null)
                    ->searchable(['name', 'track_group'])
                    ->sortable(),
                TextColumn::make('registrationType.name')
                    ->label(__('spmb.registration_references.tracks.fields.registration_type'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('spmb.registration_references.tracks.fields.description'))
                    ->placeholder('-')
                    ->wrap()
                    ->searchable(),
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
                    BulkAction::make('assign_new_group')
                        ->label(__('spmb.registration_references.tracks.bulk_actions.new_group'))
                        ->icon(Heroicon::OutlinedFolderPlus)
                        ->modalHeading(__('spmb.registration_references.tracks.bulk_actions.new_group_heading'))
                        ->schema([
                            TextInput::make('track_group')
                                ->label(__('spmb.registration_references.tracks.bulk_actions.new_group_field'))
                                ->required()
                                ->maxLength(80),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records, array $data): void {
                            $groupName = trim((string) ($data['track_group'] ?? ''));

                            RefAdmissionTrack::query()
                                ->whereIn('id', $records->modelKeys())
                                ->update(['track_group' => $groupName !== '' ? $groupName : null]);

                            Notification::make()
                                ->title(__('spmb.registration_references.tracks.notifications.grouped', [
                                    'count' => $records->count(),
                                    'group' => $groupName,
                                ]))
                                ->success()
                                ->send();
                        }),
                    BulkAction::make('assign_existing_group')
                        ->label(__('spmb.registration_references.tracks.bulk_actions.existing_group'))
                        ->icon(Heroicon::OutlinedRectangleStack)
                        ->modalHeading(__('spmb.registration_references.tracks.bulk_actions.existing_group_heading'))
                        ->schema([
                            Select::make('track_group')
                                ->label(__('spmb.registration_references.tracks.bulk_actions.existing_group_field'))
                                ->options(static function (): array {
                                    $existingGroups = RefAdmissionTrack::query()
                                        ->whereNotNull('track_group')
                                        ->where('track_group', '!=', '')
                                        ->distinct()
                                        ->orderBy('track_group')
                                        ->pluck('track_group', 'track_group')
                                        ->all();

                                    return [
                                        '__none__' => __('spmb.registration_references.tracks.bulk_actions.clear_group_option'),
                                        ...$existingGroups,
                                    ];
                                })
                                ->searchable()
                                ->required(),
                        ])
                        ->deselectRecordsAfterCompletion()
                        ->action(static function (Collection $records, array $data): void {
                            $selected = (string) ($data['track_group'] ?? '__none__');
                            $groupValue = ($selected === '__none__' || trim($selected) === '') ? null : trim($selected);

                            RefAdmissionTrack::query()
                                ->whereIn('id', $records->modelKeys())
                                ->update(['track_group' => $groupValue]);

                            Notification::make()
                                ->title($groupValue === null
                                    ? __('spmb.registration_references.tracks.notifications.ungrouped', [
                                        'count' => $records->count(),
                                    ])
                                    : __('spmb.registration_references.tracks.notifications.grouped', [
                                        'count' => $records->count(),
                                        'group' => $groupValue,
                                    ]))
                                ->success()
                                ->send();
                        }),
                ])
                    ->label(__('spmb.registration_references.actions.group'))
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->color('primary'),
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTrackReferences::route('/'),
        ];
    }
}
