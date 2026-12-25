<?php

namespace App\Filament\Resources\Admission\Applicants\RelationManagers;

use App\Enums\DocumentVerificationStatus;
use App\Models\Admission\ApplicantDocument;
use App\Models\User;
use App\Services\Admission\ApplicantWorkflowService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * Manages uploaded applicant documents and admin verification/rejection actions.
 */
class DocumentsRelationManager extends RelationManager
{
    protected static string $relationship = 'documents';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admission.documents.plural_label');
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('document_type_id')
                ->label(__('admission.documents.fields.document_type'))
                ->relationship('documentType', 'name')
                ->searchable()
                ->preload()
                ->required(),
            FileUpload::make('file_path')
                ->label(__('admission.documents.fields.file'))
                ->directory('admission-documents')
                ->required(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('documentType.name')
                    ->label(__('admission.documents.fields.document_type'))
                    ->sortable(),
                TextColumn::make('documentType.stage')
                    ->label(__('admission.document_types.fields.stage'))
                    ->badge(),
                TextColumn::make('verification_status')
                    ->label(__('admission.documents.fields.verification_status'))
                    ->badge(),
                TextColumn::make('rejection_note')
                    ->label(__('admission.documents.fields.rejection_note'))
                    ->placeholder('-'),
                TextColumn::make('verified_at')
                    ->label(__('admission.documents.fields.verified_at'))
                    ->dateTime()
                    ->placeholder('-'),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                Action::make('verify_document')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('admission.actions.verify_document'))
                    ->label(__('admission.actions.verify_document'))
                    ->icon(Heroicon::OutlinedCheckCircle)
                    ->color('success')
                    ->visible(static fn (ApplicantDocument $record): bool => $record->verification_status !== DocumentVerificationStatus::Verified)
                    ->action(static function (ApplicantDocument $record): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        app(ApplicantWorkflowService::class)->verifyDocument(
                            $record,
                            $actor,
                            DocumentVerificationStatus::Verified,
                        );

                        Notification::make()
                            ->title(__('admission.notifications.document_verified'))
                            ->success()
                            ->send();
                    }),
                Action::make('reject_document')
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('admission.actions.reject_document'))
                    ->label(__('admission.actions.reject_document'))
                    ->icon(Heroicon::OutlinedXCircle)
                    ->color('danger')
                    ->visible(static fn (ApplicantDocument $record): bool => $record->verification_status !== DocumentVerificationStatus::Rejected)
                    ->form([
                        Textarea::make('rejection_note')
                            ->label(__('admission.documents.fields.rejection_note'))
                            ->required()
                            ->rows(2),
                    ])
                    ->action(static function (ApplicantDocument $record, array $data): void {
                        /** @var User $actor */
                        $actor = Auth::user();

                        app(ApplicantWorkflowService::class)->verifyDocument(
                            $record,
                            $actor,
                            DocumentVerificationStatus::Rejected,
                            $data['rejection_note'],
                        );

                        Notification::make()
                            ->title(__('admission.notifications.document_rejected'))
                            ->warning()
                            ->send();
                    }),
            ]);
    }
}
