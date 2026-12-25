<?php

namespace App\Filament\Academic\Resources\InstitutionContacts;

use App\Filament\Academic\Resources\InstitutionContacts\Pages\CreateInstitutionContact;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\EditInstitutionContact;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\ListInstitutionContacts;
use App\Filament\Academic\Resources\InstitutionContacts\Pages\ViewInstitutionContact;
use App\Models\Reference\RefInstitutionContact;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Filament resource in SIM Akademik (/academic) under Data Pelengkap > Perguruan Tinggi
 * for managing partner institution contact persons (Contact Person / list-cp),
 * sharing the ref_institution_contacts table with Instansi > Pembimbing.
 */
class InstitutionContactResource extends Resource
{
    protected static ?string $model = RefInstitutionContact::class;

    protected static ?string $slug = 'list-cp';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserCircle;

    protected static ?int $navigationSort = 11;

    protected static ?string $recordTitleAttribute = 'employee_name';

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.data_pelengkap');
    }

    public static function getNavigationParentItem(): ?string
    {
        return __('academic.university_profile.nav_parent');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.institution_contacts.navigation_label');
    }

    public static function getModelLabel(): string
    {
        return __('academic.higher_education.institution_contacts.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('academic.higher_education.institution_contacts.plural_label');
    }

    /**
     * Eager-load institution and religion relations to prevent N+1 queries.
     *
     * @return Builder<RefInstitutionContact>
     */
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()->with(['institution', 'religion']);
    }

    /**
     * Build shared form fields used by both Contact Person (list-cp) and Instansi > Pembimbing.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function buildContactFormComponents(bool $includeInstitution = true): array
    {
        $fields = [];

        if ($includeInstitution) {
            $fields[] = Select::make('ref_institution_id')
                ->label(__('academic.higher_education.institution_contacts.fields.institution'))
                ->relationship('institution', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
                ->searchable()
                ->preload()
                ->native(false)
                ->required();
        }

        $fields[] = TextInput::make('employee_name')
            ->label(__('academic.higher_education.institution_contacts.fields.employee_name'))
            ->required()
            ->maxLength(150);

        $fields[] = TextInput::make('front_title')
            ->label(__('academic.higher_education.institution_contacts.fields.front_title'))
            ->maxLength(40)
            ->nullable();

        $fields[] = TextInput::make('back_title')
            ->label(__('academic.higher_education.institution_contacts.fields.back_title'))
            ->maxLength(60)
            ->nullable();

        $fields[] = Radio::make('gender')
            ->label(__('academic.higher_education.institution_contacts.fields.gender'))
            ->options([
                'L' => __('academic.higher_education.institution_contacts.genders.L'),
                'P' => __('academic.higher_education.institution_contacts.genders.P'),
            ])
            ->default('L')
            ->inline()
            ->required();

        $fields[] = Select::make('ref_religion_id')
            ->label(__('academic.higher_education.institution_contacts.fields.religion'))
            ->relationship('religion', 'name', static fn (Builder $query): Builder => $query->orderBy('name'))
            ->searchable()
            ->preload()
            ->native(false)
            ->nullable();

        $fields[] = TextInput::make('phone')
            ->label(__('academic.higher_education.institution_contacts.fields.phone'))
            ->tel()
            ->required()
            ->maxLength(50);

        $fields[] = TextInput::make('alt_phone')
            ->label(__('academic.higher_education.institution_contacts.fields.alt_phone'))
            ->tel()
            ->maxLength(50)
            ->nullable();

        $fields[] = TextInput::make('email')
            ->label(__('academic.higher_education.institution_contacts.fields.email'))
            ->email()
            ->maxLength(120)
            ->nullable();

        $fields[] = Textarea::make('address')
            ->label(__('academic.higher_education.institution_contacts.fields.address'))
            ->rows(3)
            ->nullable()
            ->columnSpanFull();

        return $fields;
    }

    /**
     * Build shared infolist entries used by both Contact Person detail and Instansi > Pembimbing detail modal.
     *
     * @return list<\Filament\Schemas\Components\Component>
     */
    public static function buildContactInfolistComponents(bool $includeInstitution = true): array
    {
        $entries = [];

        if ($includeInstitution) {
            $entries[] = TextEntry::make('institution.name')
                ->label(__('academic.higher_education.institution_contacts.fields.institution'))
                ->placeholder('-');
        }

        $entries[] = TextEntry::make('employee_name')
            ->label(__('academic.higher_education.institution_contacts.fields.employee_name'))
            ->weight(FontWeight::SemiBold);

        $entries[] = TextEntry::make('front_title')
            ->label(__('academic.higher_education.institution_contacts.fields.front_title'))
            ->placeholder('-');

        $entries[] = TextEntry::make('back_title')
            ->label(__('academic.higher_education.institution_contacts.fields.back_title'))
            ->placeholder('-');

        $entries[] = TextEntry::make('gender')
            ->label(__('academic.higher_education.institution_contacts.fields.gender'))
            ->formatStateUsing(static fn (?string $state): string => match ($state) {
                'L' => __('academic.higher_education.institution_contacts.genders.L'),
                'P' => __('academic.higher_education.institution_contacts.genders.P'),
                default => '-',
            });

        $entries[] = TextEntry::make('religion.name')
            ->label(__('academic.higher_education.institution_contacts.fields.religion'))
            ->placeholder('-');

        $entries[] = TextEntry::make('phone')
            ->label(__('academic.higher_education.institution_contacts.fields.phone'));

        $entries[] = TextEntry::make('alt_phone')
            ->label(__('academic.higher_education.institution_contacts.fields.alt_phone'))
            ->placeholder('-');

        $entries[] = TextEntry::make('email')
            ->label(__('academic.higher_education.institution_contacts.fields.email'))
            ->placeholder('-');

        $entries[] = TextEntry::make('address')
            ->label(__('academic.higher_education.institution_contacts.fields.address'))
            ->placeholder('-')
            ->columnSpanFull();

        return $entries;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.higher_education.institution_contacts.detail_title'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema(self::buildContactFormComponents(includeInstitution: true)),
                ]),
        ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('academic.higher_education.institution_contacts.detail_title'))
                ->columnSpanFull()
                ->schema([
                    Grid::make(['default' => 1, 'md' => 2])
                        ->schema(self::buildContactInfolistComponents(includeInstitution: true)),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('employee_name')
            ->columns([
                TextColumn::make('full_display_name')
                    ->label(__('academic.higher_education.institution_contacts.columns.name'))
                    ->weight(FontWeight::SemiBold)
                    ->searchable(query: static function (Builder $query, string $search): Builder {
                        return $query->where(static function (Builder $sub) use ($search): void {
                            $sub->where('employee_name', 'like', "%{$search}%")
                                ->orWhere('front_title', 'like', "%{$search}%")
                                ->orWhere('back_title', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(query: static fn (Builder $query, string $direction): Builder => $query->orderBy('employee_name', $direction)),
                TextColumn::make('institution.name')
                    ->label(__('academic.higher_education.institution_contacts.columns.institution'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('gender')
                    ->label(__('academic.higher_education.institution_contacts.columns.gender_short'))
                    ->badge()
                    ->color(static fn (?string $state): string => $state === 'P' ? 'warning' : 'info')
                    ->alignCenter()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.institution_contacts.columns.phone'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('academic.higher_education.institution_contacts.columns.email'))
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label')),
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
                    DeleteBulkAction::make()
                        ->label(__('academic.higher_education.actions.delete')),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListInstitutionContacts::route('/'),
            'create' => CreateInstitutionContact::route('/create'),
            'view' => ViewInstitutionContact::route('/{record}'),
            'edit' => EditInstitutionContact::route('/{record}/edit'),
        ];
    }
}
