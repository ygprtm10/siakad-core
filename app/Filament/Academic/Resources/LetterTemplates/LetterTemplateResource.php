<?php

namespace App\Filament\Academic\Resources\LetterTemplates;

use App\Filament\Academic\Resources\LetterTemplates\Pages\CreateLetterTemplate;
use App\Filament\Academic\Resources\LetterTemplates\Pages\EditLetterTemplate;
use App\Filament\Academic\Resources\LetterTemplates\Pages\ListLetterTemplates;
use App\Filament\Academic\Resources\LetterTemplates\Pages\ViewLetterTemplate;
use App\Filament\Academic\Resources\LetterTemplates\RelationManagers\NumberingsRelationManager;
use App\Livewire\Academic\LetterTemplatePreviewPanel;
use App\Models\Academic\LetterTemplate;
use App\Services\Academic\LetterTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn as InfolistTableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Native Filament 5 Resource for SIM Akademik Setting > Setting Persuratan (list-templatesurat)
 * managing .docx correspondence templates, grouped variable catalogs, date-effective numbering
 * rules, and live variable/DomPDF previews.
 */
class LetterTemplateResource extends Resource
{
    protected static ?string $model = LetterTemplate::class;

    protected static ?string $slug = 'list-templatesurat';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentDuplicate;

