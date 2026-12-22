<?php

namespace App\Livewire\Academic;

use App\Models\Academic\LectureClass;
use App\Models\Academic\LectureClassBatchLog;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;

class LectureClassBatchTable extends TableWidget
{
    protected static bool $isLazy = false;

    #[Locked]
    public string $type;

    public function table(Table $table): Table
    {
        Gate::authorize('viewAny', LectureClass::class);
        $sync = $this->type === LectureClassBatchLog::SYNC_DATES;

        return $table
            ->heading(null)
            ->query(LectureClassBatchLog::query()->where('type', $this->type)
                ->with(['studyProgram', 'academicPeriod', 'user']))
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('class_batch.time'))->dateTime('d/m/Y H:i:s'),
                TextColumn::make('scope')->label(__('class_batch.scope'))->wrap()
                    ->state(fn (LectureClassBatchLog $record) => ($record->studyProgram?->formatted_name ?? '—').' / '.($record->academicPeriod?->name ?? '—')),
                TextColumn::make('user.name')->label(__('class_batch.'.($sync ? 'executed_by' : 'uploaded_by')))->placeholder('—'),
                TextColumn::make('total_count')->label(__('class_batch.total')),
                TextColumn::make('success_count')->label(__('class_batch.success'))->badge()->color('success'),
                TextColumn::make('skipped_count')->label(__('class_batch.skipped'))->badge()->color('warning')->visible($sync),
                TextColumn::make('failed_count')->label(__('class_batch.failed'))->badge()->color('danger'),
                TextColumn::make('notes')->label(__('class_batch.notes'))->wrap(),
                TextColumn::make('duration_ms')->label(__('class_batch.duration'))->suffix(' ms'),
            ])
            ->recordActionsColumnLabel(__('class_batch.actions'))
            ->recordActions([
                Action::make('details')->label(__('class_batch.details'))->button()->color('info')
                    ->visible(fn (LectureClassBatchLog $record) => filled($record->error_details))
                    ->schema([
                        TextEntry::make('error_details')->hiddenLabel()->listWithLineBreaks()->bulleted(),
                    ])->modalSubmitAction(false)->modalCancelActionLabel(__('class_batch.close')),
            ])
            ->emptyStateHeading(__('class_batch.'.($sync ? 'empty_sync' : 'empty_import')));
    }
}
