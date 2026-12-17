<?php

namespace App\Filament\Academic\Clusters\ReportTemplate\Pages;

use App\Enums\UserRole;
use App\Filament\Academic\Clusters\ReportTemplateCluster;
use App\Models\User;
use App\Services\Academic\ReportTemplateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Native Filament 5 single-record template editor for SIM Akademik
 * Data Pelengkap > Template Laporan > Surat Keterangan Aktif (list-templatesurataktif).
 *
 * @property-read Schema $form
 */
class ManageActiveStudentLetterTemplate extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $cluster = ReportTemplateCluster::class;

    protected static ?string $slug = 'list-templatesurataktif';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.academic.pages.manage-active-student-letter-template';

    /**
     * Form state bag storing editable RichEditor HTML sections.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('academic.report_templates.active_student_letter.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.report_templates.active_student_letter.title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    public function mount(): void
    {
        $this->fillFormFromDatabase();
    }

    /**
     * Top-right header actions for saving or discarding unsaved template edits.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label(__('academic.report_templates.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->action('save'),
            Action::make('cancel')
                ->label(__('academic.report_templates.actions.cancel'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('warning')
                ->action('cancel'),
        ];
    }

    /**
     * Define the vertical SEVIMA-aligned Filament 5 form schema using native RichEditor fields.
     */
    public function form(Schema $schema): Schema
    {
        $toolbarButtons = $this->editorToolbarButtons();

        return $schema
            ->statePath('data')
            ->components([
                View::make('filament.academic.components.report-template-placeholders-callout')
                    ->viewData(fn (): array => [
                        'placeholders' => app(ReportTemplateService::class)->placeholderReferenceRows(),
                    ]),

                Section::make(__('academic.report_templates.active_student_letter.sections.header'))
                    ->schema([
                        RichEditor::make('header_content')
                            ->label(__('academic.report_templates.active_student_letter.sections.header'))
                            ->hiddenLabel()
                            ->toolbarButtons($toolbarButtons)
                            ->extraInputAttributes(['style' => 'min-height: 10rem;']),
                    ]),

                Section::make(__('academic.report_templates.active_student_letter.sections.opening_sentence'))
                    ->schema([
                        RichEditor::make('opening_sentence')
                            ->label(__('academic.report_templates.active_student_letter.sections.opening_sentence'))
                            ->hiddenLabel()
                            ->toolbarButtons($toolbarButtons)
                            ->extraInputAttributes(['style' => 'min-height: 10rem;']),
                    ]),

                Section::make(__('academic.report_templates.active_student_letter.sections.body'))
                    ->description(__('academic.report_templates.active_student_letter.body_preview.helper'))
                    ->schema([
                        View::make('filament.academic.components.active-student-letter-body-preview'),
                    ]),

                Section::make(__('academic.report_templates.active_student_letter.sections.closing_sentence'))
                    ->schema([
                        RichEditor::make('closing_sentence')
                            ->label(__('academic.report_templates.active_student_letter.sections.closing_sentence'))
                            ->hiddenLabel()
                            ->toolbarButtons($toolbarButtons)
                            ->extraInputAttributes(['style' => 'min-height: 10rem;']),
                    ]),
            ]);
    }

    /**
     * Validate and save the RichEditor HTML sections to the active_student_letter row.
     */
    public function save(): void
    {
        $state = $this->form->getState();

        $template = app(ReportTemplateService::class)->updateActiveStudentLetterTemplate([
            'header_content' => isset($state['header_content']) ? (string) $state['header_content'] : null,
            'opening_sentence' => isset($state['opening_sentence']) ? (string) $state['opening_sentence'] : null,
            'closing_sentence' => isset($state['closing_sentence']) ? (string) $state['closing_sentence'] : null,
        ]);

        $this->form->fill([
            'header_content' => $template->header_content,
            'opening_sentence' => $template->opening_sentence,
            'closing_sentence' => $template->closing_sentence,
        ]);

        Notification::make()
            ->success()
            ->title(__('academic.report_templates.notifications.saved'))
            ->send();
    }

    /**
     * Reload persisted template values from the database to discard unsaved edits.
     */
    public function cancel(): void
    {
        $this->fillFormFromDatabase();

        Notification::make()
            ->info()
            ->title(__('academic.report_templates.notifications.cancelled'))
            ->send();
    }

    /**
     * Hydrate the form state directly from the persisted active student letter template record.
     */
    private function fillFormFromDatabase(): void
    {
        $template = app(ReportTemplateService::class)->getActiveStudentLetterTemplate();

        $this->form->fill([
            'header_content' => $template->header_content,
            'opening_sentence' => $template->opening_sentence,
            'closing_sentence' => $template->closing_sentence,
        ]);
    }

    /**
     * Verified native Filament 5 RichEditor toolbar buttons (no third-party editor packages).
     *
     * @return list<list<string>>
     */
    private function editorToolbarButtons(): array
    {
        return [
            ['undo', 'redo'],
            ['bold', 'italic', 'underline', 'strike'],
            ['h1', 'h2', 'h3', 'paragraph'],
            ['alignStart', 'alignCenter', 'alignEnd', 'alignJustify'],
            ['bulletList', 'orderedList'],
            ['link', 'blockquote', 'horizontalRule', 'clearFormatting'],
        ];
    }
}
