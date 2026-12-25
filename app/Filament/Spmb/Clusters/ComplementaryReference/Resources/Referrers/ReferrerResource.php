<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\Referrers\Pages\ManageReferrers;
use App\Filament\Spmb\Clusters\ComplementaryReferenceCluster;
use App\Models\Reference\RefAdmissionReferrer;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Admission Referrers (Rekomendasi / Pemberi Rekomendasi)
 * under Referensi > Pelengkap.
 */
class ReferrerResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = RefAdmissionReferrer::class;

    protected static ?string $slug = 'referrers';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.complementary_references.referrers.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.complementary_references.referrers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.complementary_references.referrers.plural_label');
    }

    /**
     * Eager load origin school and count referred applicants without N+1 queries.
     *
     * @return Builder<RefAdmissionReferrer>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with('school')
            ->withCount('applicants');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')
                ->label(__('spmb.complementary_references.referrers.fields.name'))
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
            TextInput::make('phone')
                ->label(__('spmb.complementary_references.referrers.fields.phone'))
                ->tel()
                ->maxLength(30)
                ->nullable()
                ->columnSpanFull(),
            Select::make('ref_school_id')
                ->label(__('spmb.complementary_references.referrers.fields.school'))
                ->relationship('school', 'name')
                ->searchable()
                ->preload()
                ->nullable()
                ->columnSpanFull(),
            TextInput::make('referral_code')
                ->label(__('spmb.complementary_references.referrers.fields.referral_code'))
                ->required()
                ->maxLength(40)
                ->unique(table: RefAdmissionReferrer::class, column: 'referral_code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => strtoupper(trim((string) $state)))
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label(__('spmb.complementary_references.referrers.fields.is_active'))
                ->default(true)
                ->columnSpanFull(),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.complementary_references.referrers.view_modal_heading'))
                ->columns(2)
                ->schema([
                    TextEntry::make('name')
                        ->label(__('spmb.complementary_references.referrers.fields.name'))
                        ->weight(FontWeight::SemiBold),
                    TextEntry::make('referral_code')
                        ->label(__('spmb.complementary_references.referrers.fields.referral_code'))
                        ->badge()
                        ->color('primary')
                        ->copyable(),
                    TextEntry::make('phone')
                        ->label(__('spmb.complementary_references.referrers.fields.phone'))
                        ->placeholder('-'),
                    TextEntry::make('school.name')
                        ->label(__('spmb.complementary_references.referrers.fields.school'))
                        ->placeholder('-'),
                    TextEntry::make('is_active')
                        ->label(__('spmb.complementary_references.referrers.fields.is_active'))
                        ->badge()
                        ->color(static fn (bool $state): string => $state ? 'success' : 'gray')
                        ->formatStateUsing(static fn (bool $state): string => $state
                            ? __('spmb.complementary_references.referrers.statuses.active')
                            : __('spmb.complementary_references.referrers.statuses.inactive')),
                    TextEntry::make('referred_applicants_count')
                        ->label(__('spmb.complementary_references.referrers.fields.referred_applicants_count'))
                        ->badge()
                        ->color('success')
                        ->state(static fn (RefAdmissionReferrer $record): int => (int) ($record->applicants_count ?? $record->applicants()->count())),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->searchable()
            ->searchPlaceholder(__('spmb.complementary_references.referrers.search_placeholder'))
            ->defaultSort('name')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('name')
                    ->label(__('spmb.complementary_references.referrers.fields.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('spmb.complementary_references.referrers.fields.phone'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('school.name')
                    ->label(__('spmb.complementary_references.referrers.fields.school'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('referral_code')
                    ->label(__('spmb.complementary_references.referrers.fields.referral_code'))
                    ->badge()
                    ->color('primary')
                    ->copyable()
                    ->searchable()
                    ->sortable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->modalHeading(__('spmb.complementary_references.referrers.view_modal_heading')),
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
            'index' => ManageReferrers::route('/'),
        ];
    }
}
