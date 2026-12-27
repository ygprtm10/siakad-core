<?php

namespace App\Filament\Academic\Resources\YudisiumValidations\Pages;

use App\Filament\Academic\Resources\YudisiumValidations\YudisiumValidationResource;
use App\Models\Academic\YudisiumApplication;
use App\Models\Academic\YudisiumApplicationDocument;
use App\Services\Academic\YudisiumService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;

/**
 * Detail page for SIM Akademik Perkuliahan > Data Yudisium > Validasi Pengajuan Yudisium:
 * Detail Berkas Pengajuan Yudisium (slug: list-validasiyudisium/{record}).
 *
 * Displays:
 * - Conditional warning callout when is_participant === true
 * - Data Yudisium 2-column read-only summary
 * - Berkas Persyaratan Yudisium neutral fi-ta-* table with FileUpload modal, Delete confirmation modal,
 *   Status Verifikasi native Filament select, and Keterangan Revisi native Filament input
 * - Upload KTP dan Pas Foto 2-column cards with verification status, preview, FileUpload image modal,
 *   Delete confirmation modal, and Terakhir Diubah timestamps.
 */
class ViewYudisiumApplication extends Page
{
    use InteractsWithRecord;

    protected static string $resource = YudisiumValidationResource::class;

    protected string $view = 'filament.academic.pages.yudisium.view-yudisium-application';

    public bool $isParticipant = false;

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $summaryLeft = [];

    /**
     * @var list<array{label: string, value: string, badge: ?string}>
     */
    public array $summaryRight = [];

    /**
     * @var list<array<string, mixed>>
     */
    public array $documentRows = [];

    /**
     * @var array<string, array<string, mixed>>
     */
    public array $identityCards = [];

    /**
     * @var array<string, string>
     */
    public array $statusOptions = [];

    /**
     * Mutable per-document form state keyed by yudisium_application_documents.id.
     *
     * @var array<int, array{verification_status: string, revision_notes: string}>
     */
    public array $documentForms = [];

    /**
     * Mutable KTP and Passport Photo verification statuses.
     *
     * @var array{ktp_verification_status: string, photo_verification_status: string}
     */
    public array $identityForms = [
        'ktp_verification_status' => YudisiumApplication::STATUS_DRAFT,
        'photo_verification_status' => YudisiumApplication::STATUS_DRAFT,
    ];

    public function getTitle(): string|Htmlable
    {
        return __('yudisium.detail.title');
    }

    public function getBreadcrumb(): string
    {
        return __('yudisium.detail.breadcrumb');
    }

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
        $this->mountCanAuthorizeAccess();

