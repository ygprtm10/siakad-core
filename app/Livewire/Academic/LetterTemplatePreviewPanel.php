<?php

namespace App\Livewire\Academic;

use App\Models\Academic\LetterTemplate;
use App\Services\Academic\LetterTemplateService;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\RepeatableEntry\TableColumn as InfolistTableColumn;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Actions as SchemaActions;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Native Filament 5 interactive preview panel embedded on ViewLetterTemplate
 * providing Pengaturan Preview (Mahasiswa + Periode Akademik) and live Preview output
 * with DomPDF streaming and .docx download actions.
 *
 * @property-read Schema $previewSchema
 */
class LetterTemplatePreviewPanel extends Component implements HasActions, HasSchemas
{
    use InteractsWithActions;
    use InteractsWithSchemas;

    public int $letterTemplateId = 0;

    /**
     * Reactive selector state for previewing template variables.
     *
     * @var array<string, mixed>|null
     */
    public ?array $previewData = [];

    public function mount(int $letterTemplateId): void
    {
        $this->letterTemplateId = $letterTemplateId;

        $service = app(LetterTemplateService::class);
        $studentOptions = $service->getPreviewStudentOptions();
        $firstStudentId = array_key_first($studentOptions);

        $this->previewSchema->fill([
            'student_id' => $firstStudentId !== null ? (string) $firstStudentId : null,
            'period_id' => $service->resolveDefaultPreviewPeriodId() !== null
                ? (string) $service->resolveDefaultPreviewPeriodId()
                : null,
        ]);
    }

    /**
     * Build the Pengaturan Preview and Preview sections using 100% native Filament 5 Schema components.
     */
    public function previewSchema(Schema $schema): Schema
    {
        $service = app(LetterTemplateService::class);
        $template = $this->resolveTemplate();
        $studentOptions = $service->getPreviewStudentOptions();
        $periodOptions = $service->getPreviewPeriodOptions();

        $selectedStudentId = filled($this->previewData['student_id'] ?? null) && ctype_digit((string) $this->previewData['student_id'])
            ? (int) $this->previewData['student_id']
            : null;
        $selectedPeriodId = filled($this->previewData['period_id'] ?? null) && ctype_digit((string) $this->previewData['period_id'])
            ? (int) $this->previewData['period_id']
            : null;

        $previewDocument = $template instanceof LetterTemplate
            ? $service->buildPreviewDocument($template, $selectedStudentId, $selectedPeriodId)
            : null;

        $hasFile = (bool) ($previewDocument['template']['has_file'] ?? false);
        $pdfUrl = $template instanceof LetterTemplate
            ? route('academic.letter-templates.preview-pdf', array_filter([
                'letterTemplate' => $template->getKey(),
                'student_id' => $selectedStudentId,
                'period_id' => $selectedPeriodId,
            ], static fn (mixed $value): bool => $value !== null))
            : '#';
        $downloadUrl = $template instanceof LetterTemplate && $hasFile
            ? route('academic.letter-templates.download', ['letterTemplate' => $template->getKey()])
            : null;

        return $schema
            ->statePath('previewData')
            ->columns(1)
            ->components([
                Section::make(__('academic.letter_templates.sections.preview_settings'))
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->columns(2)
                    ->schema([
                        Select::make('student_id')
                            ->label(__('academic.letter_templates.preview.student'))
                            ->options($studentOptions)
                            ->placeholder(
                                $studentOptions === []
                                    ? __('academic.letter_templates.placeholders.no_students')
                                    : __('academic.letter_templates.placeholders.select_student')
                            )
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live(),
                        Select::make('period_id')
                            ->label(__('academic.letter_templates.preview.period'))
                            ->options($periodOptions)
                            ->placeholder(__('academic.letter_templates.placeholders.select_period'))
                            ->searchable()
                            ->native(false)
                            ->nullable()
                            ->live(),
                    ]),

                Section::make(__('academic.letter_templates.sections.preview'))
                    ->icon(Heroicon::OutlinedDocumentMagnifyingGlass)
                    ->schema([
                        Callout::make(__('academic.letter_templates.preview.font_notice_heading'))
                            ->info()
                            ->description(__('academic.letter_templates.preview.font_notice_description')),

                        Callout::make(__('academic.letter_templates.preview.file_missing_heading'))
                            ->warning()
                            ->description(__('academic.letter_templates.preview.file_missing_description'))
                            ->visible(! $hasFile),

                        SchemaActions::make([
                            Action::make('openPdfPreview')
                                ->label(__('academic.letter_templates.actions.open_pdf_preview'))
                                ->icon(Heroicon::OutlinedDocumentText)
                                ->color('info')
                                ->url($pdfUrl, shouldOpenInNewTab: true)
                                ->visible($template instanceof LetterTemplate),
                            Action::make('downloadDocx')
                                ->label(__('academic.letter_templates.actions.download_template'))
                                ->icon(Heroicon::OutlinedArrowDownTray)
                                ->color('success')
                                ->url($downloadUrl)
                                ->visible($hasFile && $downloadUrl !== null),
                        ]),

                        Section::make(__('academic.letter_templates.preview.summary_heading'))
                            ->compact()
                            ->columns(2)
                            ->schema([
                                TextEntry::make('preview_number')
                                    ->label(__('academic.letter_templates.preview.active_number'))
                                    ->state($previewDocument['numbering']['preview_number'] ?? '-')
                                    ->weight(FontWeight::SemiBold)
                                    ->fontFamily(FontFamily::Mono)
                                    ->copyable(),
                                TextEntry::make('preview_numbering_rule')
                                    ->label(__('academic.letter_templates.numbering.fields.numbering_type'))
                                    ->state(sprintf(
                                        '%s (%s)',
                                        $previewDocument['numbering']['type_label'] ?? '-',
                                        $previewDocument['numbering']['start_date'] ?? '-',
                                    )),
                                TextEntry::make('preview_student_name')
                                    ->label(__('academic.letter_templates.preview.student'))
                                    ->state($previewDocument['student']['full_name'] ?? '-'),
                                TextEntry::make('preview_period_name')
                                    ->label(__('academic.letter_templates.preview.period'))
                                    ->state($previewDocument['period']['name'] ?? '-'),
                            ]),

                        RepeatableEntry::make('preview_resolved_variables')
                            ->label(__('academic.letter_templates.preview.resolved_variables_heading'))
                            ->state($previewDocument['resolved_variables'] ?? [])
                            ->table([
                                InfolistTableColumn::make(__('academic.letter_templates.preview.variable_column'))
                                    ->width('16rem'),
                                InfolistTableColumn::make(__('academic.letter_templates.preview.resolved_value_column')),
                            ])
                            ->schema([
                                TextEntry::make('token')
                                    ->hiddenLabel()
                                    ->badge()
                                    ->color('info')
                                    ->fontFamily(FontFamily::Mono)
                                    ->copyable(),
                                TextEntry::make('value')
                                    ->hiddenLabel()
                                    ->placeholder('-'),
                            ]),
                    ]),
            ]);
    }

    public function render(): View
    {
        return view('livewire.academic.letter-template-preview-panel');
    }

    /**
     * Resolve the LetterTemplate model instance for this preview panel.
     */
    private function resolveTemplate(): ?LetterTemplate
    {
        if ($this->letterTemplateId <= 0) {
            return null;
        }

        return LetterTemplate::query()
            ->with('numberings')
            ->find($this->letterTemplateId);
    }
}
