<?php

namespace App\Filament\Admin\Resources;

use App\Enums\AdminLevel;
use App\Filament\Admin\Resources\RoleResource\Pages\ManageRoles;
use App\Models\Gate\Role;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Filament\Support\Icons\Heroicon;

/**
 * Native Filament 5 resource for SEVIMA-aligned Role management (Pengguna > Role)
 * with modal Create/Edit and protected system-role delete prevention.
 */
class RoleResource extends Resource
{
    protected static ?string $model = Role::class;

    protected static ?string $slug = 'roles';

    protected static string|BackedEnum|null $navigationIcon = null;

    protected static ?int $navigationSort = 3;

    protected static ?string $recordTitleAttribute = 'display_name';

    public static function getNavigationGroup(): ?string
    {
        return __('gate.admin_nav.groups.users');
    }

    public static function getNavigationLabel(): string
    {
        return __('gate.admin_nav.items.role');
    }

    public static function getModelLabel(): string
    {
        return __('gate.roles_management.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('gate.roles_management.plural_label');
    }

    public static function canDelete(Model $record): bool
    {
        if ($record instanceof Role && $record->isProtectedSystemRole()) {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('code')
                ->label(__('gate.roles_management.fields.code'))
                ->required()
                ->maxLength(30)
                ->unique(table: Role::class, column: 'code', ignoreRecord: true),
            TextInput::make('display_name')
                ->label(__('gate.roles_management.fields.display_name'))
                ->required()
                ->maxLength(120),
            Select::make('admin_level')
                ->label(__('gate.roles_management.fields.admin_level'))
                ->options(AdminLevel::options())
                ->default(AdminLevel::NonAdmin->value)
                ->required()
                ->native(false),
            Checkbox::make('has_live_chat')
                ->label(__('gate.roles_management.fields.has_live_chat'))
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('id', 'asc')
            ->columns([
                TextColumn::make('code')
                    ->label(__('gate.roles_management.fields.code'))
                    ->placeholder('-')
                    ->weight(FontWeight::SemiBold)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('display_name')
                    ->label(__('gate.roles_management.fields.display_name'))
                    ->state(static fn (Role $record): string => $record->display_label)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $nested) use ($search): void {
                            $nested
                                ->where('display_name', 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                TextColumn::make('admin_level')
                    ->label(__('gate.roles_management.fields.admin_level'))
                    ->formatStateUsing(static fn (Role $record): string => $record->admin_level_label)
                    ->badge()
                    ->color(static fn (Role $record): string => match ($record->admin_level instanceof AdminLevel ? $record->admin_level : AdminLevel::tryFrom((string) $record->admin_level)) {
                        AdminLevel::AppAdmin => 'primary',
                        AdminLevel::UserAdmin => 'info',
                        AdminLevel::EdlinkAdmin => 'success',
                        AdminLevel::CareerAdmin => 'warning',
                        default => 'gray',
                    })
                    ->sortable(),
                IconColumn::make('has_live_chat')
                    ->label(__('gate.roles_management.fields.has_live_chat'))
                    ->boolean()
                    ->alignCenter(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->mutateDataUsing(static function (array $data, Role $record): array {
                        $code = trim((string) ($data['code'] ?? ''));
                        $displayName = trim((string) ($data['display_name'] ?? ''));

                        $data['code'] = $code;
                        $data['display_name'] = $displayName;
                        $data['guard_name'] = $record->guard_name ?: 'web';
                        $data['has_live_chat'] = (bool) ($data['has_live_chat'] ?? false);

                        if (! $record->isProtectedSystemRole()) {
                            $data['name'] = Role::generateUniqueSlug(
                                $code !== '' ? $code : $displayName,
                                $data['guard_name'],
                                (int) $record->getKey(),
                            );
                        }

                        return $data;
                    }),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label'))
                    ->visible(static fn (Role $record): bool => ! $record->is_system && $record->name !== 'super_admin'),
            ])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageRoles::route('/'),
        ];
    }
}
