<?php

namespace App\Filament\Academic\Resources\QuestionnaireAnswers;

use App\Enums\UserRole;
use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Filament\Academic\Resources\QuestionnaireAnswers\Pages\ListQuestionnaireAnswers;
use App\Models\Academic\QuestionnaireAnswer;
use App\Models\User;
use App\Services\Academic\QuestionnaireMasterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * 2nd submenu under SIM Akademik Perkuliahan > Kuesioner:
 * Daftar Jawaban (slug: ms-jawabanangket, sort: 2).
 */
class QuestionnaireAnswerResource extends Resource
{
    protected static ?string $model = QuestionnaireAnswer::class;

    protected static ?string $slug = 'ms-jawabanangket';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedListBullet;

    protected static ?int $navigationSort = 2;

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
        return __('questionnaire.answers.nav_label');
    }

    public static function getModelLabel(): string
    {
        return __('questionnaire.answers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('questionnaire.answers.plural_label');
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
     * @return Builder<QuestionnaireAnswer>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['academicPeriod', 'educationLevel'])
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                TextInput::make('sort_order')
                    ->label(__('questionnaire.answers.fields.sort_order'))
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(999)
                    ->required(),

                TextInput::make('label')
                    ->label(__('questionnaire.answers.fields.label'))
                    ->maxLength(150)
                    ->required(),

                TextInput::make('score')
                    ->label(__('questionnaire.answers.fields.score'))
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->maxValue(100)
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(25)
            ->searchPlaceholder(__('questionnaire.answers.search_placeholder'))
            ->recordActionsColumnLabel(__('questionnaire.answers.columns.actions'))
            ->columns([
                TextColumn::make('sort_order')
                    ->label(__('questionnaire.answers.columns.no'))
                    ->alignCenter()
                    ->sortable()
                    ->width('4.5rem')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),

                TextColumn::make('label')
                    ->label(__('questionnaire.answers.columns.label'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),

                TextColumn::make('score')
                    ->label(__('questionnaire.answers.columns.score'))
                    ->numeric()
                    ->alignEnd()
                    ->sortable()
                    ->width('7rem')
                    ->wrap(false)
                    ->extraAttributes(['style' => 'white-space: nowrap;']),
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
            ], layout: FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->recordActions([
                EditAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('warning')
                    ->icon('heroicon-m-pencil-square')
                    ->tooltip(__('questionnaire.actions.edit'))
                    ->visible(static fn (QuestionnaireAnswer $record, mixed $livewire): bool => self::canEdit($record)
                        && ! self::isRecordOrLivewireLocked($record, $livewire))
                    ->modalHeading(__('questionnaire.answers.modals.edit_heading'))
                    ->modalWidth('md')
                    ->modalSubmitActionLabel(__('questionnaire.actions.save'))
                    ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->before(static function (QuestionnaireAnswer $record, EditAction $action): void {
                        if (self::isRecordLocked($record)) {
                            Notification::make()
                                ->warning()
                                ->title(__('questionnaire.validation.period_locked'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('questionnaire.answers.notifications.updated')),

                DeleteAction::make()
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->color('danger')
                    ->icon('heroicon-m-trash')
                    ->tooltip(__('questionnaire.actions.delete'))
                    ->visible(static fn (QuestionnaireAnswer $record, mixed $livewire): bool => self::canDelete($record)
                        && ! self::isRecordOrLivewireLocked($record, $livewire))
                    ->requiresConfirmation()
                    ->modalIcon(Heroicon::OutlinedTrash)
                    ->modalHeading(__('questionnaire.answers.modals.delete_heading'))
                    ->modalDescription(__('questionnaire.answers.modals.delete_description'))
                    ->modalCancelActionLabel(__('questionnaire.actions.cancel'))
                    ->before(static function (QuestionnaireAnswer $record, DeleteAction $action): void {
                        if (self::isRecordLocked($record)) {
                            Notification::make()
                                ->warning()
                                ->title(__('questionnaire.validation.period_locked'))
                                ->send();

                            $action->halt();
                        }
                    })
                    ->successNotificationTitle(__('questionnaire.answers.notifications.deleted')),
            ])
            ->emptyStateHeading(__('questionnaire.answers.empty_table'));
    }

    public static function getPages(): array
    {
        return [
            'index' => ListQuestionnaireAnswers::route('/'),
        ];
    }

    private static function isRecordOrLivewireLocked(QuestionnaireAnswer $record, mixed $livewire): bool
    {
        if ($livewire instanceof ListQuestionnaireAnswers) {
            return $livewire->isLocked;
        }

        return self::isRecordLocked($record);
    }

    private static function isRecordLocked(QuestionnaireAnswer $record): bool
    {
        return app(QuestionnaireMasterService::class)->isPeriodLockedByResponses(
            (int) $record->ref_academic_period_id,
            (int) $record->education_level_id,
        );
    }
}
