<?php

namespace App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes;

use App\Filament\Academic\Clusters\LectureReference\Resources\SupportingActivityTypes\Pages\ManageSupportingActivityTypes;
use App\Filament\Academic\Clusters\LectureReferenceCluster;
use App\Models\Reference\RefSupportingActivityType;
use BackedEnum;
use Closure;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Modal-driven Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perkuliahan
 * for managing supporting activity types (Jenis Kegiatan Pendukung / ms-jeniskegiatan).
 */
class SupportingActivityTypeResource extends Resource
{
    protected static ?string $cluster = LectureReferenceCluster::class;

    protected static ?string $model = RefSupportingActivityType::class;

    protected static ?string $slug = 'ms-jeniskegiatan';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?int $navigationSort = 11;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.lecture_references.supporting_activity_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecture_references.supporting_activity_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecture_references.supporting_activity_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.lecture_references.supporting_activity_types.fields.code'))
                ->required()
                ->maxLength(10)
                ->unique(table: RefSupportingActivityType::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->rule(static function (): Closure {
                    return static function (string $attribute, mixed $value, Closure $fail): void {
                        if (Str::startsWith(strtoupper(trim((string) $value)), 'A')) {
                            $fail(__('academic.lecture_references.supporting_activity_types.validation.code_prefix_a_reserved'));
                        }
                    };
                })
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('academic.lecture_references.supporting_activity_types.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->checkIfRecordIsSelectableUsing(
                static fn (Model $record): bool => $record instanceof RefSupportingActivityType
                    && ! $record->isProtectedSystemRecord(),
            )
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.lecture_references.supporting_activity_types.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.lecture_references.supporting_activity_types.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->visible(static fn (RefSupportingActivityType $record): bool => ! $record->isProtectedSystemRecord()),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->visible(static fn (RefSupportingActivityType $record): bool => ! $record->isProtectedSystemRecord()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->label(__('academic.lecture_references.actions.delete'))
                        ->action(static function (Collection $records): void {
                            $records
                                ->reject(static fn (RefSupportingActivityType $record): bool => $record->isProtectedSystemRecord())
                                ->each(static fn (RefSupportingActivityType $record): ?bool => $record->delete());
                        }),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSupportingActivityTypes::route('/'),
        ];
    }
}
