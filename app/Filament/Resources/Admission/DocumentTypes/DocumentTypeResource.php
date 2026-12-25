<?php

namespace App\Filament\Resources\Admission\DocumentTypes;

use App\Enums\AdmissionDocumentStage;
use App\Filament\Resources\Admission\DocumentTypes\Pages\CreateDocumentType;
use App\Filament\Resources\Admission\DocumentTypes\Pages\EditDocumentType;
use App\Filament\Resources\Admission\DocumentTypes\Pages\ListDocumentTypes;
use App\Models\Admission\DocumentType;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for configuring registration and re-registration document requirements.
 */
class DocumentTypeResource extends Resource
{
    protected static ?string $model = DocumentType::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.document_types.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.document_types.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.document_types.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('admission.document_types.fields.code'))
                ->required()
                ->maxLength(40)
                ->unique(ignoreRecord: true),
            TextInput::make('name')
                ->label(__('admission.document_types.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('stage')
                ->label(__('admission.document_types.fields.stage'))
                ->options(AdmissionDocumentStage::class)
                ->required(),
            Toggle::make('is_required')
                ->label(__('admission.document_types.fields.is_required'))
                ->default(true),
            Toggle::make('is_active')
                ->label(__('admission.document_types.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label(__('admission.document_types.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('admission.document_types.fields.name'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('stage')
                    ->label(__('admission.document_types.fields.stage'))
                    ->badge(),
                IconColumn::make('is_required')
                    ->label(__('admission.document_types.fields.is_required'))
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label(__('admission.document_types.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('stage')
                    ->label(__('admission.document_types.fields.stage'))
                    ->options(AdmissionDocumentStage::class),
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
            'index' => ListDocumentTypes::route('/'),
            'create' => CreateDocumentType::route('/create'),
            'edit' => EditDocumentType::route('/{record}/edit'),
        ];
    }
}
