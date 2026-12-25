<?php

namespace App\Filament\Academic\Resources\Institutions\Pages;

use App\Filament\Academic\Resources\InstitutionContacts\InstitutionContactResource;
use App\Filament\Academic\Resources\Institutions\InstitutionResource;
use App\Models\Reference\RefInstitution;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\ManageRelatedRecords;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\View\PanelsRenderHook;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Dedicated left sub-navigation page ("Pembimbing") for InstitutionResource displaying the
 * top Institution Summary Card above the supervisors/contacts table backed by ref_institution_contacts.
 */
class ManageInstitutionSupervisors extends ManageRelatedRecords
{
    protected static string $resource = InstitutionResource::class;

    protected static string $relationship = 'contacts';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    public static function getNavigationLabel(): string
    {
        return __('academic.higher_education.institutions.sub_navigation.supervisors');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.higher_education.institutions.supervisors.heading');
    }

    public function getBreadcrumb(): string
    {
        return __('academic.higher_education.institutions.sub_navigation.supervisors');
    }

    /**
     * Authorize access using the parent InstitutionResource view policy.
     *
     * @param  array<string, mixed>  $parameters
     */
    public static function canAccess(array $parameters = []): bool
    {
        $record = $parameters['record'] ?? null;

        if (! $record instanceof RefInstitution) {
            return false;
        }

        return InstitutionResource::canView($record);
    }

    protected function canCreate(): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof RefInstitution && InstitutionResource::canEdit($owner);
    }

    protected function canEdit(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof RefInstitution && InstitutionResource::canEdit($owner);
    }

    protected function canDelete(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof RefInstitution && InstitutionResource::canEdit($owner);
    }

    protected function canDeleteAny(): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof RefInstitution && InstitutionResource::canEdit($owner);
    }

    protected function canView(Model $record): bool
    {
        $owner = $this->getOwnerRecord();

        return $owner instanceof RefInstitution && InstitutionResource::canView($owner);
    }

    /**
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('backToList')
                ->label(__('academic.higher_education.actions.back_to_list'))
                ->icon(Heroicon::OutlinedArrowUturnLeft)
                ->color('gray')
                ->url(static fn (): string => InstitutionResource::getUrl('index')),
            Action::make('editInstitution')
                ->label(__('academic.higher_education.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (): bool => $this->canCreate())
                ->url(fn (): string => InstitutionResource::getUrl('edit', ['record' => $this->getOwnerRecord()])),
        ];
    }

    /**
     * Render the top summary card (Nama Instansi & Alamat) pinned above the supervisors table.
     */
    public function institutionSummaryInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                InstitutionResource::buildSummaryHeaderSection(),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('institutionSummaryInfolist'),
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])
                ->schema(InstitutionContactResource::buildContactFormComponents(includeInstitution: false)),
        ]);
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])
                ->schema(InstitutionContactResource::buildContactInfolistComponents(includeInstitution: false)),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('academic.higher_education.institutions.supervisors.heading'))
            ->modelLabel(__('academic.higher_education.institutions.supervisors.label'))
            ->pluralModelLabel(__('academic.higher_education.institutions.supervisors.plural_label'))
            ->modifyQueryUsing(static fn (Builder $query): Builder => $query->with('religion')->orderBy('employee_name'))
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
                TextColumn::make('phone')
                    ->label(__('academic.higher_education.institution_contacts.columns.phone_long'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('academic.higher_education.institution_contacts.columns.email'))
                    ->placeholder('-')
                    ->searchable(),
            ])
            ->headerActions([
                CreateAction::make()
                    ->label(__('academic.higher_education.actions.create'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->modalHeading(__('academic.higher_education.institutions.supervisors.create_heading'))
                    ->mutateDataUsing(static function (array $data): array {
                        $data['is_supervisor'] = true;

                        return $data;
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->color('info')
                    ->icon(Heroicon::OutlinedEye)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::view.single.label'))
                    ->modalHeading(__('academic.higher_education.institutions.supervisors.detail_heading')),
                EditAction::make()
                    ->color('warning')
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->button()
                    ->hiddenLabel()
                    ->size('sm')
                    ->tooltip(__('filament-actions::edit.single.label'))
                    ->modalHeading(__('academic.higher_education.institutions.supervisors.edit_heading')),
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
}
