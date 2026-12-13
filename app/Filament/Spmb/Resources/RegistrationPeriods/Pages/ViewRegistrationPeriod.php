<?php

namespace App\Filament\Spmb\Resources\RegistrationPeriods\Pages;

use App\Filament\Spmb\Resources\RegistrationPeriods\RegistrationPeriodResource;
use App\Models\Admission\AdmissionTrack;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * SEVIMA-exact native Filament 5 Detail View (Data Periode) for Registration Periods,
 * mirroring the 2-column summary card and all 3 tabs (Pelengkap, Pengaturan, and 8 Keterangan templates)
 * alongside left vertical sub-navigation via SubNavigationPosition::Start.
 */
class ViewRegistrationPeriod extends ViewRecord
{
    protected static string $resource = RegistrationPeriodResource::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    public static function getNavigationLabel(): string
    {
        return __('spmb.registration_periods.sub_navigation.period_data');
    }

    public function getTitle(): string|Htmlable
    {
        return sprintf('%s — %s', __('spmb.registration_periods.sub_navigation.period_data'), $this->getRecordTitle());
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('spmb.registration_periods.actions.back'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(static fn (): string => static::getResource()::getUrl('index')),
            EditAction::make(),
        ];
    }

    public function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make(__('spmb.registration_periods.sections.summary'))
                ->description(__('spmb.registration_periods.sections.summary_description'))
                ->columns(2)
                ->columnSpanFull()
                ->schema([
                    Group::make([
                        TextEntry::make('name')
                            ->label(__('spmb.registration_periods.view_fields.name'))
                            ->weight(FontWeight::SemiBold),
                        TextEntry::make('period_name')
                            ->label(__('spmb.registration_periods.view_fields.period'))
                            ->state(static fn (AdmissionTrack $record): string => $record->resolveWave()?->academicPeriod?->name ?? '-'),
                        TextEntry::make('wave_name')
                            ->label(__('spmb.registration_periods.view_fields.wave'))
                            ->state(static fn (AdmissionTrack $record): string => $record->refAdmissionWave?->name ?? $record->resolveWave()?->name ?? '-'),
                        TextEntry::make('track_name')
                            ->label(__('spmb.registration_periods.view_fields.track'))
                            ->state(static fn (AdmissionTrack $record): string => $record->refAdmissionTrack?->name ?? $record->type->getLabel())
                            ->badge(),
                        TextEntry::make('learning_system_name')
                            ->label(__('spmb.registration_periods.view_fields.learning_system'))
                            ->state(static fn (AdmissionTrack $record): string => $record->refLearningSystem?->name ?? $record->learning_system ?? '-'),
                    ])->columnSpan(1),

                    Group::make([
                        TextEntry::make('registration_type_name')
                            ->label(__('spmb.registration_periods.view_fields.registration_type'))
                            ->state(static fn (AdmissionTrack $record): string => $record->refRegistrationType?->name ?? $record->registration_type_label ?? '-'),
                        TextEntry::make('education_level_label')
                            ->label(__('spmb.registration_periods.view_fields.education_level'))
                            ->placeholder('-'),
                        TextEntry::make('selection_process_type')
                            ->label(__('spmb.registration_periods.view_fields.selection_process'))
                            ->placeholder('-'),
                        TextEntry::make('is_active')
                            ->label(__('spmb.registration_periods.view_fields.status'))
                            ->badge()
                            ->formatStateUsing(static fn (bool $state): string => $state
                                ? __('spmb.registration_periods.statuses.active')
                                : __('spmb.registration_periods.statuses.inactive'))
                            ->color(static fn (bool $state): string => $state ? 'success' : 'gray'),
                    ])->columnSpan(1),
                ]),

