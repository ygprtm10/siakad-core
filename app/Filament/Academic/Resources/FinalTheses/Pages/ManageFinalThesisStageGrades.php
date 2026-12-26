<?php

namespace App\Filament\Academic\Resources\FinalTheses\Pages;

use App\Filament\Academic\Resources\FinalTheses\FinalThesisResource;
use App\Models\Academic\FinalThesis;
use App\Services\Academic\FinalThesisService;
use App\Services\Academic\FinalThesisStageGradeService;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Livewire\Attributes\Locked;

class ManageFinalThesisStageGrades extends Page
{
    use InteractsWithRecord;

    protected static string $resource = FinalThesisResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAcademicCap;

    protected string $view = 'filament.academic.pages.final-theses.manage-final-thesis-stage-grades';

    public array $data = [];

    #[Locked]
    public array $original = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.final_theses.stage_grades.title');
    }

    public function getTitle(): string|Htmlable
    {
        return static::getNavigationLabel();
    }

    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        return $record instanceof FinalThesis && FinalThesisResource::canView($record)
            && auth()->user()?->canAccessStudyProgram((int) $record->student?->study_program_id);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();
        $this->original = app(FinalThesisStageGradeService::class)->state($this->record);
        $this->form->fill(['scores' => $this->original['scores'], 'components' => $this->original['components']]);
    }

    public function canManage(): bool
    {
        return $this->record->status === FinalThesis::STATUS_ACTIVE
            && static::canAccess(['record' => $this->record]) && FinalThesisResource::canEdit($this->record);
    }

    public function form(Schema $schema): Schema
    {
        $labels = __('academic.final_theses.stage_grades');
        $fields = [];
        foreach ($this->original['stages'] as $i => $stage) {
            if (! empty($stage['elements'])) {
                $inputs = [];
                foreach ($stage['elements'] as $j => $element) {
                    $inputs[] = TextInput::make("components.$i.$j")
                        ->label($element['name'].' ('.$element['weight_pct'].'%)')
                        ->numeric()->minValue(0)->maxValue(100)->step(0.01);
                }
                $fields[] = Section::make($stage['name'].' ('.$stage['weight_pct'].'%)')
                    ->description(__('academic.thesis_settings.subtotal').' · '.($this->original['scores'][$i] ?? '—'))
                    ->columns(2)->columnSpanFull()->schema($inputs);

                continue;
            }
            $fields[] = TextInput::make("scores.$i")
                ->label($stage['name'])
                ->helperText(($stage['has_exam'] ? $labels['exam'] : $labels['regular'])
                    .' / '.$labels['weight'].' '.$stage['weight_pct'].'%')
                ->numeric()->minValue(0)->maxValue(100)->step(0.01);
        }

        return $schema->statePath('data')->disabled(! $this->canManage())->components([
            Section::make($labels['score'])->columns(2)->schema($fields),
        ]);
    }

    protected function getViewData(): array
    {
        abort_unless(static::canAccess(['record' => $this->record]), 403);

        return [
            'summary' => app(FinalThesisService::class)->buildThesisSummaryHeader($this->record),
            'labels' => __('academic.final_theses.stage_grades'),
            'preview' => app(FinalThesisStageGradeService::class)->preview($this->original),
        ];
    }

    public function save(FinalThesisStageGradeService $service): void
    {
        abort_unless($this->canManage(), 403);
        $data = $this->form->getState();
        $this->record = $service->save($this->record, $data['scores'] ?? [], $this->original, $data['components'] ?? []);
        $this->original = $service->state($this->record);
        $this->form->fill(['scores' => $this->original['scores'], 'components' => $this->original['components']]);
        Notification::make()->success()->title(__('academic.final_theses.stage_grades.saved'))->send();
    }
}
