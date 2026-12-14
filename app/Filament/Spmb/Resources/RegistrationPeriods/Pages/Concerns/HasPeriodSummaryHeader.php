<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages\Concerns;

use App\Models\Admission\AdmissionTrack;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\RenderHook;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Filament\View\PanelsRenderHook;

/**
 * Shared SEVIMA-style 2-column read-only Period Summary card and "Kembali ke Daftar"
 * action helper for RegistrationPeriodResource ManageRelatedRecords sub-tabs.
 */
trait HasPeriodSummaryHeader
{
    /**
     * Build the standard "Back to List" header action returning to the Registration Periods index.
     */
    protected function buildBackToListAction(): Action
    {
        return Action::make('backToList')
            ->label(__('spmb.registration_periods.actions.back_to_list'))
            ->icon(Heroicon::OutlinedArrowLeft)
            ->color('gray')
            ->url(static fn (): string => static::getResource()::getUrl('index'));
    }

    /**
     * Render the 2-column read-only Period Summary card above the sub-tab table.
     */
    public function periodSummaryInfolist(Schema $schema): Schema
    {
        return $schema
            ->record($this->getOwnerRecord())
            ->components([
                Section::make(__('spmb.registration_periods.program_types.summary_heading'))
                    ->columns(2)
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            TextEntry::make('period_name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.period'))
                                ->state(static fn (AdmissionTrack $record): string => $record->resolveWave()?->academicPeriod?->name ?? '-'),
                            TextEntry::make('name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.track'))
                                ->weight(FontWeight::SemiBold),
                            TextEntry::make('start_date')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.start_date'))
                                ->state(static fn (AdmissionTrack $record) => $record->resolveStartDate())
                                ->date('d M Y')
                                ->placeholder('-'),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('wave_name')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.wave'))
                                ->state(static fn (AdmissionTrack $record): string => $record->resolveWave()?->name ?? $record->refAdmissionWave?->name ?? '-'),
                            TextEntry::make('learning_system')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.learning_system'))
                                ->state(static fn (AdmissionTrack $record): string => filled($record->learning_system)
                                    ? (string) $record->learning_system
                                    : ($record->refLearningSystem?->name ?? '-')),
                            TextEntry::make('end_date')
                                ->label(__('spmb.registration_periods.program_types.summary_fields.end_date'))
                                ->state(static fn (AdmissionTrack $record) => $record->resolveEndDate())
                                ->date('d M Y')
                                ->placeholder('-'),
                        ])->columnSpan(1),
                    ]),
            ]);
    }

    /**
     * Assemble the native Filament 5 content schema with the Period Summary card,
     * optional notice banners, and embedded related records table.
     *
     * @param  array<int, Component>  $beforeTableComponents
     */
    protected function buildPeriodSubTabContent(Schema $schema, array $beforeTableComponents = []): Schema
    {
        return $schema->components([
            EmbeddedSchema::make('periodSummaryInfolist'),
            ...$beforeTableComponents,
            Group::make([
                $this->getTabsContentComponent(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_BEFORE),
                EmbeddedTable::make(),
                RenderHook::make(PanelsRenderHook::RESOURCE_PAGES_MANAGE_RELATED_RECORDS_TABLE_AFTER),
            ])->visible(! empty($this->getTable()->getColumns())),
            $this->getRelationManagersContentComponent(),
        ]);
    }

    /**
     * Build formatted select options for other registration periods (excluding the current owner record).
     *
     * @return array<int, string>
     */
    protected function getOtherPeriodSelectOptions(): array
    {
        $ownerKey = $this->getOwnerRecord()->getKey();

        return AdmissionTrack::query()
            ->with(['wave.academicPeriod', 'refAdmissionWave'])
            ->whereKeyNot($ownerKey)
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->mapWithKeys(static function (AdmissionTrack $track): array {
                $waveLabel = $track->refAdmissionWave?->name ?? $track->wave?->name;
                $label = filled($waveLabel)
                    ? sprintf('%s (%s)', $track->name, $waveLabel)
                    : $track->name;

                return [$track->getKey() => $label];
            })
            ->all();
    }
}
