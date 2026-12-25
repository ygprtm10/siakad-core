<?php

namespace App\Filament\Academic\Resources\LectureClasses\Pages;

use App\Filament\Academic\Resources\LectureClasses\LectureClassResource;
use App\Models\Academic\LectureClass;
use App\Services\Academic\LectureClassRosterService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Livewire\Attributes\Computed;

/**
 * Record Sub-Navigation Page inside LectureClassResource:
 * Kontrak Kuliah ({record}/kontrak-kuliah).
 *
 * Provides View and Edit modes for the class learning contract content
 * (Filament 5 RichEditor) and optional PDF contract document (FileUpload, max 2 MB).
 */
class ManageLectureClassContract extends Page
{
    use InteractsWithRecord;

    protected static string $resource = LectureClassResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected string $view = 'filament.academic.pages.lecture-classes.manage-lecture-class-contract';

    public bool $isEditing = false;

    /**
     * Edit-mode form state bound to $this->form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $editData = [];

    /**
     * Logic-free hydrated summary strip payload.
     *
     * @var array<string, mixed>
     */
    public array $summaryViewData = [];

    /**
     * Logic-free view payload for contract metadata.
     *
     * @var array{
     *     has_content: bool,
     *     document_url: ?string,
     *     document_filename: ?string
     * }
     */
    public array $contractMeta = [
        'has_content' => false,
        'document_url' => null,
        'document_filename' => null,
    ];

    public static function getNavigationLabel(): string
    {
        return __('academic.class_data.class_contract.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.class_data.class_contract.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('academic.class_data.class_contract.subheading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.class_data.class_contract.navigation_label');
    }

    /**
     * Authorize access using the parent LectureClassResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof LectureClass) {
            return false;
        }

        return LectureClassResource::canView($record);
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->refreshViewData();
    }

    /**
     * Determine whether the authenticated user can modify the class contract.
     */
    public function canManage(): bool
    {
        return $this->record instanceof LectureClass
            && LectureClassResource::canEdit($this->record);
    }

    /**
     * Compute sanitized HTML output for View Mode without any Blade @php blocks.
     */
    #[Computed]
    public function sanitizedContractHtml(): ?HtmlString
    {
        if (! $this->record instanceof LectureClass) {
            return null;
        }

        $raw = trim((string) ($this->record->contract_content ?? ''));

        if ($raw === '' || trim(strip_tags($raw)) === '') {
            return null;
        }

        return str($raw)->sanitizeHtml()->toHtmlString();
    }

    /**
     * Enter Edit Mode and hydrate the contract RichEditor and FileUpload fields.
     */
    public function startEditing(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->form->fill([
            'contract_content' => $class->contract_content,
            'contract_document_path' => $class->contract_document_path,
        ]);

        $this->isEditing = true;
    }

    /**
     * Discard unsaved changes and return to View Mode.
     */
    public function cancelEditing(): void
    {
        $this->isEditing = false;
        $this->editData = [];
        $this->refreshViewData();
    }

    /**
     * Save contract content and PDF document path, then return to View Mode.
     */
    public function saveContract(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var LectureClass $class */
        $class = $this->record;
        $state = $this->form->getState();

        $rawContent = is_string($state['contract_content'] ?? null)
            ? trim($state['contract_content'])
            : '';

        $normalizedContent = $rawContent !== '' && trim(strip_tags($rawContent)) !== ''
            ? $rawContent
            : null;

        $documentPath = is_string($state['contract_document_path'] ?? null) && trim($state['contract_document_path']) !== ''
            ? trim($state['contract_document_path'])
            : null;

        $class->update([
            'contract_content' => $normalizedContent,
            'contract_document_path' => $documentPath,
        ]);

        $this->isEditing = false;
        $this->editData = [];
        $this->refreshViewData();

        Notification::make()
            ->success()
            ->title(__('academic.class_data.class_contract.notifications.saved'))
            ->send();
    }

    /**
     * Register all header actions unconditionally and toggle visibility via ->visible(...).
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.class_data.class_contract.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => LectureClassResource::getUrl('index')),

            Action::make('editContract')
                ->label(__('academic.class_data.class_contract.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (): bool => ! $this->isEditing && $this->canManage())
                ->action(fn () => $this->startEditing()),

            Action::make('saveContract')
                ->label(__('academic.class_data.class_contract.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->isEditing && $this->canManage())
                ->action(fn () => $this->saveContract()),

            Action::make('cancelEditContract')
                ->label(__('academic.class_data.class_contract.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('warning')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
        ];
    }

    /**
     * Native Filament 5 Edit Mode schema: RichEditor + PDF FileUpload (max 2 MB).
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('editData')
            ->components([
                RichEditor::make('contract_content')
                    ->label(__('academic.class_data.class_contract.fields.contract_content'))
                    ->toolbarButtons([
                        ['h2', 'h3', 'bold', 'italic', 'underline'],
                        ['bulletList', 'orderedList'],
                        ['undo', 'redo'],
                    ])
                    ->nullable()
                    ->columnSpanFull(),

                FileUpload::make('contract_document_path')
                    ->label(__('academic.class_data.class_contract.fields.contract_document'))
                    ->disk('public')
                    ->directory('lecture-contracts')
                    ->visibility('public')
                    ->acceptedFileTypes(['application/pdf'])
                    ->maxSize(2048)
                    ->helperText(__('academic.class_data.class_contract.helpers.document_pdf'))
                    ->downloadable()
                    ->openable()
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }

    /**
     * Reload the backing LectureClass record and rebuild logic-free view payloads.
     */
    private function refreshViewData(): void
    {
        /** @var LectureClass $class */
        $class = $this->record;
        $class->refresh();
        $this->record = $class;

        $this->summaryViewData = app(LectureClassRosterService::class)->buildClassSummaryViewData($class);

        $rawContent = trim((string) ($class->contract_content ?? ''));

        $this->contractMeta = [
            'has_content' => $rawContent !== '' && trim(strip_tags($rawContent)) !== '',
            'document_url' => $class->contract_document_url,
            'document_filename' => $class->contract_document_filename,
        ];
    }
}
