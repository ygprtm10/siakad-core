<?php

namespace App\Filament\Academic\Resources\SkpiProgramSettings;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\CreateSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\EditSkpiProgramSetting;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\ListSkpiProgramSettings;
use App\Filament\Academic\Resources\SkpiProgramSettings\Pages\ViewSkpiProgramSetting;
use App\Models\StudentAffairs\SkpiProgramSetting;
use App\Models\User;
use App\Services\Academic\SkpiService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;

/**
 * 1st submenu under SIM Akademik Kemahasiswaan > SKPI:
 * Setting Informasi Prodi (slug: list-settingskpiprodi, sort: 1).
 *
 * Uses the locked $navigationParentItem nested sidebar pattern (NO Filament Cluster).
 */
class SkpiProgramSettingResource extends Resource
{
    protected static ?string $model = SkpiProgramSetting::class;

    protected static ?string $slug = 'list-settingskpiprodi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 1;

    /**
     * Standardized toolbar buttons for all SKPI RichEditor fields.
     *
     * @var list<string>
     */
    private const RICH_EDITOR_TOOLBAR = [
        'h2',
        'h3',
        'bold',
        'italic',
        'underline',
        'bulletList',
        'orderedList',
        'undo',
        'redo',
    ];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.kemahasiswaan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.kemahasiswaan.skpi';
    }

    public static function getNavigationLabel(): string
    {
        return __('skpi.program_settings.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('skpi.program_settings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('skpi.program_settings.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canView(Model $record): bool
    {
        return self::canViewAny();
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * @return Builder<SkpiProgramSetting>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with([
                'studyProgram.faculty',
                'furtherEducationLevel',
            ]);
    }

    /**
     * Build the native Filament 5 info Callout documenting Format Nomor SKPI placeholders.
     */
    public static function makeFormatInfoCallout(): Callout
    {
        $items = [
            ['code' => '{{nomor}}', 'desc' => __('skpi.program_settings.format_callout.nomor')],
            ['code' => '{{bulan_romawi}}', 'desc' => __('skpi.program_settings.format_callout.bulan_romawi')],
            ['code' => '{{bulan_biasa}}', 'desc' => __('skpi.program_settings.format_callout.bulan_biasa')],
            ['code' => '{{tahun}}', 'desc' => __('skpi.program_settings.format_callout.tahun')],
        ];

        $listHtml = '<ul style="margin: 0.35rem 0 0 1.25rem; padding: 0; list-style: disc;">';
        foreach ($items as $item) {
            $listHtml .= sprintf(
                '<li style="margin-bottom: 0.2rem;"><code>%s</code> : %s</li>',
                e($item['code']),
                e($item['desc']),
            );
        }
        $listHtml .= '</ul>';

        return Callout::make(__('skpi.program_settings.format_callout.heading'))
            ->info()
            ->icon(Heroicon::OutlinedInformationCircle)
            ->description(new HtmlString($listHtml));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::makeFormatInfoCallout(),

                Section::make(__('skpi.program_settings.sections.metadata'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                Select::make('study_program_id')
                                    ->label(__('skpi.program_settings.fields.study_program'))
                                    ->placeholder(__('skpi.program_settings.fields.study_program_placeholder'))
                                    ->options(static fn (): array => app(SkpiService::class)->getStudyProgramOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->live()
                                    ->afterStateHydrated(static function (Set $set, mixed $state): void {
                                        $set('education_level_display', app(SkpiService::class)->resolveProgramEducationLevelLabel($state));
                                    })
                                    ->afterStateUpdated(static function (Set $set, mixed $state): void {
                                        $set('education_level_display', app(SkpiService::class)->resolveProgramEducationLevelLabel($state));
                                    })
                                    ->unique(
                                        table: SkpiProgramSetting::class,
                                        column: 'study_program_id',
                                        ignoreRecord: true,
                                    )
                                    ->required(),

                                TextInput::make('education_level_display')
                                    ->label(__('skpi.program_settings.fields.education_level'))
                                    ->disabled()
                                    ->dehydrated(false)
                                    ->required(),

                                Select::make('further_education_level_id')
                                    ->label(__('skpi.program_settings.fields.further_education_level'))
                                    ->placeholder(__('skpi.program_settings.fields.further_education_level_placeholder'))
                                    ->options(static fn (): array => app(SkpiService::class)->getEducationLevelOptions())
                                    ->searchable()
                                    ->native(false)
                                    ->required(),

                                TextInput::make('admission_requirements')
                                    ->label(__('skpi.program_settings.fields.admission_requirements'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('admission_requirements_en')
                                    ->label(__('skpi.program_settings.fields.admission_requirements_en'))
                                    ->required()
                                    ->maxLength(255),

                                TextInput::make('study_duration')
                                    ->label(__('skpi.program_settings.fields.study_duration'))
                                    ->required()
                                    ->maxLength(100),

                                TextInput::make('education_type')
                                    ->label(__('skpi.program_settings.fields.education_type'))
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('education_type_en')
                                    ->label(__('skpi.program_settings.fields.education_type_en'))
                                    ->required()
                                    ->maxLength(150),
                            ]),

                        Group::make()
                            ->schema([
                                TextInput::make('further_education_type')
                                    ->label(__('skpi.program_settings.fields.further_education_type'))
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('further_education_type_en')
                                    ->label(__('skpi.program_settings.fields.further_education_type_en'))
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('kkni_level')
                                    ->label(__('skpi.program_settings.fields.kkni_level'))
                                    ->maxLength(100)
                                    ->nullable(),

                                TextInput::make('professional_status')
                                    ->label(__('skpi.program_settings.fields.professional_status'))
                                    ->maxLength(150)
                                    ->nullable(),

                                TextInput::make('instruction_language')
                                    ->label(__('skpi.program_settings.fields.instruction_language'))
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('instruction_language_en')
                                    ->label(__('skpi.program_settings.fields.instruction_language_en'))
                                    ->required()
                                    ->maxLength(150),

                                TextInput::make('skpi_number_format')
                                    ->label(__('skpi.program_settings.fields.skpi_number_format'))
                                    ->placeholder('SKPI/{{nomor}}/FT/{{bulan_romawi}}/{{tahun}}')
                                    ->maxLength(150)
                                    ->nullable(),
                            ]),
                    ]),

                Tabs::make('skpi_program_setting_form_tabs')
                    ->tabs([
                        Tab::make(__('skpi.program_settings.tabs.kkni'))
                            ->icon(Heroicon::OutlinedBookOpen)
                            ->schema([
                                RichEditor::make('kkni_introduction')
                                    ->label(__('skpi.program_settings.fields.kkni_introduction'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('kkni_introduction_en')
                                    ->label(__('skpi.program_settings.fields.kkni_introduction_en'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('kkni_info')
                                    ->label(__('skpi.program_settings.fields.kkni_info'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('kkni_info_en')
                                    ->label(__('skpi.program_settings.fields.kkni_info_en'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.working_capability'))
                            ->icon(Heroicon::OutlinedBriefcase)
                            ->schema([
                                RichEditor::make('working_capability')
                                    ->label(__('skpi.program_settings.fields.working_capability'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('working_capability_en')
                                    ->label(__('skpi.program_settings.fields.working_capability_en'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->nullable(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.knowledge_competency'))
                            ->icon(Heroicon::OutlinedLightBulb)
                            ->schema([
                                RichEditor::make('knowledge_competency')
                                    ->label(__('skpi.program_settings.fields.knowledge_competency'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('knowledge_competency_en')
                                    ->label(__('skpi.program_settings.fields.knowledge_competency_en'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->nullable(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.special_attitude'))
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                RichEditor::make('special_attitude')
                                    ->label(__('skpi.program_settings.fields.special_attitude'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->required(),

                                RichEditor::make('special_attitude_en')
                                    ->label(__('skpi.program_settings.fields.special_attitude_en'))
                                    ->toolbarButtons(self::RICH_EDITOR_TOOLBAR)
                                    ->nullable(),
                            ]),
                    ]),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                self::makeFormatInfoCallout(),

                Section::make(__('skpi.program_settings.sections.metadata'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->columns(2)
                    ->schema([
                        Group::make()
                            ->schema([
                                TextEntry::make('study_program_display')
                                    ->label(__('skpi.program_settings.fields.study_program'))
                                    ->state(static fn (SkpiProgramSetting $record): string => (string) ($record->studyProgram?->formatted_name ?? '-'))
                                    ->weight(FontWeight::SemiBold),

                                TextEntry::make('education_level_display')
                                    ->label(__('skpi.program_settings.fields.education_level'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->resolveEducationLevelLabelByCode($record->studyProgram?->degree_level)),

                                TextEntry::make('further_education_level_display')
                                    ->label(__('skpi.program_settings.fields.further_education_level'))
                                    ->state(static fn (SkpiProgramSetting $record): string => $record->furtherEducationLevel !== null
                                        ? sprintf('%s - %s', (string) $record->furtherEducationLevel->code, (string) $record->furtherEducationLevel->name)
                                        : '-'),

                                TextEntry::make('admission_requirements')
                                    ->label(__('skpi.program_settings.fields.admission_requirements'))
                                    ->placeholder('-'),

                                TextEntry::make('admission_requirements_en')
                                    ->label(__('skpi.program_settings.fields.admission_requirements_en'))
                                    ->placeholder('-'),

                                TextEntry::make('study_duration')
                                    ->label(__('skpi.program_settings.fields.study_duration'))
                                    ->placeholder('-'),

                                TextEntry::make('education_type')
                                    ->label(__('skpi.program_settings.fields.education_type'))
                                    ->placeholder('-'),

                                TextEntry::make('education_type_en')
                                    ->label(__('skpi.program_settings.fields.education_type_en'))
                                    ->placeholder('-'),
                            ]),

                        Group::make()
                            ->schema([
                                TextEntry::make('further_education_type')
                                    ->label(__('skpi.program_settings.fields.further_education_type'))
                                    ->placeholder('-'),

                                TextEntry::make('further_education_type_en')
                                    ->label(__('skpi.program_settings.fields.further_education_type_en'))
                                    ->placeholder('-'),

                                TextEntry::make('kkni_level')
                                    ->label(__('skpi.program_settings.fields.kkni_level'))
                                    ->placeholder('-'),

                                TextEntry::make('professional_status')
                                    ->label(__('skpi.program_settings.fields.professional_status'))
                                    ->placeholder('-'),

                                TextEntry::make('instruction_language')
                                    ->label(__('skpi.program_settings.fields.instruction_language'))
                                    ->placeholder('-'),

                                TextEntry::make('instruction_language_en')
                                    ->label(__('skpi.program_settings.fields.instruction_language_en'))
                                    ->placeholder('-'),

                                TextEntry::make('skpi_number_format')
                                    ->label(__('skpi.program_settings.fields.skpi_number_format'))
                                    ->placeholder('-'),
                            ]),
                    ]),

                Tabs::make('skpi_program_setting_view_tabs')
                    ->tabs([
                        Tab::make(__('skpi.program_settings.tabs.kkni'))
                            ->icon(Heroicon::OutlinedBookOpen)
                            ->schema([
                                TextEntry::make('kkni_introduction')
                                    ->label(__('skpi.program_settings.fields.kkni_introduction'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->kkni_introduction))
                                    ->html(),

                                TextEntry::make('kkni_introduction_en')
                                    ->label(__('skpi.program_settings.fields.kkni_introduction_en'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->kkni_introduction_en))
                                    ->html(),

                                TextEntry::make('kkni_info')
                                    ->label(__('skpi.program_settings.fields.kkni_info'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->kkni_info))
                                    ->html(),

                                TextEntry::make('kkni_info_en')
                                    ->label(__('skpi.program_settings.fields.kkni_info_en'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->kkni_info_en))
                                    ->html(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.working_capability'))
                            ->icon(Heroicon::OutlinedBriefcase)
                            ->schema([
                                TextEntry::make('working_capability')
                                    ->label(__('skpi.program_settings.fields.working_capability'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->working_capability))
                                    ->html(),

                                TextEntry::make('working_capability_en')
                                    ->label(__('skpi.program_settings.fields.working_capability_en'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->working_capability_en))
                                    ->html(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.knowledge_competency'))
                            ->icon(Heroicon::OutlinedLightBulb)
                            ->schema([
                                TextEntry::make('knowledge_competency')
                                    ->label(__('skpi.program_settings.fields.knowledge_competency'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->knowledge_competency))
                                    ->html(),

                                TextEntry::make('knowledge_competency_en')
                                    ->label(__('skpi.program_settings.fields.knowledge_competency_en'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->knowledge_competency_en))
                                    ->html(),
                            ]),

                        Tab::make(__('skpi.program_settings.tabs.special_attitude'))
                            ->icon(Heroicon::OutlinedSparkles)
                            ->schema([
                                TextEntry::make('special_attitude')
                                    ->label(__('skpi.program_settings.fields.special_attitude'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->special_attitude))
                                    ->html(),

                                TextEntry::make('special_attitude_en')
                                    ->label(__('skpi.program_settings.fields.special_attitude_en'))
                                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->sanitizeHtmlOrFallback($record->special_attitude_en))
                                    ->html(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'desc')
            ->searchPlaceholder(__('skpi.program_settings.search_placeholder'))
            ->recordActionsColumnLabel(__('skpi.columns.actions'))
            ->columns([
                TextColumn::make('studyProgram.degree_level')
                    ->label(__('skpi.program_settings.columns.education_level'))
                    ->state(static fn (SkpiProgramSetting $record): string => app(SkpiService::class)->resolveEducationLevelLabelByCode($record->studyProgram?->degree_level))
                    ->searchable()
                    ->sortable()
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('studyProgram.name')
                    ->label(__('skpi.program_settings.columns.study_program_name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable()
                    ->wrap(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('info')
                    ->icon('heroicon-m-eye')
                    ->tooltip(__('skpi.actions.detail'))
                    ->url(static fn (SkpiProgramSetting $record): string => self::getUrl('view', ['record' => $record], panel: 'academic')),

                Action::make('delete')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('skpi.actions.delete'))
                    ->visible(static fn (SkpiProgramSetting $record): bool => self::canDelete($record))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('skpi.program_settings.modals.delete.heading'))
                    ->modalDescription(__('skpi.program_settings.modals.delete.description'))
                    ->modalCancelActionLabel(__('skpi.actions.cancel'))
                    ->action(static function (SkpiProgramSetting $record): void {
                        abort_unless(self::canDelete($record), 403);

                        app(SkpiService::class)->deleteProgramSetting($record);

                        Notification::make()
                            ->success()
                            ->title(__('skpi.program_settings.notifications.deleted'))
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('skpi.program_settings.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSkpiProgramSettings::route('/'),
            'create' => CreateSkpiProgramSetting::route('/tambah'),
            'view' => ViewSkpiProgramSetting::route('/{record}'),
            'edit' => EditSkpiProgramSetting::route('/{record}/edit'),
        ];
    }
}
