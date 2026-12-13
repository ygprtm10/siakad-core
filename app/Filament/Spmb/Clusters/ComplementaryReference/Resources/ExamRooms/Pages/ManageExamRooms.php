<?php

namespace App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms\Pages;

use App\Filament\Spmb\Clusters\ComplementaryReference\Resources\ExamRooms\ExamRoomResource;
use App\Services\Admission\ExamRoomGeneratorService;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ManageRecords;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;

/**
 * Modal management page for SPMB Exam Rooms (Ruang) with batch sequential room generator.
 */
class ManageExamRooms extends ManageRecords
{
    protected static string $resource = ExamRoomResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label(__('spmb.complementary_references.exam_rooms.actions.generate'))
                ->icon(Heroicon::OutlinedSparkles)
                ->color('success')
                ->modalHeading(__('spmb.complementary_references.exam_rooms.generate_modal.heading'))
                ->modalDescription(__('spmb.complementary_references.exam_rooms.generate_modal.description'))
                ->modalSubmitActionLabel(__('spmb.complementary_references.exam_rooms.actions.generate'))
                ->schema([
                    Grid::make(2)
                        ->schema([
                            TextInput::make('code_prefix')
                                ->label(__('spmb.complementary_references.exam_rooms.generate_modal.fields.code_prefix'))
                                ->placeholder(__('spmb.complementary_references.exam_rooms.generate_modal.placeholders.code_prefix'))
                                ->maxLength(10),
                            TextInput::make('name_prefix')
                                ->label(__('spmb.complementary_references.exam_rooms.generate_modal.fields.name_prefix'))
                                ->default('Ruang ')
                                ->maxLength(80),
                            TextInput::make('start_number')
                                ->label(__('spmb.complementary_references.exam_rooms.generate_modal.fields.start_number'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(9999)
                                ->default(1)
                                ->required(),
                            TextInput::make('room_count')
                                ->label(__('spmb.complementary_references.exam_rooms.generate_modal.fields.room_count'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(200)
                                ->default(10)
                                ->required(),
                            TextInput::make('capacity')
                                ->label(__('spmb.complementary_references.exam_rooms.generate_modal.fields.capacity'))
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->default(20)
                                ->required()
                                ->columnSpanFull(),
                        ]),
                ])
                ->action(static function (array $data): void {
                    $result = app(ExamRoomGeneratorService::class)->generate(
                        codePrefix: isset($data['code_prefix']) ? (string) $data['code_prefix'] : null,
                        namePrefix: isset($data['name_prefix']) ? (string) $data['name_prefix'] : 'Ruang ',
                        startNumber: (int) ($data['start_number'] ?? 1),
                        roomCount: (int) ($data['room_count'] ?? 10),
                        capacity: (int) ($data['capacity'] ?? 20),
                    );

                    Notification::make()
                        ->success()
                        ->title(__('spmb.complementary_references.exam_rooms.notifications.generated_title'))
                        ->body(__('spmb.complementary_references.exam_rooms.notifications.generated_body', [
                            'total' => $result['total'],
                            'created' => $result['created'],
                            'updated' => $result['updated'],
                        ]))
                        ->send();
                }),
            CreateAction::make()
                ->label(__('spmb.complementary_references.actions.create'))
                ->icon(Heroicon::OutlinedPlus),
        ];
    }
}
