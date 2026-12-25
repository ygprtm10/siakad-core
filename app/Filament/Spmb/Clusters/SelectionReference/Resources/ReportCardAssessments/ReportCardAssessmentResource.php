<?php

namespace App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments;

use App\Enums\ReportCardAssessmentCategory;
use App\Filament\Spmb\Clusters\SelectionReference\Resources\ReportCardAssessments\Pages\ManageReportCardAssessments;
use App\Filament\Spmb\Clusters\SelectionReferenceCluster;
use App\Models\Reference\RefReportCardAssessment;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Modal-driven master reference resource for SPMB Report Card Assessments (Penilaian Rapor)
 * inside the Selection Reference cluster.
 */
class ReportCardAssessmentResource extends Resource
{
    protected static ?string $cluster = SelectionReferenceCluster::class;

    protected static ?string $model = RefReportCardAssessment::class;

    protected static ?string $slug = 'report-card-assessments';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentChartBar;

    protected static ?int $navigationSort = 6;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationLabel(): string
    {
        return __('spmb.selection_references.report_card_assessments.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('spmb.selection_references.report_card_assessments.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('spmb.selection_references.report_card_assessments.plural_label');
    }

    /**
     * Eager load the associated school subject to avoid N+1 queries.
     *
     * @return Builder<RefReportCardAssessment>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with('subject');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('spmb.selection_references.report_card_assessments.fields.code'))
                ->required()
                ->maxLength(20)
                ->unique(table: RefReportCardAssessment::class, column: 'code', ignoreRecord: true),
            TextInput::make('name')
                ->label(__('spmb.selection_references.report_card_assessments.fields.name'))
                ->required()
                ->maxLength(120),
            Select::make('assessment_category')
                ->label(__('spmb.selection_references.report_card_assessments.fields.assessment_category'))
                ->options(ReportCardAssessmentCategory::class)
                ->required(),
            Select::make('ref_school_subject_id')
                ->label(__('spmb.selection_references.report_card_assessments.fields.ref_school_subject_id'))
                ->relationship('subject', 'name', modifyQueryUsing: static fn (Builder $query): Builder => $query->orderBy('code'))
                ->searchable()
                ->preload()
                ->nullable(),
            Textarea::make('scoring_notes')
                ->label(__('spmb.selection_references.report_card_assessments.fields.scoring_notes'))
                ->rows(3)
                ->columnSpanFull(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('code')
            ->columns([
                TextColumn::make('code')
                    ->label(__('spmb.selection_references.report_card_assessments.fields.code'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('spmb.selection_references.report_card_assessments.fields.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('assessment_category')
                    ->label(__('spmb.selection_references.report_card_assessments.fields.assessment_category'))
                    ->badge()
                    ->sortable(),
                TextColumn::make('subject.name')
                    ->label(__('spmb.selection_references.report_card_assessments.fields.ref_school_subject_id'))
                    ->placeholder('-')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('scoring_notes')
                    ->label(__('spmb.selection_references.report_card_assessments.fields.scoring_notes'))
                    ->placeholder('-')
                    ->wrap()
                    ->extraAttributes(['class' => 'whitespace-pre-line']),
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
            'index' => ManageReportCardAssessments::route('/'),
        ];
    }
}
