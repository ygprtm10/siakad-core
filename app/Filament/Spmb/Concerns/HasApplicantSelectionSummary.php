<?php

namespace App\Filament\Spmb\Concerns;

use App\Models\Admission\Applicant;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Livewire\Attributes\Computed;

/**
 * Shared applicant selector helpers and native Filament 5 Applicant Summary Infolist card
 * used by Pengisian Nilai (ApplicantScoreEntryPage) and Kelengkapan Syarat (ApplicantRequirementChecklistPage).
 */
trait HasApplicantSelectionSummary
{
    /**
     * Load the currently selected applicant with all relations needed for the summary card.
     */
    #[Computed]
    public function selectedApplicant(): ?Applicant
    {
        if ($this->selectedApplicantId === null) {
            return null;
        }

        return Applicant::query()
            ->with([
                'wave.academicPeriod',
                'track.refAdmissionWave',
                'track.refAdmissionTrack',
                'track.refLearningSystem',
                'firstChoiceProgram',
                'secondChoiceProgram',
                'acceptedProgram',
            ])
            ->find($this->selectedApplicantId);
    }

    /**
     * Build searchable "ID Pendaftar - Nama Pendaftar" select options.
     *
     * @return array<int, string>
     */
    protected function getApplicantSelectOptions(): array
    {
        return Applicant::query()
            ->orderBy('registration_number')
            ->get(['id', 'registration_number', 'full_name'])
            ->mapWithKeys(static fn (Applicant $applicant): array => [
                $applicant->getKey() => sprintf('%s - %s', $applicant->registration_number, $applicant->full_name),
            ])
            ->all();
    }

    /**
     * Format the applicant's ordered program choices list for summary display.
     */
    protected function formatApplicantProgramChoices(Applicant $applicant): string
    {
        $choices = [];

        if ($applicant->firstChoiceProgram !== null) {
            $choices[] = sprintf(
                '1. %s - %s',
                $applicant->firstChoiceProgram->degree_level,
                $applicant->firstChoiceProgram->name,
            );
        }

        if ($applicant->secondChoiceProgram !== null) {
            $choices[] = sprintf(
                '2. %s - %s',
                $applicant->secondChoiceProgram->degree_level,
                $applicant->secondChoiceProgram->name,
            );
        }

        return $choices !== [] ? implode(' | ', $choices) : '-';
    }

    /**
     * Format the "Periode - Jalur - Gelombang - Sistem Kuliah" channel summary string.
     */
    protected function formatApplicantChannelInfo(Applicant $applicant): string
    {
        $period = $applicant->wave?->academicPeriod?->name ?? '-';
        $track = $applicant->track?->refAdmissionTrack?->name ?? $applicant->track?->name ?? '-';
        $wave = $applicant->track?->refAdmissionWave?->name ?? $applicant->wave?->name ?? '-';
        $learningSystem = $applicant->track?->refLearningSystem?->name
            ?? (filled($applicant->track?->learning_system) ? (string) $applicant->track->learning_system : '-');

        return sprintf('%s — %s — %s — %s', $period, $track, $wave, $learningSystem);
    }

    /**
     * Render the native Filament 5 Applicant Summary Infolist card.
     */
    public function applicantSummaryInfolist(Schema $schema): Schema
    {
        $applicant = $this->selectedApplicant;

        return $schema
            ->record($applicant)
            ->components([
                Section::make(__('spmb.selection.common.summary_heading'))
                    ->columns(3)
                    ->columnSpanFull()
                    ->schema([
                        Group::make([
                            TextEntry::make('initials')
                                ->label(__('spmb.applicants.columns.avatar'))
                                ->badge()
                                ->color('primary'),
                            TextEntry::make('registration_number')
                                ->label(__('spmb.selection.common.registration_number'))
                                ->weight(FontWeight::Bold)
                                ->copyable(),
                            TextEntry::make('full_name')
                                ->label(__('spmb.selection.common.full_name'))
                                ->weight(FontWeight::SemiBold),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('program_choices')
                                ->label(__('spmb.selection.common.program_choices'))
                                ->state(fn (?Applicant $record): string => $record !== null
                                    ? $this->formatApplicantProgramChoices($record)
                                    : '-'),
                            TextEntry::make('accepted_program_label')
                                ->label(__('spmb.selection.common.accepted_program'))
                                ->state(static fn (?Applicant $record): string => $record?->acceptedProgram !== null
                                    ? sprintf('%s - %s', $record->acceptedProgram->degree_level, $record->acceptedProgram->name)
                                    : '-')
                                ->badge()
                                ->color(static fn (string $state): string => $state !== '-' ? 'success' : 'gray'),
                        ])->columnSpan(1),

                        Group::make([
                            TextEntry::make('channel_info')
                                ->label(__('spmb.selection.common.information'))
                                ->state(fn (?Applicant $record): string => $record !== null
                                    ? $this->formatApplicantChannelInfo($record)
                                    : '-'),
                            TextEntry::make('status')
                                ->label(__('admission.applicants.fields.status'))
                                ->badge(),
                        ])->columnSpan(1),
                    ]),
            ]);
    }
}
