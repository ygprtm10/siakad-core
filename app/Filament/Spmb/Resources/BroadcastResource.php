<?php

namespace App\Filament\Spmb\Resources;

use App\Enums\AdmissionBroadcastStatus;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\CreateBroadcast;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\ListBroadcasts;
use App\Filament\Spmb\Resources\BroadcastResource\Pages\ViewBroadcast;
use App\Models\Admission\AdmissionBroadcast;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 Resource for SPMB Broadcast campaigns under Referensi -> Broadcast.
 */
class BroadcastResource extends Resource
{
    protected static ?string $model = AdmissionBroadcast::class;

    protected static ?string $slug = 'broadcasts';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.reference');
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.broadcasts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.broadcasts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.broadcasts.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.broadcasts.sections.content'))
                ->columnSpanFull()
                ->schema([
                    TextInput::make('title')
                        ->label(__('spmb.broadcasts.fields.title'))
                        ->required()
                        ->maxLength(255),
                    Textarea::make('body')
                        ->label(__('spmb.broadcasts.fields.body'))
                        ->rows(8)
                        ->required(),
                ]),

            Section::make(__('spmb.broadcasts.sections.delivery'))
                ->columnSpanFull()
                ->schema([
                    Checkbox::make('send_email')
                        ->label(__('spmb.broadcasts.fields.send_email'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->recordUrl(static fn (AdmissionBroadcast $record): string => static::getUrl('view', ['record' => $record]))
            ->columns([
                TextColumn::make('title')
                    ->label(__('spmb.broadcasts.columns.title'))
                    ->weight(FontWeight::SemiBold)
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total_recipients')
                    ->label(__('spmb.broadcasts.columns.total_recipients'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('status')
                    ->label(__('spmb.broadcasts.columns.status'))
                    ->badge()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label(__('spmb.broadcasts.filters.status'))
                    ->placeholder(__('spmb.broadcasts.filters.all_statuses'))
                    ->options([
                        AdmissionBroadcastStatus::InProgress->value => __('spmb.broadcasts.filters.in_progress'),
                        AdmissionBroadcastStatus::Completed->value => __('spmb.broadcasts.filters.completed'),
                    ]),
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
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBroadcasts::route('/'),
            'create' => CreateBroadcast::route('/create'),
            'view' => ViewBroadcast::route('/{record}'),
        ];
    }
}
