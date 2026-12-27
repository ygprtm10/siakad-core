<?php

namespace App\Filament\Academic\Resources\QuestionnaireQuestions;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\QuestionnaireQuestions\Pages\ListQuestionnaireQuestions;
use App\Models\Academic\QuestionnaireQuestion;
use App\Models\User;
use App\Services\Academic\QuestionnaireMasterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * 1st submenu under SIM Akademik Perkuliahan > Kuesioner:
 * Daftar Pertanyaan (slug: ms-pertanyaanangket, sort: 1).
 */
class QuestionnaireQuestionResource extends Resource
{
    protected static ?string $model = QuestionnaireQuestion::class;

    protected static ?string $slug = 'ms-pertanyaanangket';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQuestionMarkCircle;

    protected static ?int $navigationSort = 1;

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.perkuliahan');
    }

    public static function getNavigationParentItem(): ?string
    {
        return 'academic.perkuliahan.kuesioner';
    }

    public static function getNavigationLabel(): string
    {
        return __('questionnaire.questions.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('questionnaire.questions.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('questionnaire.questions.plural_label');
    }

    public static function canViewAny(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canViewAny()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canManage(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && (
                LectureClassResource::canCreate()
                || $user->hasAnyRole(UserRole::academicStaffRoles())
            );
    }

    public static function canCreate(): bool
    {
        return self::canManage();
    }

    public static function canEdit(Model $record): bool
    {
        return self::canManage();
    }

    public static function canDelete(Model $record): bool
    {
        return self::canManage();
    }

    /**
     * @return Builder<QuestionnaireQuestion>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod', 'educationLevel', 'edomCategory'])
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('sort_order')
                    ->label(__('questionnaire.questions.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->required(),

                Textarea::make('question_text')
                    ->label(__('questionnaire.questions.fields.question_text'))
                    ->rows(3)
                    ->required(),

                Select::make('edom_category_id')
                    ->label(__('questionnaire.questions.fields.edom_category'))
                    ->options(static fn (): array => app(QuestionnaireMasterService::class)->getEdomCategoryOptions())
                    ->searchable()
                    ->native(false)
                    ->required(),

                Toggle::make('is_essay')
                    ->label(__('questionnaire.questions.fields.is_essay'))
                    ->default(false),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('questionnaire.questions.search_placeholder'))
            ->recordActionsColumnLabel(__('questionnaire.questions.columns.actions'))
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('questionnaire.questions.columns.no'))
                    ->alignCenter()
                    ->sortable()
                    ->width('4.5rem')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('question_text')
                    ->label(__('questionnaire.questions.columns.question'))
                    ->searchable()
                    ->wrap(),

                TextColumn::make('category_display')
                    ->label(__('questionnaire.questions.columns.category'))
                    ->state(static fn (QuestionnaireQuestion $record): string => (string) ($record->edomCategory?->name ?? $record->category ?? '-'))
                    ->wrap(),

                IconColumn::make('is_essay')
                    ->label(__('questionnaire.questions.columns.is_essay'))
                    ->boolean()
                    ->alignCenter()
                    ->width('6rem'),
            ])
            ->filters([
                SelectFilter::make('ref_academic_period_id')
                    ->label(__('questionnaire.filters.academic_period'))
                    ->options(static fn (): array => app(QuestionnaireMasterService::class)->getAcademicPeriodOptions())
                    ->default(static fn (): ?int => app(QuestionnaireMasterService::class)->resolveDefaultAcademicPeriodId())
                    ->selectablePlaceholder(false)
                    ->searchable()
                    ->native(false),

                SelectFilter::make('education_level_id')
                    ->label(__('questionnaire.filters.education_level'))
                    ->options(static fn (): array => app(QuestionnaireMasterService::class)->getEducationLevelOptions())
                    ->default(static fn (): ?int => app(QuestionnaireMasterService::class)->resolveDefaultEducationLevelId())
                    ->selectablePlaceholder(false)
                    ->native(false),

                SelectFilter::make('edom_category_id')
                    ->label(__('questionnaire.filters.category'))
                    ->placeholder(__('questionnaire.filters.all_categories'))
                    ->options(static fn (): array => app(QuestionnaireMasterService::class)->getEdomCategoryOptions())
                    ->searchable()
                    ->native(false),
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(['default' => 1, 'md' => 2])
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('questionnaire.actions.edit'))
                    ->visible(static fn (QuestionnaireQuestion $record, mixed $livewire): bool => self::canEdit($record)
                        && ! self::isRecordOrLivewireLocked($record, $livewire))
                    ->modalHeading(__('questionnaire.questions.modals.edit_heading'))
                    ->modalWidth('lg')
                    ->modalSubmitActionLabel(__('questionnaire.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->before(static function (QuestionnaireQuestion $record, EditAction $action): void {
                        if (self::isRecordLocked($record)) {
                            Notification::make()
                                ->warning()
                                ->title(__('questionnaire.validation.period_locked'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->mutateDataUsing(static function (array $data): array {
                        $isEssay = (bool) ($data['is_essay'] ?? false);
                        $data['is_essay'] = $isEssay;
                        $data['question_type'] = $isEssay
                            ? QuestionnaireQuestion::TYPE_OPEN
                            : QuestionnaireQuestion::TYPE_SCALE;

                        return $data;
                    })
                    ->successNotificationTitle(__('questionnaire.questions.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('questionnaire.actions.delete'))
                    ->visible(static fn (QuestionnaireQuestion $record, mixed $livewire): bool => self::canDelete($record)
                        && ! self::isRecordOrLivewireLocked($record, $livewire))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('questionnaire.questions.modals.delete_heading'))
                    ->modalDescription(__('questionnaire.questions.modals.delete_description'))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->before(static function (QuestionnaireQuestion $record, DeleteAction $action): void {
                        if (self::isRecordLocked($record)) {
                            Notification::make()
                                ->warning()
                                ->title(__('questionnaire.validation.period_locked'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('questionnaire.questions.notifications.deleted')),
            ])
            ->emptyStateHeading(__('questionnaire.questions.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionnaireQuestions::route('/'),
        ];
    }

    private static function isRecordOrLivewireLocked(QuestionnaireQuestion $record, mixed $livewire): bool
    {
        if ($livewire instanceof ListQuestionnaireQuestions) {
            return $livewire->isLocked;
        }

        return self::isRecordLocked($record);
    }

    private static function isRecordLocked(QuestionnaireQuestion $record): bool
    {
        if ($record->ref_academic_period_id === null || $record->education_level_id === null) {
            return false;
        }

        return app(QuestionnaireMasterService::class)->isPeriodLockedByResponses(
            (int) $record->ref_academic_period_id,
            (int) $record->education_level_id,
        );
    }
}