        $this->statusOptions = YudisiumService::verificationStatusOptions();
        $this->loadDetailState();
    }

    public function canManage(): bool
    {
        return $this->record instanceof YudisiumApplication
            && YudisiumValidationResource::canManage();
    }

    /**
     * Persist per-document verification statuses, revision notes, and KTP/Photo statuses atomically.
     */
    public function saveVerification(): void
    {
        abort_unless($this->canManage(), 403);

        /** @var YudisiumApplication $application */
        $application = $this->record;

        app(YudisiumService::class)->saveApplicationVerification(
            application: $application,
            documentsState: $this->documentForms,
            identityState: $this->identityForms,
            userId: Auth::id(),
        );

        $this->record = $application->fresh() ?? $application;
        $this->loadDetailState();

        Notification::make()
            ->success()
            ->title(__('yudisium.detail.notifications.verification_saved'))
            ->send();
    }

    /**
     * Native Filament 5 FileUpload modal action for a Berkas Persyaratan Yudisium row.
     */
    public function uploadDocumentFileAction(): Action
    {
        return Action::make('uploadDocumentFile')
            ->label(__('yudisium.actions.upload_file'))
            ->icon('heroicon-m-pencil-square')
            ->color('info')
            ->modalWidth('lg')
            ->modalHeading(function (array $arguments): string {
                $doc = $this->findOwnedDocument((int) ($arguments['documentId'] ?? 0));

                return __('yudisium.detail.upload_modals.document_heading', [
                    'name' => (string) ($doc?->requirement?->name ?? '-'),
                ]);
            })
            ->modalSubmitActionLabel(__('yudisium.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('yudisium.actions.cancel'))
            ->fillForm(function (array $arguments): array {
                $doc = $this->findOwnedDocument((int) ($arguments['documentId'] ?? 0));

                return [
                    'file_path' => $doc?->file_path,
                    'original_filename' => $doc?->original_filename,
                ];
            })
            ->schema([
                FileUpload::make('file_path')
                    ->label(__('yudisium.detail.upload_modals.document_field'))
                    ->disk('public')
                    ->directory('yudisium-documents')
                    ->storeFileNamesIn('original_filename')
                    ->acceptedFileTypes([
                        'application/pdf',
                        'image/jpeg',
                        'image/png',
                    ])
                    ->maxSize(5120)
                    ->helperText(__('yudisium.detail.upload_modals.document_helper'))
                    ->downloadable()
                    ->openable()
                    ->required(),
            ])
            ->action(function (array $data, array $arguments): void {
                abort_unless($this->canManage(), 403);

                $doc = $this->findOwnedDocument((int) ($arguments['documentId'] ?? 0));
                if (! $doc instanceof YudisiumApplicationDocument) {
                    return;
                }

                $filePath = filled($data['file_path'] ?? null) ? trim((string) $data['file_path']) : null;
                $originalName = filled($data['original_filename'] ?? null)
                    ? trim((string) $data['original_filename'])
                    : null;

                app(YudisiumService::class)->updateDocumentFile($doc, $filePath, $originalName);

                $this->loadDetailState();

                Notification::make()
                    ->success()
                    ->title(__('yudisium.detail.notifications.document_uploaded'))
                    ->send();
            });
    }

    /**
     * Native Filament 5 confirmation modal action to clear an uploaded requirement file.
     */
    public function deleteDocumentFileAction(): Action
    {
        return Action::make('deleteDocumentFile')
            ->label(__('yudisium.actions.delete_file'))
            ->icon('heroicon-m-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('yudisium.detail.upload_modals.delete_document_heading'))
            ->modalDescription(__('yudisium.detail.upload_modals.delete_document_description'))
            ->modalCancelActionLabel(__('yudisium.actions.cancel'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $doc = $this->findOwnedDocument((int) ($arguments['documentId'] ?? 0));
                if (! $doc instanceof YudisiumApplicationDocument) {
                    return;
                }

                app(YudisiumService::class)->updateDocumentFile($doc, null, null);

                $this->loadDetailState();

                Notification::make()
                    ->success()
                    ->title(__('yudisium.detail.notifications.document_deleted'))
                    ->send();
            });
    }

    /**
     * Native Filament 5 FileUpload image modal action for Upload KTP or Upload Pas Foto.
     */
    public function uploadIdentityFileAction(): Action
    {
        return Action::make('uploadIdentityFile')
            ->label(__('yudisium.actions.upload_file'))
            ->icon('heroicon-m-pencil-square')
            ->color('info')
            ->modalWidth('lg')
            ->modalHeading(static function (array $arguments): string {
                $type = (string) ($arguments['type'] ?? 'ktp');

                return $type === 'photo'
                    ? __('yudisium.detail.upload_modals.photo_heading')
                    : __('yudisium.detail.upload_modals.ktp_heading');
            })
            ->modalSubmitActionLabel(__('yudisium.actions.save'))
            ->modalSubmitAction(static fn (Action $action): Action => $action->color('success')->icon(Heroicon::OutlinedCheck))
            ->modalCancelActionLabel(__('yudisium.actions.cancel'))
            ->fillForm(function (array $arguments): array {
                /** @var YudisiumApplication $application */
                $application = $this->record;
                $type = (string) ($arguments['type'] ?? 'ktp');

                return [
                    'file_path' => $type === 'photo' ? $application->photo_file_path : $application->ktp_file_path,
                ];
            })
            ->schema([
                FileUpload::make('file_path')
                    ->label(static function (array $arguments): string {
                        $type = (string) ($arguments['type'] ?? 'ktp');

                        return $type === 'photo'
                            ? __('yudisium.detail.upload_modals.photo_field')
                            : __('yudisium.detail.upload_modals.ktp_field');
                    })
                    ->disk('public')
                    ->directory('yudisium-identity')
                    ->image()
                    ->maxSize(2048)
                    ->helperText(__('yudisium.detail.upload_modals.image_helper'))
                    ->downloadable()
                    ->openable()
                    ->required(),
            ])
            ->action(function (array $data, array $arguments): void {
                abort_unless($this->canManage(), 403);

                $type = (string) ($arguments['type'] ?? '');
                if (! in_array($type, ['ktp', 'photo'], true)) {
                    return;
                }

                /** @var YudisiumApplication $application */
                $application = $this->record;
                $filePath = filled($data['file_path'] ?? null) ? trim((string) $data['file_path']) : null;

                app(YudisiumService::class)->updateIdentityFile($application, $type, $filePath);

                $this->record = $application->fresh() ?? $application;
                $this->loadDetailState();

                Notification::make()
                    ->success()
                    ->title(__('yudisium.detail.notifications.identity_uploaded'))
                    ->send();
            });
    }

    /**
     * Native Filament 5 confirmation modal action to clear KTP or Passport Photo image.
     */
    public function deleteIdentityFileAction(): Action
    {
        return Action::make('deleteIdentityFile')
            ->label(__('yudisium.actions.delete_file'))
            ->icon('heroicon-m-trash')
            ->color('danger')
            ->requiresConfirmation()
            ->modalIcon(Heroicon::OutlinedTrash)
            ->modalHeading(__('yudisium.detail.upload_modals.delete_identity_heading'))
            ->modalDescription(__('yudisium.detail.upload_modals.delete_identity_description'))
            ->modalCancelActionLabel(__('yudisium.actions.cancel'))
            ->action(function (array $arguments): void {
                abort_unless($this->canManage(), 403);

                $type = (string) ($arguments['type'] ?? '');
                if (! in_array($type, ['ktp', 'photo'], true)) {
                    return;
                }

                /** @var YudisiumApplication $application */
                $application = $this->record;

                app(YudisiumService::class)->updateIdentityFile($application, $type, null);

                $this->record = $application->fresh() ?? $application;
                $this->loadDetailState();

                Notification::make()
                    ->success()
                    ->title(__('yudisium.detail.notifications.identity_deleted'))
                    ->send();
            });
    }

    /**
     * Register ALL header actions unconditionally.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('yudisium.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => YudisiumValidationResource::getUrl('index', panel: 'academic')),

            Action::make('save')
                ->label(__('yudisium.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('success')
                ->visible(fn (): bool => $this->canManage())
                ->action('saveVerification'),
        ];
    }

    /**
     * Reload detail view-model and mutable Livewire form states from YudisiumService.
     */
    protected function loadDetailState(): void
    {
        /** @var YudisiumApplication $application */
        $application = $this->record;

        $payload = app(YudisiumService::class)->buildApplicationDetailViewData($application);

        $this->isParticipant = (bool) $payload['is_participant'];
        $this->summaryLeft = $payload['summary_left'];
        $this->summaryRight = $payload['summary_right'];
        $this->documentRows = $payload['documents'];
        $this->identityCards = $payload['identity'];

        $forms = [];
        foreach ($this->documentRows as $row) {
            $docId = (int) $row['id'];
            $forms[$docId] = [
                'verification_status' => (string) $row['verification_status'],
                'revision_notes' => (string) $row['revision_notes'],
            ];
        }
        $this->documentForms = $forms;

        $this->identityForms = [
            'ktp_verification_status' => (string) ($this->identityCards['ktp']['verification_status'] ?? YudisiumApplication::STATUS_DRAFT),
            'photo_verification_status' => (string) ($this->identityCards['photo']['verification_status'] ?? YudisiumApplication::STATUS_DRAFT),
        ];
    }

    /**
     * Look up a requirement document strictly scoped to the currently viewed application.
     */
    protected function findOwnedDocument(int $documentId): ?YudisiumApplicationDocument
    {
        if ($documentId <= 0 || ! $this->record instanceof YudisiumApplication) {
            return null;
        }

        return YudisiumApplicationDocument::query()
            ->with('requirement')
            ->where('yudisium_application_id', (int) $this->record->getKey())
            ->whereKey($documentId)
            ->first();
    }
}
