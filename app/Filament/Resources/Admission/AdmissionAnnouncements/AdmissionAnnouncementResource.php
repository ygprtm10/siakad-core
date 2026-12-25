<?php

namespace App\Filament\Resources\Admission\AdmissionAnnouncements;

use App\Filament\Resources\Admission\AdmissionAnnouncements\Pages\CreateAdmissionAnnouncement;
use App\Filament\Resources\Admission\AdmissionAnnouncements\Pages\EditAdmissionAnnouncement;
use App\Filament\Resources\Admission\AdmissionAnnouncements\Pages\ListAdmissionAnnouncements;
use App\Models\Admission\AdmissionAnnouncement;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/**
 * Filament 5 resource in /admission for managing dynamic PMB Information & News articles with RichEditor.
 */
class AdmissionAnnouncementResource extends Resource
{
    protected static ?string $model = AdmissionAnnouncement::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedNewspaper;

    protected static ?int $navigationSort = 6;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.announcements.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.announcements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.announcements.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.announcements.sections.article'))
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label(__('admission.announcements.fields.title'))
                        ->required()
                        ->maxLength(200)
                        ->live(onBlur: true)
                        ->afterStateUpdated(static function (?string $state, Set $set, string $operation): void {
                            if ($operation === 'create' && filled($state)) {
                                $set('slug', Str::slug($state));
                            }
                        })
                        ->columnSpanFull(),

                    TextInput::make('slug')
                        ->label(__('admission.announcements.fields.slug'))
                        ->required()
                        ->maxLength(200)
                        ->unique(ignoreRecord: true),

                    Select::make('category')
                        ->label(__('admission.announcements.fields.category'))
                        ->options([
                            'Information' => __('pmb.news.categories.information'),
                            'Announcement' => __('pmb.news.categories.announcement'),
                            'Scholarship' => __('pmb.news.categories.scholarship'),
                            'Schedule' => __('pmb.news.categories.schedule'),
                        ])
                        ->default('Information')
                        ->required(),

                    Textarea::make('excerpt')
                        ->label(__('admission.announcements.fields.excerpt'))
                        ->rows(3)
                        ->maxLength(500)
                        ->columnSpanFull(),

                    FileUpload::make('thumbnail_path')
                        ->label(__('admission.announcements.fields.thumbnail_path'))
                        ->image()
                        ->disk('public')
                        ->directory('announcements/thumbnails')
                        ->maxSize(2048)
                        ->nullable()
                        ->columnSpanFull(),

                    RichEditor::make('content')
                        ->label(__('admission.announcements.fields.content'))
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make(__('admission.announcements.sections.publishing'))
                ->columns(2)
                ->schema([
                    Toggle::make('is_published')
                        ->label(__('admission.announcements.fields.is_published'))
                        ->default(true),

                    DateTimePicker::make('published_at')
                        ->label(__('admission.announcements.fields.published_at'))
                        ->default(now()),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('published_at', 'desc')
            ->columns([
                ImageColumn::make('thumbnail_path')
                    ->label(__('admission.announcements.fields.thumbnail_path'))
                    ->disk('public')
                    ->square(),
                TextColumn::make('title')
                    ->label(__('admission.announcements.fields.title'))
                    ->searchable()
                    ->sortable()
                    ->limit(60),
                TextColumn::make('category')
                    ->label(__('admission.announcements.fields.category'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label(__('admission.announcements.fields.is_published'))
                    ->boolean()
                    ->sortable(),
                TextColumn::make('published_at')
                    ->label(__('admission.announcements.fields.published_at'))
                    ->dateTime('d M Y H:i')
                    ->sortable()
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('admission.announcements.fields.category'))
                    ->options([
                        'Information' => __('pmb.news.categories.information'),
                        'Announcement' => __('pmb.news.categories.announcement'),
                        'Scholarship' => __('pmb.news.categories.scholarship'),
                        'Schedule' => __('pmb.news.categories.schedule'),
                    ]),
                TernaryFilter::make('is_published')
                    ->label(__('admission.announcements.fields.is_published')),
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
            'index' => ListAdmissionAnnouncements::route('/'),
            'create' => CreateAdmissionAnnouncement::route('/create'),
            'edit' => EditAdmissionAnnouncement::route('/{record}/edit'),
        ];
    }
}
