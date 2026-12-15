<?php

namespace App\Filament\Resources\Gate\Users\Pages;

use App\Filament\Resources\Gate\Users\UserResource;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * Detail view page for a user account (Detail Pengguna (User)) with profile summary and Role Pengguna table.
 */
class ViewUser extends ViewRecord
{
    protected static string $resource = UserResource::class;

    public function getTitle(): string|Htmlable
    {
        return __('gate.users.detail_title');
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('searchUser')
                ->label(__('gate.users.actions.search'))
                ->icon(Heroicon::OutlinedMagnifyingGlass)
                ->color('info')
                ->modalHeading(__('gate.users.actions.search'))
                ->modalSubmitActionLabel(__('gate.users.actions.search_submit'))
                ->schema([
                    Select::make('user_id')
                        ->label(__('gate.users.label'))
                        ->placeholder(__('gate.users.actions.search_placeholder'))
                        ->searchable()
                        ->preload()
                        ->required()
                        ->options(static fn (): array => User::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(static fn (User $user): array => [
                                $user->getKey() => sprintf(
                                    '%s — %s (%s)',
                                    $user->username ?: '-',
                                    $user->name,
                                    $user->email,
                                ),
                            ])
                            ->all()),
                ])
                ->action(function (array $data): void {
                    $this->redirect(UserResource::getUrl('view', ['record' => $data['user_id']]));
                }),
            Action::make('backToList')
                ->label(__('gate.users.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(UserResource::getUrl('index')),
            Action::make('createNew')
                ->label(__('gate.users.actions.create_new'))
                ->icon(Heroicon::OutlinedPlus)
                ->color('success')
                ->url(UserResource::getUrl('create'))
                ->visible(static fn (): bool => UserResource::canCreate()),
            EditAction::make()
                ->label(__('gate.users.actions.edit')),
            DeleteAction::make()
                ->label(__('gate.users.actions.delete')),
        ];
    }
}
