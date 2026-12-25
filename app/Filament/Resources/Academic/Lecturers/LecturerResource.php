<?php

namespace App\Filament\Resources\Academic\Lecturers;

use App\Filament\Resources\Academic\Lecturers\Pages\CreateLecturer;
use App\Filament\Resources\Academic\Lecturers\Pages\EditLecturer;
use App\Filament\Resources\Academic\Lecturers\Pages\ListLecturers;
use App\Models\Academic\Lecturer;
use App\Models\User;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Filament resource for managing academic lecturer master data (NIDN/NUPTK, homebase, user linkage).
 */
class LecturerResource extends Resource
{
    protected static ?string $model = Lecturer::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedIdentification;

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('gate.navigation.academic');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.lecturers.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.lecturers.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.lecturers.plural_label');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.lecturers.sections.profile'))
                ->columns(2)
                ->schema([
                    Select::make('homebase_program_id')
                        ->label(__('academic.lecturers.fields.homebase_program'))
                        ->relationship('homebaseProgram', 'name')
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('user_id')
                        ->label(__('academic.lecturers.fields.user_account'))
                        ->options(static fn (): array => User::query()
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(static fn (User $user): array => [
                                $user->getKey() => sprintf('%s (%s)', $user->name, $user->username),
                            ])
                            ->all())
                        ->searchable()
                        ->nullable(),
                    TextInput::make('nidn')
                        ->label(__('academic.lecturers.fields.nidn'))
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),
                    TextInput::make('nuptk')
                        ->label(__('academic.lecturers.fields.nuptk'))
                        ->maxLength(20)
                        ->unique(ignoreRecord: true),
                    TextInput::make('front_title')
                        ->label(__('academic.lecturers.fields.front_title'))
                        ->maxLength(50),
                    TextInput::make('back_title')
                        ->label(__('academic.lecturers.fields.back_title'))
                        ->maxLength(50),
                    TextInput::make('full_name')
                        ->label(__('academic.lecturers.fields.full_name'))
                        ->required()
                        ->maxLength(150)
                        ->columnSpanFull(),
                    TextInput::make('national_id_number')
                        ->label(__('academic.lecturers.fields.national_id_number'))
                        ->maxLength(16),
                    TextInput::make('email')
                        ->label(__('academic.lecturers.fields.email'))
                        ->email()
                        ->maxLength(150),
                    TextInput::make('phone')
                        ->label(__('academic.lecturers.fields.phone'))
                        ->maxLength(30),
                    Toggle::make('is_active')
                        ->label(__('academic.fields.is_active'))
                        ->default(true),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('nidn')
                    ->label(__('academic.lecturers.fields.nidn'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('nuptk')
                    ->label(__('academic.lecturers.fields.nuptk'))
                    ->searchable()
                    ->placeholder('-'),
                TextColumn::make('full_name')
                    ->label(__('academic.lecturers.fields.full_name'))
                    ->formatStateUsing(static fn (Lecturer $record): string => $record->display_name)
                    ->searchable()
                    ->sortable(),
                TextColumn::make('homebaseProgram.name')
                    ->label(__('academic.lecturers.fields.homebase_program'))
                    ->sortable(),
                TextColumn::make('user.username')
                    ->label(__('academic.lecturers.fields.user_account'))
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label(__('academic.fields.is_active'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('homebase_program_id')
                    ->label(__('academic.lecturers.fields.homebase_program'))
                    ->relationship('homebaseProgram', 'name')
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label')),
                DeleteAction::make()
                    ->color('danger')
                    ->icon(Heroicon::OutlinedTrash)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::delete.single.label')),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLecturers::route('/'),
            'create' => CreateLecturer::route('/create'),
            'edit' => EditLecturer::route('/{record}/edit'),
        ];
    }
}
