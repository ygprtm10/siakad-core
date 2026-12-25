<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\SystemSettingResource\Pages\ManageSystemSettings;
use App\Models\Gate\SystemSetting;
use App\Services\Gate\SystemSettingService;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Enums\FontFamily;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 resource for SEVIMA-aligned Application Settings (Pengaturan > Aplikasi — ms-setting)
 * featuring 7 group tabs, dynamic modal edit controls, encrypted secrets, and SMTP test delivery.
 */
class SystemSettingResource extends Resource
{
    protected static ?string $model = SystemSetting::class;

    protected static ?string $slug = 'ms-setting';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.system_settings.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('gate.system_settings.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.system_settings.plural_label');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->defaultPaginationPageOption(50)
            ->columns([
                TextColumn::make('key')
                    ->label(__('gate.system_settings.columns.key'))
                    ->fontFamily(FontFamily::Mono)
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('gate.system_settings.columns.name'))
                    ->searchable()
                    ->sortable()
                    ->wrap(),
                TextColumn::make('value')
                    ->label(__('gate.system_settings.columns.value'))
                    ->state(static fn (SystemSetting $record): string => $record->formatValueForDisplay())
                    ->wrap(),
                TextColumn::make('work_unit_code')
                    ->label(__('gate.system_settings.columns.work_unit'))
                    ->placeholder('-')
                    ->sortable()
                    ->visible(static fn (mixed $livewire): bool => $livewire instanceof ManageSystemSettings
                        && $livewire->activeTab === SystemSetting::GROUP_PAGE),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->modalHeading(static fn (SystemSetting $record): string => __('gate.system_settings.modals.edit_heading', ['name' => $record->name]))
                    ->modalWidth(static fn (SystemSetting $record): string => $record->input_type === SystemSetting::INPUT_RICH_TEXT ? '4xl' : 'xl')
                    ->schema(static fn (SystemSetting $record): array => self::buildEditModalSchema($record))
                    ->mutateRecordDataUsing(static function (array $data, SystemSetting $record): array {
                        if ($record->input_type === SystemSetting::INPUT_SECRET || $record->is_encrypted) {
                            $data['value'] = '';
                        }

                        return $data;
                    })
                    ->using(static function (SystemSetting $record, array $data): SystemSetting {
                        $incoming = $data['value'] ?? null;

                        if (($record->input_type === SystemSetting::INPUT_SECRET || $record->is_encrypted) && blank($incoming)) {
                            return $record;
                        }

                        return app(SystemSettingService::class)->set($record->key, $incoming);
                    }),
            ])
            ->toolbarActions([]);
    }

    /**
     * Build dynamic modal edit components based on the setting record's input_type.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    protected static function buildEditModalSchema(SystemSetting $record): array
    {
        $valueField = match ($record->input_type) {
            SystemSetting::INPUT_RICH_TEXT => RichEditor::make('value')
                ->label(__('gate.system_settings.columns.value'))
                ->columnSpanFull(),
            SystemSetting::INPUT_BOOLEAN => Select::make('value')
                ->label(__('gate.system_settings.columns.value'))
                ->options([
                    '1' => __('gate.system_settings.boolean.yes'),
                    '0' => __('gate.system_settings.boolean.no'),
                ])
                ->required()
                ->native(false),
            SystemSetting::INPUT_SELECT => Select::make('value')
                ->label(__('gate.system_settings.columns.value'))
                ->options(is_array($record->options) ? $record->options : [])
                ->searchable()
                ->native(false),
            SystemSetting::INPUT_SECRET => TextInput::make('value')
                ->label(__('gate.system_settings.columns.value'))
                ->password()
                ->revealable()
                ->placeholder(__('gate.system_settings.secret_placeholder'))
                ->helperText(__('gate.system_settings.secret_helper')),
            default => TextInput::make('value')
                ->label(__('gate.system_settings.columns.value')),
        };

        return [
            TextInput::make('key')
                ->label(__('gate.system_settings.columns.key'))
                ->disabled()
                ->dehydrated(false),
            TextInput::make('name')
                ->label(__('gate.system_settings.columns.name'))
                ->disabled()
                ->dehydrated(false),
            $valueField,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSystemSettings::route('/'),
        ];
    }
}