            Tabs::make('period_detail_tabs')
                ->columnSpanFull()
                ->tabs([
                    Tab::make(__('spmb.registration_periods.tabs.complementary'))
                        ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                        ->columns(2)
                        ->schema([
                            Group::make([
                                TextEntry::make('start_date')
                                    ->label(__('spmb.registration_periods.view_fields.start_date'))
                                    ->state(static fn (AdmissionTrack $record) => $record->resolveStartDate())
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('end_date')
                                    ->label(__('spmb.registration_periods.view_fields.end_date'))
                                    ->state(static fn (AdmissionTrack $record) => $record->resolveEndDate())
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('finalization_end_date')
                                    ->label(__('spmb.registration_periods.view_fields.finalization_end_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('reregistration_start_date')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_start_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('reregistration_end_date')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_end_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                IconEntry::make('is_paid_form')
                                    ->label(__('spmb.registration_periods.view_fields.is_paid'))
                                    ->state(static fn (AdmissionTrack $record): bool => $record->isPaidForm())
                                    ->boolean(),
                                IconEntry::make('has_concentration')
                                    ->label(__('spmb.registration_periods.view_fields.has_concentration'))
                                    ->boolean(),
                                TextEntry::make('va_expiry_days')
                                    ->label(__('spmb.registration_periods.view_fields.va_expiry_days'))
                                    ->suffix(' '.__('spmb.registration_periods.units.days')),
                                TextEntry::make('max_unique_nik')
                                    ->label(__('spmb.registration_periods.view_fields.max_unique_nik'))
                                    ->numeric(),
                                TextEntry::make('reregistration_reminder_days')
                                    ->label(__('spmb.registration_periods.view_fields.reregistration_reminder_days'))
                                    ->suffix(' '.__('spmb.registration_periods.units.days'))
                                    ->placeholder('-'),
                            ])->columnSpan(1),

                            Group::make([
                                IconEntry::make('is_kipk')
                                    ->label(__('spmb.registration_periods.view_fields.is_kipk'))
                                    ->boolean(),
                                TextEntry::make('max_kipk_points')
                                    ->label(__('spmb.registration_periods.view_fields.max_kipk_points'))
                                    ->numeric(),
                                TextEntry::make('applicant_code_prefix')
                                    ->label(__('spmb.registration_periods.view_fields.applicant_code_prefix'))
                                    ->placeholder('-'),
                                TextEntry::make('applicant_code_digits')
                                    ->label(__('spmb.registration_periods.view_fields.applicant_code_digits'))
                                    ->numeric(),
                                TextEntry::make('exam_number_prefix')
                                    ->label(__('spmb.registration_periods.view_fields.exam_number_prefix'))
                                    ->placeholder('-'),
                                TextEntry::make('exam_number_digits')
                                    ->label(__('spmb.registration_periods.view_fields.exam_number_digits'))
                                    ->numeric(),
                                TextEntry::make('sort_order')
                                    ->label(__('spmb.registration_periods.view_fields.sort_order'))
                                    ->numeric(),
                                IconEntry::make('uses_report_card_scoring')
                                    ->label(__('spmb.registration_periods.view_fields.uses_report_card_scoring'))
                                    ->boolean(),
                                IconEntry::make('allows_referral')
                                    ->label(__('spmb.registration_periods.view_fields.allows_referral'))
                                    ->boolean(),
                            ])->columnSpan(1),
                        ]),

                    Tab::make(__('spmb.registration_periods.tabs.settings'))
                        ->icon(Heroicon::OutlinedDocumentText)
                        ->columns(2)
                        ->schema([
                            Group::make([
                                TextEntry::make('max_entry_year')
                                    ->label(__('spmb.registration_periods.view_fields.max_entry_year'))
                                    ->placeholder('-'),
                                TextEntry::make('max_graduation_year')
                                    ->label(__('spmb.registration_periods.view_fields.max_graduation_year'))
                                    ->placeholder('-'),
                                TextEntry::make('min_birth_date')
                                    ->label(__('spmb.registration_periods.view_fields.min_birth_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('max_birth_date')
                                    ->label(__('spmb.registration_periods.view_fields.max_birth_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                IconEntry::make('show_quota')
                                    ->label(__('spmb.registration_periods.view_fields.show_quota'))
                                    ->boolean(),
                                IconEntry::make('show_pesantren_data')
                                    ->label(__('spmb.registration_periods.view_fields.show_pesantren_data'))
                                    ->boolean(),
                                IconEntry::make('show_selection_score')
                                    ->label(__('spmb.registration_periods.view_fields.show_selection_score'))
                                    ->boolean(),
                                TextEntry::make('score_announcement_date')
                                    ->label(__('spmb.registration_periods.view_fields.score_announcement_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                                TextEntry::make('score_announcement_time')
                                    ->label(__('spmb.registration_periods.view_fields.score_announcement_time'))
                                    ->placeholder('-'),
                                TextEntry::make('acceptance_announcement_date')
                                    ->label(__('spmb.registration_periods.view_fields.acceptance_announcement_date'))
                                    ->date('d M Y')
                                    ->placeholder('-'),
                            ])->columnSpan(1),

                            Group::make([
                                TextEntry::make('acceptance_announcement_time')
                                    ->label(__('spmb.registration_periods.view_fields.acceptance_announcement_time'))
                                    ->placeholder('-'),
                                IconEntry::make('can_edit_biodata')
                                    ->label(__('spmb.registration_periods.view_fields.can_edit_biodata'))
                                    ->boolean(),
                                IconEntry::make('can_change_program')
                                    ->label(__('spmb.registration_periods.view_fields.can_change_program'))
                                    ->boolean(),
                                IconEntry::make('can_choose_same_program')
                                    ->label(__('spmb.registration_periods.view_fields.can_choose_same_program'))
                                    ->boolean(),
                                IconEntry::make('can_choose_same_faculty')
                                    ->label(__('spmb.registration_periods.view_fields.can_choose_same_faculty'))
                                    ->boolean(),
                                IconEntry::make('allows_voucher')
                                    ->label(__('spmb.registration_periods.view_fields.allows_voucher'))
                                    ->boolean(),
                                IconEntry::make('opens_scholarship')
                                    ->label(__('spmb.registration_periods.view_fields.opens_scholarship'))
                                    ->boolean(),
                                IconEntry::make('generate_selection_invoice_on_finalization')
                                    ->label(__('spmb.registration_periods.view_fields.generate_selection_invoice_on_finalization'))
                                    ->boolean(),
                                IconEntry::make('auto_pass_selection')
                                    ->label(__('spmb.registration_periods.view_fields.auto_pass_selection'))
                                    ->boolean(),
                                TextEntry::make('effective_form_fee')
                                    ->label(__('spmb.registration_periods.view_fields.effective_form_fee'))
                                    ->state(static function (AdmissionTrack $record): float {
                                        $wave = $record->resolveWave();

                                        if ($wave !== null) {
                                            return $record->resolveEffectiveFormFee($wave);
                                        }

                                        return $record->isPaidForm() ? (float) ($record->form_fee_override ?? 0.0) : 0.0;
                                    })
                                    ->money('IDR'),
                            ])->columnSpan(1),
                        ]),

                    Tab::make(__('spmb.registration_periods.tabs.notes'))
                        ->icon(Heroicon::OutlinedInformationCircle)
                        ->columns(1)
                        ->schema([
                            TextEntry::make('track_detail_info')
                                ->label(__('spmb.registration_periods.view_fields.track_detail_info'))
                                ->helperText(__('spmb.registration_periods.helpers.track_detail_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('finalization_info')
                                ->label(__('spmb.registration_periods.view_fields.finalization_info'))
                                ->helperText(__('spmb.registration_periods.helpers.finalization_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('registration_proof_info')
                                ->label(__('spmb.registration_periods.view_fields.registration_proof_info'))
                                ->helperText(__('spmb.registration_periods.helpers.registration_proof_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('exam_card_location_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_location_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_location_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('exam_card_lateness_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_lateness_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_lateness_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('exam_card_notes_info')
                                ->label(__('spmb.registration_periods.view_fields.exam_card_notes_info'))
                                ->helperText(__('spmb.registration_periods.helpers.exam_card_notes_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('accepted_info')
                                ->label(__('spmb.registration_periods.view_fields.accepted_info'))
                                ->helperText(__('spmb.registration_periods.helpers.accepted_info'))
                                ->html()
                                ->placeholder('-'),
                            TextEntry::make('rejected_info')
                                ->label(__('spmb.registration_periods.view_fields.rejected_info'))
                                ->helperText(__('spmb.registration_periods.helpers.rejected_info'))
                                ->html()
                                ->placeholder('-'),
                        ]),
                ]),
        ]);
    }
}