    protected static ?int $navigationSort = 5;

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * Per-request memoized work unit label map to prevent N+1 queries in table rendering.
     *
     * @var array<string, string>|null
     */
    private static ?array $unitLabelCache = null;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.letter_templates.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.letter_templates.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.letter_templates.plural_label');
    }

    /**
     * Eager-load source template and numbering rules for list and detail screens.
     *
     * @return Builder<LetterTemplate>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with([
            'copiedFrom',
            'numberings',
        ]);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Callout::make(__('academic.letter_templates.callout.warning_heading'))
                    ->warning()
                    ->description(__('academic.letter_templates.callout.warning_description'))
                    ->columnSpanFull(),

                // On Create, display vertical tabs with Setting Template Surat + save-first notice for Penomoran Surat.
                Tabs::make('letter_template_create_tabs')
                    ->vertical()
                    ->visibleOn('create')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make(__('academic.letter_templates.tabs.template_setting'))
                            ->icon(Heroicon::OutlinedDocumentText)
                            ->schema([
                                self::makeTemplateFieldsSection(),
                                self::makeVariableCatalogSection(),
                            ]),
                        Tab::make(__('academic.letter_templates.tabs.numbering_setting'))
                            ->icon(Heroicon::OutlinedHashtag)
                            ->schema([
                                Callout::make(__('academic.letter_templates.numbering.save_first_heading'))
                                    ->info()
                                    ->description(__('academic.letter_templates.numbering.save_first_description')),
                            ]),
                    ]),

                // On Edit, EditLetterTemplate combines content tab with NumberingsRelationManager directly.
                Section::make()
                    ->contained(false)
                    ->visibleOn('edit')
                    ->schema([
                        self::makeTemplateFieldsSection(),
                        self::makeVariableCatalogSection(),
                    ]),
            ]);
    }

    /**
     * Build a fresh template fields Section instance so create and edit layouts never share object references.
     */
    private static function makeTemplateFieldsSection(): Section
    {
        return Section::make(__('academic.letter_templates.sections.template_setting'))
            ->icon(Heroicon::OutlinedDocumentText)
            ->columns(2)
            ->schema([
                Select::make('module')
                    ->label(__('academic.letter_templates.fields.module'))
                    ->options(static fn (): array => LetterTemplate::moduleOptions())
                    ->default(LetterTemplate::MODULE_SIAKAD)
                    ->native(false)
                    ->required(),

                Select::make('page_file')
                    ->label(__('academic.letter_templates.fields.page_file'))
                    ->options(static fn (): array => LetterTemplate::pageFileOptions())
                    ->placeholder(__('academic.letter_templates.placeholders.page_file'))
                    ->native(false)
                    ->required(),

                Select::make('unit_key')
                    ->label(__('academic.letter_templates.fields.unit_key'))
                    ->options(static fn (): array => app(LetterTemplateService::class)->getUnitOptions())
                    ->placeholder(__('academic.letter_templates.placeholders.unit_key'))
                    ->searchable()
                    ->native(false)
                    ->required(),

                TextInput::make('name')
                    ->label(__('academic.letter_templates.fields.name'))
                    ->placeholder(__('academic.letter_templates.placeholders.name'))
                    ->required()
                    ->maxLength(180)
                    ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),

                FileUpload::make('file_path')
                    ->label(__('academic.letter_templates.fields.file_path'))
                    ->helperText(__('academic.letter_templates.helpers.file_path'))
                    ->disk('local')
                    ->directory('letter-templates')
                    ->acceptedFileTypes([
                        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                    ])
                    ->maxSize(205)
                    ->storeFileNamesIn('original_filename')
                    ->downloadable()
                    ->openable(false)
                    ->required(static fn (string $operation): bool => $operation === 'create')
                    ->columnSpanFull(),

                Textarea::make('description')
                    ->label(__('academic.letter_templates.fields.description'))
                    ->rows(2)
                    ->nullable()
                    ->columnSpanFull()
                    ->dehydrateStateUsing(static fn (?string $state): ?string => filled($state) ? trim((string) $state) : null),

                Toggle::make('is_active')
                    ->label(__('academic.letter_templates.fields.is_active'))
                    ->helperText(__('academic.letter_templates.helpers.is_active'))
                    ->default(false),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make(__('academic.letter_templates.sections.template_setting'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('module')
                            ->label(__('academic.letter_templates.fields.module'))
                            ->formatStateUsing(static fn (?string $state): string => LetterTemplate::moduleOptions()[$state ?? ''] ?? (string) $state),

                        TextEntry::make('page_file')
                            ->label(__('academic.letter_templates.fields.page_file'))
                            ->formatStateUsing(static fn (?string $state): string => LetterTemplate::pageFileOptions()[$state ?? ''] ?? (string) $state),

                        TextEntry::make('unit_label')
                            ->label(__('academic.letter_templates.fields.unit_key'))
                            ->state(static fn (LetterTemplate $record): string => app(LetterTemplateService::class)->resolveUnitLabel(
                                (string) $record->unit_type,
                                (int) $record->unit_id,
                            )),

                        TextEntry::make('name')
                            ->label(__('academic.letter_templates.fields.name'))
                            ->weight(FontWeight::SemiBold),

                        TextEntry::make('original_filename')
                            ->label(__('academic.letter_templates.fields.file_path'))
                            ->state(static function (LetterTemplate $record): string {
                                if (filled($record->original_filename)) {
                                    return (string) $record->original_filename;
                                }

                                if (filled($record->file_path)) {
                                    return basename((string) $record->file_path);
                                }

                                return __('academic.letter_templates.preview.no_file_badge');
                            })
                            ->url(static function (LetterTemplate $record): ?string {
                                $stored = app(LetterTemplateService::class)->resolveStoredFile($record);

                                return $stored !== null
                                    ? route('academic.letter-templates.download', ['letterTemplate' => $record->getKey()])
                                    : null;
                            })
                            ->color(static fn (LetterTemplate $record): string => app(LetterTemplateService::class)->resolveStoredFile($record) !== null ? 'primary' : 'gray')
                            ->icon(static fn (LetterTemplate $record): Heroicon => app(LetterTemplateService::class)->resolveStoredFile($record) !== null
                                ? Heroicon::OutlinedArrowDownTray
                                : Heroicon::OutlinedDocument),

                        IconEntry::make('is_active')
                            ->label(__('academic.letter_templates.fields.is_active'))
                            ->boolean(),

                        TextEntry::make('description')
                            ->label(__('academic.letter_templates.fields.description'))
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Livewire::make(
                    LetterTemplatePreviewPanel::class,
                    static fn (LetterTemplate $record): array => ['letterTemplateId' => (int) $record->getKey()],
                )->key(static fn (LetterTemplate $record): string => 'letter-template-preview-'.$record->getKey()),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('module')
                    ->label(__('academic.letter_templates.columns.module'))
                    ->searchable()
                    ->sortable(),

                TextColumn::make('page_file')
                    ->label(__('academic.letter_templates.columns.page_file'))
                    ->formatStateUsing(static fn (?string $state): string => LetterTemplate::pageFileOptions()[$state ?? ''] ?? (string) $state)
                    ->sortable(),

                TextColumn::make('name')
                    ->label(__('academic.letter_templates.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('unit_label')
                    ->label(__('academic.letter_templates.columns.unit_key'))
                    ->getStateUsing(static fn (LetterTemplate $record): string => self::resolveMemoizedUnitLabel(
                        (string) $record->unit_type,
                        (int) $record->unit_id,
                    ))
                    ->wrap(),

                TextColumn::make('copied_from_display')
                    ->label(__('academic.letter_templates.columns.copied_from'))
                    ->getStateUsing(static function (LetterTemplate $record): ?string {
                        $source = $record->copiedFrom;

                        if (! $source instanceof LetterTemplate) {
                            return null;
                        }

                        $sourceUnit = self::resolveMemoizedUnitLabel(
                            (string) $source->unit_type,
                            (int) $source->unit_id,
                        );

                        return sprintf('%s - %s', $source->name, $sourceUnit);
                    })
                    ->badge()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedDocumentDuplicate)
                    ->wrap(),

                IconColumn::make('is_active')
                    ->label(__('academic.letter_templates.columns.is_active'))
                    ->boolean()
                    ->alignCenter()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('page_file')
                    ->label(__('academic.letter_templates.filters.page_file'))
                    ->options(static fn (): array => LetterTemplate::pageFileOptions())
                    ->placeholder(__('academic.letter_templates.placeholders.filter_page_file'))
                    ->native(false),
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
            ]);
    }

    public static function getRelations(): array
    {
        return [
            NumberingsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLetterTemplates::route('/'),
            'create' => CreateLetterTemplate::route('/create'),
            'view' => ViewLetterTemplate::route('/{record}'),
            'edit' => EditLetterTemplate::route('/{record}/edit'),
        ];
    }

    /**
     * Build the reusable "Lihat Panduan" header action modal summarizing .docx variables and numbering priority.
     */
    public static function makeGuideAction(): Action
    {
        return Action::make('viewGuide')
            ->label(__('academic.letter_templates.actions.view_guide'))
            ->icon(Heroicon::OutlinedBookOpen)
            ->color('primary')
            ->modalHeading(__('academic.letter_templates.guide.modal_heading'))
            ->modalSubmitAction(false)
            ->modalCancelActionLabel(__('academic.letter_templates.actions.close'))
            ->schema([
                Callout::make(__('academic.letter_templates.guide.docx_heading'))
                    ->info()
                    ->description(__('academic.letter_templates.guide.docx_description')),
                Section::make(__('academic.letter_templates.guide.numbering_heading'))
                    ->compact()
                    ->schema([
                        TextEntry::make('guide_auto')
                            ->hiddenLabel()
                            ->state('• '.__('academic.letter_templates.numbering.notes.auto')),
                        TextEntry::make('guide_manual')
                            ->hiddenLabel()
                            ->state('• '.__('academic.letter_templates.numbering.notes.manual')),
                        TextEntry::make('guide_format')
                            ->hiddenLabel()
                            ->state('• '.__('academic.letter_templates.numbering.notes.format')),
                        TextEntry::make('guide_last_sequence')
                            ->hiddenLabel()
                            ->state('• '.__('academic.letter_templates.numbering.notes.last_sequence')),
                        TextEntry::make('guide_priority')
                            ->hiddenLabel()
                            ->state('• '.__('academic.letter_templates.numbering.notes.priority')),
                    ]),
            ]);
    }

    /**
     * Guard deletion when other letter templates reference this record as their copy source.
     */
    public static function handleSingleDelete(LetterTemplate $record): bool
    {
        if ($record->copies()->exists()) {
            Notification::make()
                ->warning()
                ->title(__('academic.letter_templates.notifications.cannot_delete_copied', [
                    'name' => $record->name,
                ]))
                ->send();

            return false;
        }

        $name = (string) $record->name;
        $record->delete();

        Notification::make()
            ->success()
            ->title(__('academic.letter_templates.notifications.deleted', [
                'name' => $name,
            ]))
            ->send();

        return true;
    }

    /**
     * Build the collapsible native Filament 5 Daftar Variabel section with copyable token tables.
     */
    private static function makeVariableCatalogSection(): Section
    {
        $catalog = app(LetterTemplateService::class)->getVariableCatalog();
        $tabs = [];

        foreach ($catalog['groups'] as $group) {
            $tabs[] = Tab::make($group['title'])
                ->schema([
                    RepeatableEntry::make('var_group_'.$group['key'])
                        ->hiddenLabel()
                        ->state($group['variables'])
                        ->table([
                            InfolistTableColumn::make(__('academic.letter_templates.variables.columns.variable'))
                                ->width('18rem'),
                            InfolistTableColumn::make(__('academic.letter_templates.variables.columns.description')),
                        ])
                        ->schema([
                            TextEntry::make('token')
                                ->hiddenLabel()
                                ->badge()
                                ->color('info')
                                ->fontFamily(FontFamily::Mono)
                                ->copyable(),
                            TextEntry::make('description')
                                ->hiddenLabel(),
                        ]),
                ]);
        }

        $officialColumns = [
            InfolistTableColumn::make(__('academic.letter_templates.variables.columns.official'))
                ->width('11rem'),
        ];
        $officialSchema = [
            TextEntry::make('role_label')
                ->hiddenLabel()
                ->weight(FontWeight::SemiBold),
        ];

        foreach ($catalog['officials']['columns'] as $column) {
            $officialColumns[] = InfolistTableColumn::make($column['label']);
            $officialSchema[] = TextEntry::make('tokens.'.$column['key'])
                ->hiddenLabel()
                ->badge()
                ->color('gray')
                ->fontFamily(FontFamily::Mono)
                ->copyable();
        }

        $tabs[] = Tab::make($catalog['officials']['title'])
            ->schema([
                RepeatableEntry::make('var_group_officials')
                    ->hiddenLabel()
                    ->state($catalog['officials']['rows'])
                    ->table($officialColumns)
                    ->schema($officialSchema),
            ]);

        return Section::make(__('academic.letter_templates.sections.variable_catalog'))
            ->description(__('academic.letter_templates.sections.variable_catalog_description'))
            ->icon(Heroicon::OutlinedCodeBracket)
            ->collapsible()
            ->schema([
                Tabs::make('letter_template_variable_catalog_tabs')
                    ->contained(false)
                    ->tabs($tabs),
            ]);
    }

    /**
     * Resolve a work unit label using the per-request memoized label map.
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
