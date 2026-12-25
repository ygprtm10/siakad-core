<?php

namespace App\Filament\Academic\Resources\LetterTemplates\RelationManagers;

use App\Models\Academic\LetterTemplateNumbering;
use App\Models\Reference\AcademicPeriod;
use App\Services\Academic\LetterTemplateService;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Native Filament 5 RelationManager for Setting Penomoran Surat
 * (letter_template_numberings), accessible from both View and Edit pages.
 */
class NumberingsRelationManager extends RelationManager
{
    protected static string $relationship = 'numberings';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('academic.letter_templates.tabs.numbering_setting');
    }

    public static function getIcon(Model $ownerRecord, string $pageClass): string|BackedEnum|null
    {
        return Heroicon::OutlinedHashtag;
    }

    /**
     * Allow managing numbering rules directly from the View page as well as Edit page.
     */
    public function isReadOnly(): bool
    {
        return false;
    }

    /**
     * Render the native Filament 5 table followed by the Keterangan rules callout.
     */
    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                EmbeddedTable::make(),

                Callout::make(__('academic.letter_templates.numbering.notes.heading'))
                    ->info()
                    ->description(implode("\n", [
                        '• '.__('academic.letter_templates.numbering.notes.auto'),
                        '• '.__('academic.letter_templates.numbering.notes.manual'),
                        '• '.__('academic.letter_templates.numbering.notes.format'),
                        '• '.__('academic.letter_templates.numbering.notes.last_sequence'),
                        '• '.__('academic.letter_templates.numbering.notes.priority'),
                    ])),
            ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Select::make('numbering_type')
                    ->label(__('academic.letter_templates.numbering.fields.numbering_type'))
                    ->options(static fn (): array => LetterTemplateNumbering::numberingTypeOptions())
                    ->default(LetterTemplateNumbering::TYPE_MANUAL)
                    ->native(false)
                    ->live()
                    ->required()
                    ->afterStateUpdated(static function (?string $state, Set $set): void {
                        if ($state !== LetterTemplateNumbering::TYPE_AUTO) {
                            $set('number_format', null);
                            $set('last_sequence', 0);
                        }
                    }),

                TextInput::make('number_format')
                    ->label(__('academic.letter_templates.numbering.fields.number_format'))
                    ->placeholder('{{no_surat}}/SK-AKTIF/{{bulan_romawi}}/{{tahun_surat}}')
                    ->helperText(static function (Get $get): string {
                        $baseHelp = __('academic.letter_templates.numbering.helpers.number_format');
                        $format = trim((string) ($get('number_format') ?? ''));

                        if ($format === '') {
                            return $baseHelp;
                        }

                        $tempRule = new LetterTemplateNumbering([
                            'numbering_type' => LetterTemplateNumbering::TYPE_AUTO,
                            'number_format' => $format,
                            'last_sequence' => max(0, (int) ($get('last_sequence') ?? 0)),
                        ]);
                        $preview = app(LetterTemplateService::class)->formatNumberPreview($tempRule);

                        return $preview !== null
                            ? sprintf('%s (%s: %s)', $baseHelp, __('academic.letter_templates.numbering.helpers.preview_prefix'), $preview)
                            : $baseHelp;
                    })
                    ->maxLength(150)
                    ->live(onBlur: true)
                    ->visible(static fn (Get $get): bool => $get('numbering_type') === LetterTemplateNumbering::TYPE_AUTO)
                    ->required(static fn (Get $get): bool => $get('numbering_type') === LetterTemplateNumbering::TYPE_AUTO)
                    ->dehydrateStateUsing(static fn (?string $state, Get $get): ?string => $get('numbering_type') === LetterTemplateNumbering::TYPE_AUTO && filled($state)
                        ? trim((string) $state)
                        : null),

                TextInput::make('last_sequence')
                    ->label(__('academic.letter_templates.numbering.fields.last_sequence'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->default(0)
                    ->live(onBlur: true)
                    ->visible(static fn (Get $get): bool => $get('numbering_type') === LetterTemplateNumbering::TYPE_AUTO)
                    ->disabled(static fn (Get $get): bool => $get('numbering_type') !== LetterTemplateNumbering::TYPE_AUTO)
                    ->dehydrated(true)
                    ->dehydrateStateUsing(static fn (mixed $state, Get $get): int => $get('numbering_type') === LetterTemplateNumbering::TYPE_AUTO
                        ? max(0, (int) $state)
                        : 0),

                DatePicker::make('start_date')
                    ->label(__('academic.letter_templates.numbering.fields.start_date'))
                    ->displayFormat('d-m-Y')
                    ->placeholder(__('academic.academic_periods.placeholders.date'))
                    ->native(false)
                    ->required(),
            ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                TextEntry::make('numbering_type')
                    ->label(__('academic.letter_templates.numbering.fields.numbering_type'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => LetterTemplateNumbering::numberingTypeOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => $state === LetterTemplateNumbering::TYPE_AUTO ? 'success' : 'gray'),
                TextEntry::make('start_date')
                    ->label(__('academic.letter_templates.numbering.fields.start_date'))
                    ->formatStateUsing(static fn (mixed $state): ?string => AcademicPeriod::formatLocalizedDate($state, true))
                    ->placeholder('-'),
                TextEntry::make('number_format')
                    ->label(__('academic.letter_templates.numbering.fields.number_format'))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('-'),
                TextEntry::make('last_sequence')
                    ->label(__('academic.letter_templates.numbering.fields.last_sequence')),
                TextEntry::make('preview_sample')
                    ->label(__('academic.letter_templates.numbering.fields.preview_sample'))
                    ->state(static fn (LetterTemplateNumbering $record): ?string => app(LetterTemplateService::class)->formatNumberPreview($record))
                    ->fontFamily(FontFamily::Mono)
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('start_date', 'desc')
            ->columns([
                TextColumn::make('numbering_type')
                    ->label(__('academic.letter_templates.numbering.columns.numbering_type'))
                    ->badge()
                    ->formatStateUsing(static fn (?string $state): string => LetterTemplateNumbering::numberingTypeOptions()[$state ?? ''] ?? (string) $state)
                    ->color(static fn (?string $state): string => $state === LetterTemplateNumbering::TYPE_AUTO ? 'success' : 'gray')
                    ->sortable(),
                TextColumn::make('number_format')
                    ->label(__('academic.letter_templates.numbering.columns.number_format'))
                    ->formatStateUsing(static fn (?string $state, LetterTemplateNumbering $record): string => $record->isAutomatic() ? (string) ($state ?? '') : '')
                    ->fontFamily(FontFamily::Mono)
                    ->wrap(),
                TextColumn::make('last_sequence')
                    ->label(__('academic.letter_templates.numbering.columns.last_sequence'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('start_date')
                    ->label(__('academic.letter_templates.numbering.columns.start_date'))
                    ->formatStateUsing(static fn (mixed $state): string => AcademicPeriod::formatLocalizedDate($state, true) ?? '-')
                    ->sortable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('academic.letter_templates.actions.add'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->createAnother(false)
                    ->modalHeading(__('academic.letter_templates.numbering.modals.create_heading')),
            ])
            ->recordActions([
                ViewAction::make()
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->color('info')
                    ->modalHeading(__('academic.letter_templates.numbering.modals.view_heading')),
                EditAction::make()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->color('warning')
                    ->modalHeading(__('academic.letter_templates.numbering.modals.edit_heading')),
                DeleteAction::make()
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->color('danger'),
            ])
            ->emptyStateHeading(__('academic.letter_templates.numbering.empty.heading'))
            ->emptyStateDescription(__('academic.letter_templates.numbering.empty.description'));
    }
}
