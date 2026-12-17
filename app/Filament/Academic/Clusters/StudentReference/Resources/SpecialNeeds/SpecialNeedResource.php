<?php

namespace App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds;

use App\Filament\Academic\Clusters\StudentReference\Resources\SpecialNeeds\Pages\ManageSpecialNeeds;
use App\Filament\Academic\Clusters\StudentReferenceCluster;
use App\Models\Reference\RefSpecialNeed;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Strictly read-only Filament resource in SIM Akademik (/academic) under Data Pelengkap > Mahasiswa
 * displaying standardized PDDikti / Neo Feeder special needs (Kebutuhan Khusus / ms-kebutuhankhusus).
 */
class SpecialNeedResource extends Resource
{
    protected static ?string $cluster = StudentReferenceCluster::class;

    protected static ?string $model = RefSpecialNeed::class;

    protected static ?string $slug = 'ms-kebutuhankhusus';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHeart;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('academic.student_references.special_needs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.student_references.special_needs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.student_references.special_needs.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code', 'asc')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('academic.student_references.special_needs.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('academic.student_references.special_needs.fields.name'))
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSpecialNeeds::route('/'),
        ];
    }
}
