<?php

namespace App\Filament\Finance\Resources\Discounts\Pages;

use App\Filament\Finance\Resources\Discounts\DiscountResource;
use App\Services\Finance\DiscountExcelService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Discount list with a private, temporary workbook upload.
 */
class ListDiscounts extends ListRecords
{
    protected static string $resource = DiscountResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label(__('discounts.actions.add'))
                ->icon(Heroicon::Plus)
                ->url(DiscountResource::getUrl('create')),
            Action::make('importDiscounts')
                ->visible(fn (): bool => DiscountResource::canCreate())
                ->label(__('discounts.actions.import'))
                ->color('info')
                ->modalHeading(__('discounts.import.title'))
                ->modalSubmitActionLabel(__('discounts.actions.import'))
                ->modalSubmitAction(fn (Action $action) => $action->color('primary'))
                ->modalCancelActionLabel(__('discounts.actions.cancel'))
                ->schema([
                    FileUpload::make('file')
                        ->label(__('discounts.import.file'))
                        ->disk('local')->directory('imports/discounts')->visibility('private')
                        ->preventFilePathTampering()
                        ->acceptedFileTypes([DiscountExcelService::MIME_TYPE])
                        ->maxSize(5120)->required()
                        ->validationMessages(__('discounts.import.upload_messages'))
                        ->helperText(__('discounts.import.help'))
                        ->hintAction(Action::make('downloadTemplate')
                            ->label(__('discounts.import.download'))
                            ->icon(Heroicon::ArrowDownTray)
                            ->url(route('filament.finance.discounts.import-template'))),
                ])
                ->action(function (array $data, DiscountExcelService $excel): void {
                    $disk = Storage::disk('local');

                    try {
                        $result = $excel->import($disk->path($data['file']));
                    } catch (Throwable $exception) {
                        report($exception);
                        Notification::make()->danger()->title(__('discounts.import.failed'))->send();

                        return;
                    } finally {
                        $disk->delete($data['file']);
                    }

                    $notification = Notification::make()->title(__('discounts.import.summary', [
                        'imported' => $result['imported'],
                        'skipped' => $result['skipped'],
                    ]));

                    if ($result['errors']) {
                        $notification->warning()->persistent()->body(implode('<br>', $result['errors']));
                    } else {
                        $notification->success();
                    }

                    $notification->send();
                    $this->resetTable();
                }),
        ];
    }
}
