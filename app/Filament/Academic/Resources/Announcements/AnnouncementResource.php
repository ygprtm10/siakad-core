<?php

namespace App\Filament\Academic\Resources\Announcements;

use App\Filament\Academic\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Academic\Resources\Announcements\Pages\EditAnnouncement;
use App\Filament\Academic\Resources\Announcements\Pages\ListAnnouncements;
use App\Filament\Academic\Resources\Announcements\Pages\ViewAnnouncement;
use App\Models\Academic\Announcement;
use App\Models\Academic\AnnouncementRecipient;
use App\Services\Academic\LetterTemplateService;
use App\Services\Academic\UniversityProfileSyncService;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Native Filament 5 Resource for SIM Akademik (/academic) Portal > Pengumuman
 * (SEVIMA list-berita / data-berita) supporting rich-text content, public-disk
 * banner image & PDF attachments, dynamic work-unit selection, active/priority flags,
 * and multi-role audience recipients.
 */
class AnnouncementResource extends Resource
{
    protected static ?string $model = Announcement::class;

    protected static ?string $slug = 'list-berita';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'title';

    /**
     * Per-request memoized work-unit label map to prevent N+1 queries during table rendering.
     *
     * @var array<string, string>|null
     */
    private static ?array $unitLabelCache = null;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.portal');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.announcements.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.announcements.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.announcements.plural_label');
    }

    /**
     * Eager-load author and recipient roles for list and detail screens.
     *
     * @return Builder<Announcement>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'author',
            'recipients',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.announcements.sections.detail'))
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->columns(1)
                    ->schema([
                        FileUpload::make('image_path')
                            ->label(__('academic.announcements.fields.image_path'))
                            ->disk('public')
                            ->directory('announcement-images')
                            ->visibility('public')
                            ->image()
                            ->acceptedFileTypes(['image/jpeg'])
                            ->maxSize(5120)
                            ->storeFileNamesIn('image_original_filename')
                            ->helperText(__('academic.announcements.helpers.image_path'))
                            ->nullable(),

                        Select::make('unit_key')
                            ->label(__('academic.announcements.fields.unit'))
                            ->options(static fn (): array => app(LetterTemplateService::class)->getUnitOptions())
                            ->default(static fn (): ?string => self::resolveDefaultUnitKey())
                            ->placeholder(__('academic.announcements.placeholders.unit'))
                            ->searchable()
                            ->native(false)
                            ->required(),

                        TextInput::make('title')
                            ->label(__('academic.announcements.fields.title'))
                            ->required()
                            ->maxLength(255)
                            ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),

                        RichEditor::make('content')
                            ->label(__('academic.announcements.fields.content'))
                            ->toolbarButtons([
                                ['h2', 'h3', 'paragraph'],
                                ['bold', 'italic', 'underline'],
                                ['bulletList', 'orderedList', 'blockquote'],
                                ['link'],
                                ['undo', 'redo'],
                            ])
                            ->nullable(),

                        FileUpload::make('file_path')
                            ->label(__('academic.announcements.fields.file_path'))
                            ->disk('public')
                            ->directory('announcement-files')
                            ->visibility('public')
                            ->acceptedFileTypes(['application/pdf'])
                            ->maxSize(5120)
                            ->storeFileNamesIn('file_original_filename')
                            ->helperText(__('academic.announcements.helpers.file_path'))
                            ->downloadable()
                            ->openable()
                            ->nullable(),

                        Checkbox::make('is_active')
                            ->label(__('academic.announcements.fields.is_active'))
                            ->default(true),

                        Checkbox::make('is_priority')
                            ->label(__('academic.announcements.fields.is_priority_checkbox'))
                            ->default(false),

                        Repeater::make('recipients')
                            ->label(__('academic.announcements.fields.recipients'))
                            ->relationship('recipients')
                            ->addActionLabel(__('academic.announcements.actions.add_recipient'))
                            ->defaultItems(0)
                            ->reorderable(false)
                            ->columns(1)
                            ->schema([
                                Select::make('recipient_role')
                                    ->hiddenLabel()
                                    ->options(static fn (): array => AnnouncementRecipient::roleOptions())
                                    ->placeholder(__('academic.announcements.placeholders.recipient'))
                                    ->native(false)
                                    ->distinct()
                                    ->required(),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make()
                    ->contained(true)
                    ->visible(static fn (Announcement $record): bool => filled($record->image_url))
                    ->schema([
                        ImageEntry::make('image_url')
                            ->hiddenLabel()
                            ->state(static fn (Announcement $record): ?string => $record->image_url)
                            ->imageWidth('100%')
                            ->extraImgAttributes([
                                'style' => 'width: 100%; max-height: 22rem; object-fit: cover; border-radius: 0.5rem; display: block;',
                            ]),
                    ]),

                Section::make(__('academic.announcements.sections.detail'))
                    ->icon(Heroicon::OutlinedMegaphone)
                    ->columns(1)
                    ->schema([
                        TextEntry::make('image_display_name')
                            ->label(__('academic.announcements.fields.image_path'))
                            ->state(static fn (Announcement $record): string => $record->image_display_name ?? '-'),

                        TextEntry::make('unit_label')
                            ->label(__('academic.announcements.fields.unit'))
                            ->state(static fn (Announcement $record): string => $record->unit_label),

                        TextEntry::make('title')
                            ->label(__('academic.announcements.fields.title'))
                            ->weight(FontWeight::SemiBold),

                        TextEntry::make('content')
                            ->label(__('academic.announcements.fields.content'))
                            ->html()
                            ->placeholder('-'),

                        TextEntry::make('file_display_name')
                            ->label(__('academic.announcements.fields.file_path'))
                            ->state(static fn (Announcement $record): string => $record->file_display_name ?? '-')
                            ->url(static fn (Announcement $record): ?string => $record->file_url)
                            ->openUrlInNewTab()
                            ->color(static fn (Announcement $record): string => filled($record->file_url) ? 'primary' : 'gray')
                            ->icon(static fn (Announcement $record): ?Heroicon => filled($record->file_url)
                                ? Heroicon::OutlinedArrowDownTray
                                : null),

                        TextEntry::make('is_active')
                            ->label(__('academic.announcements.fields.is_active'))
                            ->state(static fn (Announcement $record): string => $record->is_active
                                ? __('academic.announcements.status_labels.active')
                                : __('academic.announcements.status_labels.inactive'))
                            ->icon(static fn (Announcement $record): Heroicon => $record->is_active
                                ? Heroicon::OutlinedCheckCircle
                                : Heroicon::OutlinedXCircle)
                            ->iconColor(static fn (Announcement $record): string => $record->is_active ? 'success' : 'danger')
                            ->color(static fn (Announcement $record): string => $record->is_active ? 'success' : 'danger'),

                        TextEntry::make('is_priority')
                            ->label(__('academic.announcements.fields.is_priority'))
                            ->state(static fn (): string => __('academic.announcements.status_labels.priority_note'))
                            ->icon(static fn (Announcement $record): Heroicon => $record->is_priority
                                ? Heroicon::OutlinedCheckCircle
                                : Heroicon::OutlinedXCircle)
                            ->iconColor(static fn (Announcement $record): string => $record->is_priority ? 'success' : 'danger')
                            ->color(static fn (Announcement $record): string => $record->is_priority ? 'success' : 'danger'),

                        TextEntry::make('recipient_labels')
                            ->label(__('academic.announcements.fields.recipients'))
                            ->state(static function (Announcement $record): array|string {
                                $labels = $record->recipients
                                    ->map(static fn (AnnouncementRecipient $recipient): string => $recipient->role_label)
                                    ->filter(static fn (string $label): bool => $label !== '')
                                    ->values()
                                    ->all();

                                return $labels !== [] ? $labels : '-';
                            })
                            ->badge(static fn (Announcement $record): bool => $record->recipients->isNotEmpty())
                            ->color('info'),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort(
                static fn (Builder $query, string $direction): Builder => $query
                    ->orderByDesc('is_priority')
                    ->orderByDesc('published_at')
                    ->orderByDesc('id'),
            )
            ->columns([
                TextColumn::make('published_at')
                    ->label(__('academic.announcements.columns.published_at'))
                    ->formatStateUsing(static fn (Announcement $record): string => Announcement::formatDisplayDateTime($record->published_at))
                    ->sortable(),

                TextColumn::make('author_display')
                    ->label(__('academic.announcements.columns.author'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit_label')
                    ->label(__('academic.announcements.columns.unit'))
                    ->getStateUsing(static fn (Announcement $record): string => self::resolveMemoizedUnitLabel(
                        (string) $record->unit_type,
                        (int) $record->unit_id,
                    ))
                    ->wrap(),

                TextColumn::make('title')
                    ->label(__('academic.announcements.columns.title'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                IconColumn::make('is_active')
                    ->label(__('academic.announcements.columns.is_active'))
                    ->boolean()
                    ->alignCenter(),

                IconColumn::make('is_priority')
                    ->label(__('academic.announcements.columns.is_priority'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->filters([
                SelectFilter::make('status_filter')
                    ->label(__('academic.announcements.filters.status'))
                    ->placeholder(__('academic.announcements.placeholders.all_status'))
                    ->options([
                        'active' => __('academic.announcements.status_options.active'),
                        'priority' => __('academic.announcements.status_options.priority'),
                        'active_priority' => __('academic.announcements.status_options.active_priority'),
                    ])
                    ->native(false)
                    ->query(static function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'active' => $query->where('is_active', true),
                            'priority' => $query->where('is_priority', true),
                            'active_priority' => $query->where('is_active', true)->where('is_priority', true),
                            default => $query,
                        };
                    }),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->color('info'),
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
                    ->label(__('academic.announcements.actions.delete'))
                    ->color('danger'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAnnouncements::route('/'),
            'create' => CreateAnnouncement::route('/create'),
            'view' => ViewAnnouncement::route('/{record}'),
            'edit' => EditAnnouncement::route('/{record}/edit'),
        ];
    }

    /**
     * Resolve the default composite unit key pointing to the University profile row.
     */
    public static function resolveDefaultUnitKey(): ?string
    {
        $university = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();

        return LetterTemplateService::buildUnitKey(
            Announcement::UNIT_TYPE_UNIVERSITY,
            (int) $university->getKey(),
        );
    }

    /**
     * Resolve a work-unit label using the per-request memoized label map.
     */
    private static function resolveMemoizedUnitLabel(string $unitType, int $unitId): string
    {
        if (self::$unitLabelCache === null) {
            self::$unitLabelCache = app(LetterTemplateService::class)->buildUnitLabelMap();
        }

        $key = LetterTemplateService::buildUnitKey($unitType, $unitId);

        return self::$unitLabelCache[$key] ?? app(LetterTemplateService::class)->resolveUnitLabel($unitType, $unitId);
    }
}
