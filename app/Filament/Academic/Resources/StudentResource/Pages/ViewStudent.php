<?php

namespace App\Filament\Academic\Resources\StudentResource\Pages;

use App\Filament\Academic\Resources\StudentResource;
use App\Models\Academic\Student;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

/**
 * Student profile detail page with 3-column summary header, photo quick-change action, and 5 biodata tabs.
 */
class ViewStudent extends ViewRecord
{
    protected static string $resource = StudentResource::class;

    public function getTitle(): string
    {
        return __('academic.students.view_title');
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('change_photo')
                ->label(__('academic.students.fields.change_photo'))
                ->icon(Heroicon::OutlinedCamera)
                ->color('gray')
                ->modalHeading(__('academic.students.modals.change_photo_heading'))
                ->visible(fn (): bool => StudentResource::canEdit($this->getRecord()))
                ->schema([
                    FileUpload::make('photo_path')
                        ->label(__('academic.students.fields.photo'))
                        ->helperText(__('academic.students.fields.photo_helper'))
                        ->image()
                        ->imageEditor()
                        ->disk('public')
                        ->directory('students/photos')
                        ->maxSize(1024)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    /** @var Student $record */
                    $record = $this->getRecord();
                    $record->update(['photo_path' => $data['photo_path'] ?? null]);

                    Notification::make()
                        ->success()
                        ->title(__('academic.students.notifications.photo_updated'))
                        ->send();
                }),
            EditAction::make(),
            DeleteAction::make()
                ->label(__('academic.students.actions.delete')),
        ];
    }
}
