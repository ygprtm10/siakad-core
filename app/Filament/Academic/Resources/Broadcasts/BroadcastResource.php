<?php

namespace App\Filament\Academic\Resources\Broadcasts;

use App\Filament\Academic\Resources\Broadcasts\Pages\CreateBroadcast;
use App\Filament\Academic\Resources\Broadcasts\Pages\EditBroadcast;
use App\Filament\Academic\Resources\Broadcasts\Pages\ListBroadcasts;
use App\Models\Academic\Broadcast;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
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
 *
 * TODO (Deferred View Page):
 * Add read-only ViewBroadcast page (`/{record}`) and table ViewAction button in the next prompt.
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
                // TODO (Deferred View Page): Add ViewAction linking to ViewBroadcast in the next prompt.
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
            'edit' => EditBroadcast::route('/{record}/edit'),
        ];
    }
}
