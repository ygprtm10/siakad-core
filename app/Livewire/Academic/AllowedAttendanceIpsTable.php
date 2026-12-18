<?php

namespace App\Livewire\Academic;

use App\Enums\UserRole;
use App\Models\Academic\AcademicAttendanceAllowedIp;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Support\Facades\Auth;

/**
 * Compact native Filament 5 TableWidget embedded inside Setting > Setting Aplikasi
 * for managing allowed lecturer attendance IP addresses (academic_attendance_allowed_ips).
 */
class AllowedAttendanceIpsTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * Restrict widget visibility to authenticated SIM Akademik staff users.
     */
    public static function canView(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    /**
     * Configure the native Filament 5 table with modal Create/Edit/Delete and inline status toggle.
     */
    public function table(Table $table): Table
    {
        return $table
            ->query(AcademicAttendanceAllowedIp::query()->orderBy('ip_address'))
            ->heading(__('academic.app_settings.ip_whitelist.heading'))
            ->description(__('academic.app_settings.ip_whitelist.description'))
            ->paginated(false)
            ->headerActions([
                CreateAction::make('addIpAddress')
                    ->label(__('academic.app_settings.ip_whitelist.actions.add'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->color('success')
                    ->modalHeading(__('academic.app_settings.ip_whitelist.modals.create_heading'))
                    ->createAnother(false)
                    ->schema($this->ipFormSchema())
                    ->successNotificationTitle(__('academic.app_settings.ip_whitelist.notifications.created')),
            ])
            ->columns([
                TextColumn::make('ip_address')
                    ->label(__('academic.app_settings.ip_whitelist.columns.ip_address'))
                    ->copyable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('academic.app_settings.ip_whitelist.columns.description'))
                    ->placeholder('-')
                    ->wrap(),
                ToggleColumn::make('is_active')
                    ->label(__('academic.app_settings.ip_whitelist.columns.is_active'))
                    ->alignCenter()
                    ->afterStateUpdated(static function (): void {
                        Notification::make()
                            ->success()
                            ->title(__('academic.app_settings.notifications.saved'))
                            ->send();
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->iconButton()
                    ->color('warning')
                    ->modalHeading(__('academic.app_settings.ip_whitelist.modals.edit_heading'))
                    ->schema($this->ipFormSchema())
                    ->successNotificationTitle(__('academic.app_settings.ip_whitelist.notifications.updated')),
                DeleteAction::make()
                    ->iconButton()
                    ->color('danger')
                    ->successNotificationTitle(__('academic.app_settings.ip_whitelist.notifications.deleted')),
            ])
            ->emptyStateHeading(__('academic.app_settings.ip_whitelist.empty.heading'))
            ->emptyStateDescription(__('academic.app_settings.ip_whitelist.empty.description'));
    }

    /**
     * Shared modal form schema for creating and editing allowed attendance IP records.
     *
     * @return array<int, TextInput|Toggle>
     */
    private function ipFormSchema(): array
    {
        return [
            TextInput::make('ip_address')
                ->label(__('academic.app_settings.ip_whitelist.fields.ip_address'))
                ->placeholder('192.168.1.10')
                ->required()
                ->maxLength(45)
                ->rules(['ip'])
                ->unique(
                    table: AcademicAttendanceAllowedIp::class,
                    column: 'ip_address',
                    ignoreRecord: true,
                )
                ->dehydrateStateUsing(static fn (?string $state): string => trim((string) $state)),
            TextInput::make('description')
                ->label(__('academic.app_settings.ip_whitelist.fields.description'))
                ->placeholder(__('academic.app_settings.ip_whitelist.placeholders.description'))
                ->maxLength(150)
                ->nullable()
                ->dehydrateStateUsing(static fn (?string $state): ?string => filled($state) ? trim((string) $state) : null),
            Toggle::make('is_active')
                ->label(__('academic.app_settings.ip_whitelist.fields.is_active'))
                ->default(true),
        ];
    }
}
