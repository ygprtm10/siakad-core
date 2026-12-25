<?php

namespace App\Filament\Resources\Academic\EvaluationQuestions;

use App\Filament\Resources\Academic\EvaluationQuestions\Pages\CreateEvaluationQuestion;
use App\Filament\Resources\Academic\EvaluationQuestions\Pages\EditEvaluationQuestion;
use App\Filament\Resources\Academic\EvaluationQuestions\Pages\ListEvaluationQuestions;
use App\Models\Academic\EvaluationQuestion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/**
 * Filament resource for managing compact static EDOM questionnaire items (Likert 1-5).
 */
class EvaluationQuestionResource extends Resource
{
    protected static ?string $model = EvaluationQuestion::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 12;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.evaluation_questions.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.evaluation_questions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.evaluation_questions.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('academic.evaluation_questions.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(ignoreRecord: true),
            TextInput::make('sort_order')
                ->label(__('academic.evaluation_questions.fields.sort_order'))
                ->numeric()
                ->minValue(1)
                ->default(1)
                ->required(),
            Textarea::make('question_id_text')
                ->label(__('academic.evaluation_questions.fields.question_id_text'))
                ->required()
                ->maxLength(500)
                ->columnSpanFull(),
            Textarea::make('question_en_text')
                ->label(__('academic.evaluation_questions.fields.question_en_text'))
                ->required()
                ->maxLength(500)
                ->columnSpanFull(),
            Toggle::make('is_active')
                ->label(__('academic.fields.is_active'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('sort_order')
                    ->label('#')
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('academic.evaluation_questions.fields.code'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('question_id_text')
                    ->label(__('academic.evaluation_questions.fields.question_id_text'))
                    ->limit(60),
                TextColumn::make('question_en_text')
                    ->label(__('academic.evaluation_questions.fields.question_en_text'))
                    ->limit(60),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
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
            'index' => ListEvaluationQuestions::route('/'),
            'create' => CreateEvaluationQuestion::route('/create'),
            'edit' => EditEvaluationQuestion::route('/{record}/edit'),
        ];
    }
}
