<?php

namespace App\Filament\Admission\Pages;

use App\Enums\AdmissionDocumentStage;
use App\Enums\ApplicantStatus;
use App\Enums\DocumentVerificationStatus;
use App\Models\Admission\Applicant;
use App\Models\Admission\ApplicantDocument;
use App\Models\Admission\DocumentType;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

/**
 * Applicant document upload and verification status page on /admission.
 */
class AdmissionDocumentsPage extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentArrowUp;

    protected static ?int $navigationSort = 2;

    protected static bool $shouldRegisterNavigation = false;

    public static function getNavigationLabel(): string
    {
        return __('admission.portal.documents.navigation_label');
    }

    public function getTitle(): string
    {
        return __('admission.portal.documents.title');
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedTable::make(),
        ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('upload_document')
                ->label(__('admission.portal.documents.upload_action'))
                ->icon(Heroicon::OutlinedArrowUpTray)
                ->visible(fn (): bool => $this->getCurrentApplicant() !== null)
                ->form([
                    Select::make('document_type_id')
                        ->label(__('admission.documents.fields.document_type'))
                        ->options(function (): array {
                            $applicant = $this->getCurrentApplicant();
                            $stages = [AdmissionDocumentStage::Registration->value];

                            if ($applicant !== null && in_array($applicant->status, [ApplicantStatus::Passed, ApplicantStatus::Enrolled], true)) {
                                $stages[] = AdmissionDocumentStage::Reregistration->value;
                            }

                            return DocumentType::query()
                                ->where('is_active', true)
                                ->whereIn('stage', $stages)
                                ->orderBy('stage')
                                ->orderBy('name')
                                ->pluck('name', 'id')
                                ->all();
                        })
                        ->required(),
                    FileUpload::make('file_path')
                        ->label(__('admission.documents.fields.file'))
                        ->directory('admission-documents')
                        ->acceptedFileTypes(['application/pdf', 'image/jpeg', 'image/png'])
                        ->maxSize(4096)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    $applicant = $this->getCurrentApplicant();

                    if ($applicant === null) {
                        return;
                    }

                    ApplicantDocument::query()->updateOrCreate(
                        [
                            'applicant_id' => $applicant->getKey(),
                            'document_type_id' => (int) $data['document_type_id'],
                        ],
                        [
                            'file_path' => $data['file_path'],
                            'original_file_name' => basename((string) $data['file_path']),
                            'verification_status' => DocumentVerificationStatus::Pending,
                            'rejection_note' => null,
                            'verified_by' => null,
                            'verified_at' => null,
                        ],
                    );

                    Notification::make()
                        ->title(__('admission.notifications.document_uploaded'))
                        ->success()
                        ->send();
                }),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(function (): Builder {
                $applicant = $this->getCurrentApplicant();

                return ApplicantDocument::query()
                    ->with('documentType')
                    ->where('applicant_id', $applicant?->getKey() ?? 0);
            })
            ->columns([
                TextColumn::make('documentType.name')
                    ->label(__('admission.documents.fields.document_type')),
                TextColumn::make('documentType.stage')
                    ->label(__('admission.document_types.fields.stage'))
                    ->badge(),
                TextColumn::make('verification_status')
                    ->label(__('admission.documents.fields.verification_status'))
                    ->badge(),
                TextColumn::make('rejection_note')
                    ->label(__('admission.documents.fields.rejection_note'))
                    ->placeholder('-'),
                TextColumn::make('updated_at')
                    ->label(__('admission.documents.fields.uploaded_at'))
                    ->dateTime(),
            ]);
    }

    /**
     * Resolve the currently authenticated user's applicant record.
     */
    private function getCurrentApplicant(): ?Applicant
    {
        $user = Auth::user();

        if (! $user instanceof User) {
            return null;
        }

        return Applicant::query()->where('user_id', $user->getKey())->first();
    }
}
