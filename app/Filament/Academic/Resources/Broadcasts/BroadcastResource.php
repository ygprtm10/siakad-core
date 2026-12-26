<?php

namespace App\Filament\Academic\Resources\Broadcasts;

use App\Filament\Academic\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Academic\Resources\Broadcasts\Pages\EditBroadcast;
use App\Filament\Academic\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Filament\Academic\Resources\Broadcasts\Pages\ViewBroadcast;
use App\Models\Academic\Broadcast;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Native Filament 5 Resource for SIM Akademik (/academic) Portal > Broadcast
 * (SEVIMA list-broadcast / data-broadcast).
 */
class BroadcastResource extends Resource
{
    protected static ?string $model = Broadcast::class;

    protected static ?string $slug = 'list-broadcast';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPaperAirplane;

    protected static ?int $navigationSort = 7;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.broadcasts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.broadcasts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.broadcasts.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.broadcasts.sections.detail'))
                    ->icon(Heroicon::OutlinedPaperAirplane)
                    ->columns(1)
                    ->schema([
                        TextInput::make('title')
                            ->label(__('academic.broadcasts.fields.title'))
                            ->required()
                            ->maxLength(255)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),

                        Textarea::make('content')
                            ->label(__('academic.broadcasts.fields.content'))
                            ->rows(8)
                            ->nullable(),
                    ]),

                Section::make(__('academic.broadcasts.sections.delivery'))
                    ->columns(1)
                    ->schema([
                        Checkbox::make('send_email')
                            ->label(__('academic.broadcasts.fields.send_email'))
                            ->helperText(__('academic.broadcasts.helpers.send_email'))
                            ->default(false),

                        CheckboxList::make('recipient_roles')
                            ->label(__('academic.broadcasts.fields.recipient_roles'))
                            ->options(static fn (): array => Broadcast::recipientRoleOptions())
                            ->columns(3)
                            ->helperText(__('academic.broadcasts.helpers.recipient_roles'))
                            ->default([]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        $labels = __('academic.broadcasts');
        $extra = __('academic.portal_details');

        return $schema->components([
            Section::make($labels['sections']['detail'])->columns(2)->schema([
                TextEntry::make('title')->label($labels['fields']['title'])->placeholder('-'),
                TextEntry::make('creator.name')->label($extra['creator'])->placeholder('-'),
                TextEntry::make('content')->label($labels['fields']['content'])->placeholder('-')->html()->columnSpanFull(),
            ]),
            Section::make($labels['sections']['delivery'])->columns(2)->schema([
                TextEntry::make('recipient_roles')->label($labels['fields']['recipient_roles'])->placeholder('-')->badge()->formatStateUsing(fn ($state) => Broadcast::recipientRoleOptions()[$state] ?? $state),
                TextEntry::make('total_recipients')->label($labels['columns']['total_recipients'])->placeholder('-'),
                TextEntry::make('send_email')->label($labels['fields']['send_email'])->placeholder('-')->formatStateUsing(fn ($state) => $state ? $extra['yes'] : $extra['no']),
                TextEntry::make('status')->label($labels['columns']['status'])->placeholder('-')->badge()->formatStateUsing(fn ($state) => Broadcast::statusOptions()[$state] ?? $state)->color(fn ($state) => Broadcast::statusColor($state)),
                TextEntry::make('sent_at')->label($extra['sent_at'])->placeholder('-')->dateTime(),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->emptyStateHeading(__('academic.broadcasts.empty'))
            ->columns([
                TextColumn::make('title')
                    ->label(__('academic.broadcasts.columns.title'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('total_recipients')
                    ->label(__('academic.broadcasts.columns.total_recipients'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),

                TextColumn::make('status')
                    ->label(__('academic.broadcasts.columns.status'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => Broadcast::statusOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => Broadcast::statusColor($state))
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()->button()->hiddenLabel()->size('sm')->color('info')
                    ->icon(Heroicon::OutlinedEye)->tooltip(__('academic.broadcasts.titles.detail')),
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->color('warning'),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->color('danger'),
            ])
            ->toolbarActions([
                DeleteBulkAction::make()
                    ->label(__('academic.broadcasts.actions.delete'))
                    ->color('danger'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBroadcasts::route('/'),
            'create' => CreateBroadcast::route('/create'),
            'view' => ViewBroadcast::route('/{record}'),
            'edit' => EditBroadcast::route('/{record}/edit'),
        ];
    }
}
