<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions;

use App\Enums\QuestionnaireAnswerType;
use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\QuestionnaireQuestions\Pages\ManageQuestionnaireQuestions;
use App\Filament\Spmb\Clusters\ComplementaryReferenceCluster;
use App\Models\Reference\RefQuestionnaireQuestion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for Questionnaire Questions (Pertanyaan Kuesioner)
 * under Referensi > Pelengkap with inline Repeater for answer options (Jawaban Kuesioner).
 */
class QuestionnaireQuestionResource extends Resource
{
    protected static ?string $cluster = ComplementaryReferenceCluster::class;

    protected static ?string $model = RefQuestionnaireQuestion::class;

    protected static ?string $slug = 'questionnaire-questions';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'question';

    public static function getNavigationLabel(): string
    {
        return __('spmb.complementary_references.questionnaire_questions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.complementary_references.questionnaire_questions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.complementary_references.questionnaire_questions.plural_label');
    }

    /**
     * Eager load answer count without N+1 queries on the master questionnaire table.
     *
     * @return Builder<RefQuestionnaireQuestion>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->withCount('answers');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('code')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.code'))
                        ->required()
                        ->maxLength(20)
                        ->unique(table: RefQuestionnaireQuestion::class, column: 'code', ignoreRecord: true)
                        ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
                    Select::make('answer_type')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.answer_type'))
                        ->options(QuestionnaireAnswerType::class)
                        ->default(QuestionnaireAnswerType::SingleChoice->value)
                        ->live()
                        ->required(),
                ]),
            TextInput::make('question')
                ->label(__('spmb.complementary_references.questionnaire_questions.fields.question'))
                ->required()
                ->maxLength(255)
                ->columnSpanFull(),
            Grid::make(2)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('points')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.points'))
                        ->numeric()
                        ->step(0.01)
                        ->minValue(0)
                        ->maxValue(9999.99)
                        ->default(0)
                        ->required(),
                    Checkbox::make('is_required')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.is_required'))
                        ->default(true)
                        ->inline(false),
                ]),
            Repeater::make('answers')
                ->label(__('spmb.complementary_references.questionnaire_questions.fields.answers'))
                ->relationship('answers')
                ->orderColumn('sort_order')
                ->defaultItems(0)
                ->addActionLabel(__('spmb.complementary_references.questionnaire_questions.actions.add_answer'))
                ->columns(3)
                ->columnSpanFull()
                ->visible(static function (Get $get): bool {
                    $type = $get('answer_type');
                    $value = $type instanceof QuestionnaireAnswerType ? $type->value : (string) $type;

                    return $value !== QuestionnaireAnswerType::Essay->value;
                })
                ->schema([
                    TextInput::make('code')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.answer_code'))
                        ->maxLength(20)
                        ->nullable(),
                    TextInput::make('answer_text')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.answer_text'))
                        ->required()
                        ->maxLength(255),
                    TextInput::make('points')
                        ->label(__('spmb.complementary_references.questionnaire_questions.fields.answer_points'))
                        ->numeric()
                        ->step(0.01)
                        ->minValue(0)
                        ->maxValue(9999.99)
                        ->default(0)
                        ->required(),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id')
            ->defaultPaginationPageOption(25)
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.complementary_references.questionnaire_questions.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('question')
                    ->label(__('spmb.complementary_references.questionnaire_questions.fields.question'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('answer_type')
                    ->label(__('spmb.complementary_references.questionnaire_questions.fields.answer_type'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('points')
                    ->label(__('spmb.complementary_references.questionnaire_questions.fields.points'))
                    ->formatStateUsing(static fn (mixed $state): string => number_format((float) ($state ?? 0), 2, ',', '.'))
                    ->alignEnd()
                    ->sortable(),
                TextColumn::make('answers_count')
                    ->label(__('spmb.complementary_references.questionnaire_questions.fields.answers_count'))
                    ->numeric()
                    ->alignCenter()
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
                    ->modalWidth('4xl'),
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
            'index' => ManageQuestionnaireQuestions::route('/'),
        ];
    }
}
