<?php

namespace App\Filament\Resources\Admission\AdmissionFaqs;

use App\Filament\Resources\Admission\AdmissionFaqs\Pages\CreateAdmissionFaq;
use App\Filament\Resources\Admission\AdmissionFaqs\Pages\EditAdmissionFaq;
use App\Filament\Resources\Admission\AdmissionFaqs\Pages\ListAdmissionFaqs;
use App\Models\Admission\AdmissionFaq;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

/**
 * Filament 5 resource in /admission for managing dynamic PMB FAQs with manual sort ordering.
 */
class AdmissionFaqResource extends Resource
{
    protected static ?string $model = AdmissionFaq::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 7;

    public static function getNavigationGroup(): ?string
    {
        return __('spmb.navigation.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admission.faqs.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('admission.faqs.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admission.faqs.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('admission.faqs.sections.faq'))
                ->columns(2)
                ->schema([
                    TextInput::make('question')
                        ->label(__('admission.faqs.fields.question'))
                        ->required()
                        ->maxLength(255)
                        ->columnSpanFull(),

                    Select::make('category')
                        ->label(__('admission.faqs.fields.category'))
                        ->options([
                            'General' => __('pmb.faq.categories.general'),
                            'Registration' => __('pmb.faq.categories.registration'),
                            'Credentials' => __('pmb.faq.categories.credentials'),
                            'Payment' => __('pmb.faq.categories.payment'),
                            'Selection' => __('pmb.faq.categories.selection'),
                        ])
                        ->default('General')
                        ->required(),

                    TextInput::make('sort_order')
                        ->label(__('admission.faqs.fields.sort_order'))
                        ->numeric()
                        ->default(0)
                        ->minValue(0)
                        ->maxValue(65535)
                        ->required(),

                    Textarea::make('answer')
                        ->label(__('admission.faqs.fields.answer'))
                        ->required()
                        ->rows(5)
                        ->columnSpanFull(),

                    Toggle::make('is_published')
                        ->label(__('admission.faqs.fields.is_published'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('admission.faqs.fields.sort_order'))
                    ->sortable()
                    ->badge()
                    ->color('gray'),
                TextColumn::make('question')
                    ->label(__('admission.faqs.fields.question'))
                    ->searchable()
                    ->sortable()
                    ->limit(70),
                TextColumn::make('category')
                    ->label(__('admission.faqs.fields.category'))
                    ->badge()
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label(__('admission.faqs.fields.is_published'))
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label(__('admission.faqs.fields.category'))
                    ->options([
                        'General' => __('pmb.faq.categories.general'),
                        'Registration' => __('pmb.faq.categories.registration'),
                        'Credentials' => __('pmb.faq.categories.credentials'),
                        'Payment' => __('pmb.faq.categories.payment'),
                        'Selection' => __('pmb.faq.categories.selection'),
                    ]),
                TernaryFilter::make('is_published')
                    ->label(__('admission.faqs.fields.is_published')),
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
            'index' => ListAdmissionFaqs::route('/'),
            'create' => CreateAdmissionFaq::route('/create'),
            'edit' => EditAdmissionFaq::route('/{record}/edit'),
        ];
    }
}
