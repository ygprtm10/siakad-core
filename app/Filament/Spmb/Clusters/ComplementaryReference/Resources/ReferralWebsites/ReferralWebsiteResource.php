<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ReferralWebsites\Pages\ManageReferralWebsites;
use App\Filament\Spmb\Clusters\ComplementaryReferenceCluster;
use App\Models\Reference\RefReferralWebsite;
use BackedEnum;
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

/**
 * Modal-driven master reference resource for Referral Websites (Referensi Website)
 * under Referensi > Pelengkap.
 */
class ReferralWebsiteResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = RefReferralWebsite::class;

    protected static ?string $slug = 'referral-websites';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGlobeAlt;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.complementary_references.referral_websites.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.complementary_references.referral_websites.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.complementary_references.referral_websites.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.complementary_references.referral_websites.fields.code'))
                ->required()
                ->maxLength(50)
                ->unique(table: RefReferralWebsite::class, column: 'code', ignoreRecord: true)
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state))
                ->columnSpanFull(),
            TextInput::make('name')
                ->label(__('spmb.complementary_references.referral_websites.fields.name'))
                ->required()
                ->maxLength(120)
                ->columnSpanFull(),
            TextInput::make('website_url')
                ->label(__('spmb.complementary_references.referral_websites.fields.website_url'))
                ->placeholder('maukuliah.id')
                ->maxLength(255)
                ->nullable()
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.complementary_references.referral_websites.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.complementary_references.referral_websites.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('website_url')
                    ->label(__('spmb.complementary_references.referral_websites.fields.website_url'))
                    ->placeholder('-')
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
            'index' => ManageReferralWebsites::route('/'),
        ];
    }
}
