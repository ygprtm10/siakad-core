<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns\HasPeriodSummaryHeader;
use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrackQuestionnaire;
use App\Models\Reference\RefQuestionnaireQuestion;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

/**
 * Sub-navigation page managing Registration Questionnaires (Kuesioner)
 * for a Registration Period referencing the master Pertanyaan Kuesioner bank.
 */
class ManageRegistrationPeriodQuestionnaires extends ManageRelatedRecords
{
    use HasPeriodSummaryHeader;

    protected static string $resource = RegistrationPeriodResource::class;

    protected static string $relationship = 'questionnaires';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.questionnaires');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.questionnaires.title'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            $this->buildBackToListAction(),
        ];
    }

    public function content(Schema $schema): Schema
    {
        return $this->buildPeriodSubTabContent($schema);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('ref_questionnaire_question_id')
                ->label(__('spmb.registration_periods.questionnaires.question'))
                ->options(function (?AdmissionTrackQuestionnaire $record): array {
                    $assignedIds = $this->getOwnerRecord()
                        ->questionnaires()
                        ->whereNotNull('ref_questionnaire_question_id')
                        ->when(
                            $record !== null,
                            static fn (Builder $query): Builder => $query->whereKeyNot($record->getKey()),
                        )
                        ->pluck('ref_questionnaire_question_id')
                        ->all();

                    return RefQuestionnaireQuestion::query()
                        ->whereNotIn('id', $assignedIds)
                        ->orderBy('id')
                        ->get()
                        ->mapWithKeys(static fn (RefQuestionnaireQuestion $question): array => [
                            $question->getKey() => sprintf('%s - %s', $question->code, $question->question),
                        ])
                        ->all();
                })
                ->searchable()
                ->preload()
                ->required()
                ->unique(
                    table: AdmissionTrackQuestionnaire::class,
                    column: 'ref_questionnaire_question_id',
                    ignoreRecord: true,
                    modifyRuleUsing: fn (Unique $rule): Unique => $rule->where(
                        'admission_track_id',
                        $this->getOwnerRecord()->getKey(),
                    ),
                )
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('questionnaireQuestion'))
            ->defaultSort('id')
            ->columns([
                TextColumn::make('row_index')
                    ->label(__('spmb.program_distributions.columns.no'))
                    ->rowIndex(),
                TextColumn::make('formatted_question')
                    ->label(__('spmb.registration_periods.questionnaires.columns.question'))
                    ->searchable(query: static fn (Builder $query, string $search): Builder => $query->where(static function (Builder $sub) use ($search): void {
                        $sub->where('question', 'like', "%{$search}%")
                            ->orWhereHas('questionnaireQuestion', static fn (Builder $q): Builder => $q
                                ->where('code', 'like', "%{$search}%")
                                ->orWhere('question', 'like', "%{$search}%"));
                    }))
                    ->wrap(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('spmb.registration_periods.questionnaires.actions.create'))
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
}
