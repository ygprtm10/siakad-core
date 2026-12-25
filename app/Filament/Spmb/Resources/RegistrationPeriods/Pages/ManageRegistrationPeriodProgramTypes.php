<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use App\Models\Admission\AdmissionTrackProgramType;
use App\Models\Reference\RefProgramType;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * SEVIMA-exact sub-navigation page managing Program Types (Jenis Program / ms_jenispilihan)
 * for a Registration Period, featuring a 2-column read-only Period Summary card above the
 * relational program types CRUD table.
 */
class ManageRegistrationPeriodProgramTypes extends ManageRelatedRecords
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'programTypes';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.program_types');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.program_types.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('spmb.registration_periods.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(static fn (): string => static::getResource()::getUrl('index')),
        ];
    }

    /**
     * Render the 2-column SEVIMA read-only Period Summary card above the Jenis Program table.
     */
    public function periodSummaryInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                Section::make(__('spmb.registration_periods.program_types.summary_heading'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            TextEntry::make('period_name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.period'))
                                ->state(static fn (AdmissionTrack $record): string => $record->resolveWave()?->academicPeriod?->name ?? '-'),
                            TextEntry::make('name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.track'))
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('start_date')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.start_date'))
                                ->state(static fn (AdmissionTrack $record) => $record->resolveStartDate())
                                ->date('d M Y')
                                ->placeholder('-'),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('wave_name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.wave'))
                                ->state(static fn (AdmissionTrack $record): string => $record->resolveWave()?->name ?? $record->refAdmissionWave?->name ?? '-'),
                            TextEntry::make('learning_system')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.learning_system'))
                                ->state(static fn (AdmissionTrack $record): string => filled($record->learning_system)
                                    ? (string) $record->learning_system
                                    : ($record->refLearningSystem?->name ?? '-')),
                            TextEntry::make('end_date')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.end_date'))
                                ->state(static fn (AdmissionTrack $record) => $record->resolveEndDate())
                                ->date('d M Y')
                                ->placeholder('-'),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('periodSummaryInfolist'),
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_program_type_id')
                ->label(__('spmb.registration_periods.program_types.fields.program_type'))
                ->options(function (?AdmissionTrackProgramType $record): array {
                    $assignedIds = $this->getOwnerRecord()
                        ->programTypes()
                        ->when(
                            $record !== null,
                            static fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()),
                        )
                        ->pluck('ref_program_type_id')
                        ->all();

                    return RefProgramType::query()
                        ->whereNotIn('id', $assignedIds)
                        ->orderBy('code')
                        ->get()
                        ->mapWithKeys(static fn (RefProgramType $type): array => [
                            $type->getKey() => $type->code === $type->name
                                ? $type->name
                                : sprintf('%s — %s', $type->code, $type->name),
                        ])
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackProgramType::class,
                    column: 'ref_program_type_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                        'admission_track_id',
                        $this->getOwnerRecord()->getKey(),
                    ),
                ),
            Select::make('max_program_choices')
                ->label(__('spmb.registration_periods.program_types.fields.max_program_choices'))
                ->options(self::choiceCountOptions())
                ->default(2)
                ->live()
                ->required()
                ->rule('integer')
                ->in([1, 2, 3, 4, 5]),
            Select::make('mandatory_program_choices')
                ->label(__('spmb.registration_periods.program_types.fields.mandatory_program_choices'))
                ->options(self::choiceCountOptions())
                ->default(1)
                ->required()
                ->rule('integer')
                ->in([1, 2, 3, 4, 5])
                ->rule(static fn (Get $get): Closure => static function (string $attribute, mixed $value, Closure $fail) use ($get): void {
                    $maxChoices = (int) ($get('max_program_choices') ?? 5);

                    if ((int) $value > $maxChoices) {
                        $fail(__('spmb.registration_periods.program_types.validation.mandatory_lte_max'));
                    }
                }),
            TextInput::make('notes')
                ->label(__('spmb.registration_periods.program_types.fields.notes'))
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('programType'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('programType.name')
                    ->label(__('spmb.registration_periods.program_types.fields.program_type'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('max_program_choices')
                    ->label(__('spmb.registration_periods.program_types.fields.max_program_choices'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('mandatory_program_choices')
                    ->label(__('spmb.registration_periods.program_types.fields.mandatory_program_choices'))
                    ->numeric()
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('notes')
                    ->label(__('spmb.registration_periods.program_types.fields.notes'))
                    ->placeholder('-')
                    ->wrap(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.program_types.actions.create'))
                    ->icon(Heroicon::OutlinedPlus),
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

    /**
     * Build selectable 1..5 choice count options matching SEVIMA's program choice limits.
     *
     * @return array<int, string>
     */
    private static function choiceCountOptions(): array
    {
        return [
            1 => '1',
            2 => '2',
            3 => '3',
            4 => '4',
            5 => '5',
        ];
    }
}
