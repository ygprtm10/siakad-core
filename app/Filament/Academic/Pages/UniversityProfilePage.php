<?php

namespace App\Filament\Academic\Pages;

use App\Enums\UserRole;
use App\Models\Academic\Lecturer;
use App\Models\Academic\UniversityProfile;
use App\Models\Reference\AcademicPeriod;
use App\Models\Reference\RefSupervisingInstitution;
use App\Models\User;
use App\Services\Academic\UniversityProfileSyncService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * Native Filament 5 Data Pelengkap > Perguruan Tinggi > Data Perguruan Tinggi page (/academic/data-universitas)
 * supporting clean View mode (default) and inline Edit mode across all 5 SEVIMA institutional sections.
 *
 * @property-read Schema $form
 * @property-read Schema $profileInfolist
 */
class UniversityProfilePage extends Page
{
    protected static ?string $slug = 'data-universitas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.academic.pages.university-profile-page';

    public bool $isEditing = false;

    public ?int $profileId = null;

    /**
     * Form state bag for editing the university profile.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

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
        return __('academic.university_profile.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return $this->isEditing
            ? __('academic.university_profile.edit_title')
            : __('academic.university_profile.view_title');
    }

    public static function canAccess(): bool
    {
        $user = Auth::user();

        return $user instanceof User
            && $user->is_active
            && ! $user->isExpired()
            && $user->hasAnyRole(UserRole::academicStaffRoles());
    }

    public function mount(): void
    {
        $profile = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();
        $this->profileId = (int) $profile->getKey();
        $this->fillFormFromProfile($profile);
    }

    /**
     * Top-right header actions switching between View and Edit modes.
     *
     * @return array<int, Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('edit')
                ->label(__('academic.university_profile.actions.edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('primary')
                ->visible(fn (): bool => ! $this->isEditing)
                ->action(fn () => $this->startEditing()),
            Action::make('cancel')
                ->label(__('academic.university_profile.actions.cancel'))
                ->icon(Heroicon::OutlinedXMark)
                ->color('gray')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->cancelEditing()),
            Action::make('save')
                ->label(__('academic.university_profile.actions.save'))
                ->icon(Heroicon::OutlinedCheck)
                ->color('primary')
                ->visible(fn (): bool => $this->isEditing)
                ->action(fn () => $this->save()),
        ];
    }

    /**
     * Read-only native Filament 5 View schema organized into all 5 SEVIMA sections.
     */
    public function profileInfolist(Schema $schema): Schema
    {
        $profile = $this->resolveProfile();

        return $schema
            ->record($profile)
            ->components([
                Section::make(__('academic.university_profile.sections.identity'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('unit_code')
                            ->label(__('academic.university_profile.fields.unit_code'))
                            ->placeholder('-'),
                        TextEntry::make('name')
                            ->label(__('academic.university_profile.fields.name'))
                            ->placeholder('-'),
                        TextEntry::make('name_en')
                            ->label(__('academic.university_profile.fields.name_en'))
                            ->placeholder('-'),
                        TextEntry::make('short_name')
                            ->label(__('academic.university_profile.fields.short_name'))
                            ->placeholder('-'),
                        TextEntry::make('institution_type')
                            ->label(__('academic.university_profile.fields.institution_type'))
                            ->formatStateUsing(static fn (?string $state): ?string => UniversityProfile::institutionTypeLabel($state))
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        TextEntry::make('supervisingInstitution.name')
                            ->label(__('academic.university_profile.fields.supervising_institution'))
                            ->placeholder('-'),
                        TextEntry::make('established_period_label')
                            ->label(__('academic.university_profile.fields.established_period'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_decree_number')
                            ->label(__('academic.university_profile.fields.establishment_decree_number'))
                            ->placeholder('-'),
                        TextEntry::make('establishment_decree_date')
                            ->label(__('academic.university_profile.fields.establishment_decree_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.university_profile.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('rector_name')
                            ->label(__('academic.university_profile.fields.rector_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_rector_1_name')
                            ->label(__('academic.university_profile.fields.vice_rector_1_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_rector_2_name')
                            ->label(__('academic.university_profile.fields.vice_rector_2_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_rector_3_name')
                            ->label(__('academic.university_profile.fields.vice_rector_3_name'))
                            ->placeholder('-'),
                        TextEntry::make('vice_rector_4_name')
                            ->label(__('academic.university_profile.fields.vice_rector_4_name'))
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.university_profile.sections.accreditation'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(2)
                    ->schema([
                        TextEntry::make('accreditation_agency')
                            ->label(__('academic.university_profile.fields.accreditation_agency'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_rank')
                            ->label(__('academic.university_profile.fields.accreditation_rank'))
                            ->formatStateUsing(static fn (?string $state): ?string => UniversityProfile::accreditationRankLabel($state))
                            ->badge()
                            ->color(static fn (?string $state): string => UniversityProfile::accreditationRankColor($state))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_score')
                            ->label(__('academic.university_profile.fields.accreditation_score'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_decree_number')
                            ->label(__('academic.university_profile.fields.accreditation_decree_number'))
                            ->placeholder('-'),
                        TextEntry::make('accreditation_decree_date')
                            ->label(__('academic.university_profile.fields.accreditation_decree_date'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_valid_from')
                            ->label(__('academic.university_profile.fields.accreditation_valid_from'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_valid_until')
                            ->label(__('academic.university_profile.fields.accreditation_valid_until'))
                            ->date('d M Y')
                            ->placeholder('-'),
                        TextEntry::make('accreditation_certificate_path')
                            ->label(__('academic.university_profile.fields.accreditation_certificate_path'))
                            ->formatStateUsing(static fn (?string $state): ?string => filled($state)
                                ? __('academic.university_profile.actions.download_certificate')
                                : null)
                            ->icon(static fn (?string $state): ?Heroicon => filled($state)
                                ? Heroicon::OutlinedDocumentArrowDown
                                : null)
                            ->color(static fn (?string $state): ?string => filled($state) ? 'primary' : null)
                            ->url(
                                static fn (?string $state): ?string => filled($state)
                                    ? Storage::disk('public')->url($state)
                                    : null,
                                shouldOpenInNewTab: true,
                            )
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.university_profile.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        TextEntry::make('vision')
                            ->label(__('academic.university_profile.fields.vision'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                        TextEntry::make('mission')
                            ->label(__('academic.university_profile.fields.mission'))
                            ->html()
                            ->prose()
                            ->placeholder('-'),
                    ]),

                Section::make(__('academic.university_profile.sections.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(1)
                    ->schema([
                        TextEntry::make('address')
                            ->label(__('academic.university_profile.fields.address'))
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->label(__('academic.university_profile.fields.phone'))
                            ->placeholder('-'),
                        TextEntry::make('email')
                            ->label(__('academic.university_profile.fields.email'))
                            ->placeholder('-'),
                        TextEntry::make('website')
                            ->label(__('academic.university_profile.fields.website'))
                            ->color(static fn (?string $state): ?string => filled($state) ? 'primary' : null)
                            ->url(
                                static fn (?string $state): ?string => filled($state) ? $state : null,
                                shouldOpenInNewTab: true,
                            )
                            ->placeholder('-'),
                        TextEntry::make('fax')
                            ->label(__('academic.university_profile.fields.fax'))
                            ->placeholder('-'),
                    ]),
            ]);
    }

    /**
     * Editable native Filament 5 Form schema matching all 5 SEVIMA sections.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('academic.university_profile.sections.identity'))
                    ->icon(Heroicon::OutlinedBuildingLibrary)
                    ->columns(2)
                    ->schema([
                        TextInput::make('unit_code')
                            ->label(__('academic.university_profile.fields.unit_code'))
                            ->required()
                            ->maxLength(30)
                            ->rule(fn () => Rule::unique('university_profiles', 'unit_code')->ignore($this->profileId)),
                        TextInput::make('name')
                            ->label(__('academic.university_profile.fields.name'))
                            ->required()
                            ->maxLength(180),
                        TextInput::make('name_en')
                            ->label(__('academic.university_profile.fields.name_en'))
                            ->required()
                            ->maxLength(180),
                        TextInput::make('short_name')
                            ->label(__('academic.university_profile.fields.short_name'))
                            ->required()
                            ->maxLength(60),
                        Select::make('institution_type')
                            ->label(__('academic.university_profile.fields.institution_type'))
                            ->options(static fn (): array => UniversityProfile::institutionTypeOptions())
                            ->required()
                            ->native(false),
                        Select::make('ref_supervising_institution_id')
                            ->label(__('academic.university_profile.fields.supervising_institution'))
                            ->options(static fn (): array => RefSupervisingInstitution::query()
                                ->active()
                                ->orderBy('category')
                                ->orderBy('code')
                                ->pluck('name', 'id')
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        Select::make('established_period_id')
                            ->label(__('academic.university_profile.fields.established_period'))
                            ->options(static fn (): array => AcademicPeriod::query()
                                ->orderByDesc('code')
                                ->get()
                                ->mapWithKeys(static fn (AcademicPeriod $period): array => [
                                    (int) $period->getKey() => sprintf('%s — %s', $period->code, $period->name),
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->native(false),
                        TextInput::make('establishment_decree_number')
                            ->label(__('academic.university_profile.fields.establishment_decree_number'))
                            ->maxLength(100),
                        DatePicker::make('establishment_decree_date')
                            ->label(__('academic.university_profile.fields.establishment_decree_date'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                    ]),

                Section::make(__('academic.university_profile.sections.officials'))
                    ->icon(Heroicon::OutlinedUsers)
                    ->columns(2)
                    ->schema([
                        TextInput::make('rector_name')
                            ->label(__('academic.university_profile.fields.rector_name'))
                            ->maxLength(150)
                            ->datalist(fn (): array => $this->officialNameSuggestions()),
                        TextInput::make('vice_rector_1_name')
                            ->label(__('academic.university_profile.fields.vice_rector_1_name'))
                            ->maxLength(150)
                            ->datalist(fn (): array => $this->officialNameSuggestions()),
                        TextInput::make('vice_rector_2_name')
                            ->label(__('academic.university_profile.fields.vice_rector_2_name'))
                            ->maxLength(150)
                            ->datalist(fn (): array => $this->officialNameSuggestions()),
                        TextInput::make('vice_rector_3_name')
                            ->label(__('academic.university_profile.fields.vice_rector_3_name'))
                            ->maxLength(150)
                            ->datalist(fn (): array => $this->officialNameSuggestions()),
                        TextInput::make('vice_rector_4_name')
                            ->label(__('academic.university_profile.fields.vice_rector_4_name'))
                            ->maxLength(150)
                            ->datalist(fn (): array => $this->officialNameSuggestions()),
                    ]),

                Section::make(__('academic.university_profile.sections.accreditation'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columns(2)
                    ->schema([
                        TextInput::make('accreditation_agency')
                            ->label(__('academic.university_profile.fields.accreditation_agency'))
                            ->default('BAN-PT')
                            ->maxLength(80),
                        Select::make('accreditation_rank')
                            ->label(__('academic.university_profile.fields.accreditation_rank'))
                            ->options(static fn (): array => UniversityProfile::accreditationRankOptions())
                            ->native(false),
                        TextInput::make('accreditation_score')
                            ->label(__('academic.university_profile.fields.accreditation_score'))
                            ->maxLength(20),
                        TextInput::make('accreditation_decree_number')
                            ->label(__('academic.university_profile.fields.accreditation_decree_number'))
                            ->maxLength(100),
                        DatePicker::make('accreditation_decree_date')
                            ->label(__('academic.university_profile.fields.accreditation_decree_date'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('accreditation_valid_from')
                            ->label(__('academic.university_profile.fields.accreditation_valid_from'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        DatePicker::make('accreditation_valid_until')
                            ->label(__('academic.university_profile.fields.accreditation_valid_until'))
                            ->native(false)
                            ->displayFormat('d M Y'),
                        FileUpload::make('accreditation_certificate_path')
                            ->label(__('academic.university_profile.fields.accreditation_certificate_path'))
                            ->helperText(__('academic.university_profile.fields.accreditation_certificate_helper'))
                            ->disk('public')
                            ->directory('university/accreditation')
                            ->visibility('public')
                            ->acceptedFileTypes(['image/jpeg', 'image/png', 'application/pdf'])
                            ->maxSize(2048)
                            ->downloadable()
                            ->openable()
                            ->columnSpanFull(),
                    ]),

                Section::make(__('academic.university_profile.sections.information'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->columns(1)
                    ->schema([
                        RichEditor::make('vision')
                            ->label(__('academic.university_profile.fields.vision')),
                        RichEditor::make('mission')
                            ->label(__('academic.university_profile.fields.mission')),
                    ]),

                Section::make(__('academic.university_profile.sections.contact'))
                    ->icon(Heroicon::OutlinedPhone)
                    ->columns(1)
                    ->schema([
                        Textarea::make('address')
                            ->label(__('academic.university_profile.fields.address'))
                            ->rows(3),
                        TextInput::make('phone')
                            ->label(__('academic.university_profile.fields.phone'))
                            ->tel()
                            ->maxLength(50),
                        TextInput::make('email')
                            ->label(__('academic.university_profile.fields.email'))
                            ->email()
                            ->maxLength(120),
                        TextInput::make('website')
                            ->label(__('academic.university_profile.fields.website'))
                            ->url()
                            ->maxLength(180),
                        TextInput::make('fax')
                            ->label(__('academic.university_profile.fields.fax'))
                            ->maxLength(50),
                    ]),
            ]);
    }

    /**
     * Switch page into Edit mode with fresh state from the stored university profile.
     */
    public function startEditing(): void
    {
        $profile = $this->resolveProfile();
        $this->fillFormFromProfile($profile);
        $this->isEditing = true;
    }

    /**
     * Discard unsaved changes and return to read-only View mode.
     */
    public function cancelEditing(): void
    {
        $profile = $this->resolveProfile();
        $this->fillFormFromProfile($profile);
        $this->isEditing = false;
        unset($this->cachedSchemas['profileInfolist']);
    }

    /**
     * Validate and save the university profile, synchronizing root RefWorkUnit and SystemSetting.
     */
    public function save(): void
    {
        $state = $this->form->getState();
        $profile = $this->resolveProfile();

        $profile->fill([
            'unit_code' => trim((string) ($state['unit_code'] ?? $profile->unit_code)),
            'name' => trim((string) ($state['name'] ?? $profile->name)),
            'name_en' => filled($state['name_en'] ?? null) ? trim((string) $state['name_en']) : null,
            'short_name' => filled($state['short_name'] ?? null) ? trim((string) $state['short_name']) : null,
            'institution_type' => (string) ($state['institution_type'] ?? UniversityProfile::TYPE_UNIVERSITAS),
            'ref_supervising_institution_id' => filled($state['ref_supervising_institution_id'] ?? null)
                ? (int) $state['ref_supervising_institution_id']
                : null,
            'established_period_id' => filled($state['established_period_id'] ?? null)
                ? (int) $state['established_period_id']
                : null,
            'establishment_decree_number' => filled($state['establishment_decree_number'] ?? null)
                ? trim((string) $state['establishment_decree_number'])
                : null,
            'establishment_decree_date' => $state['establishment_decree_date'] ?? null,
            'rector_name' => filled($state['rector_name'] ?? null) ? trim((string) $state['rector_name']) : null,
            'vice_rector_1_name' => filled($state['vice_rector_1_name'] ?? null) ? trim((string) $state['vice_rector_1_name']) : null,
            'vice_rector_2_name' => filled($state['vice_rector_2_name'] ?? null) ? trim((string) $state['vice_rector_2_name']) : null,
            'vice_rector_3_name' => filled($state['vice_rector_3_name'] ?? null) ? trim((string) $state['vice_rector_3_name']) : null,
            'vice_rector_4_name' => filled($state['vice_rector_4_name'] ?? null) ? trim((string) $state['vice_rector_4_name']) : null,
            'accreditation_agency' => filled($state['accreditation_agency'] ?? null)
                ? trim((string) $state['accreditation_agency'])
                : 'BAN-PT',
            'accreditation_rank' => filled($state['accreditation_rank'] ?? null) ? (string) $state['accreditation_rank'] : null,
            'accreditation_score' => filled($state['accreditation_score'] ?? null) ? trim((string) $state['accreditation_score']) : null,
            'accreditation_decree_number' => filled($state['accreditation_decree_number'] ?? null)
                ? trim((string) $state['accreditation_decree_number'])
                : null,
            'accreditation_decree_date' => $state['accreditation_decree_date'] ?? null,
            'accreditation_valid_from' => $state['accreditation_valid_from'] ?? null,
            'accreditation_valid_until' => $state['accreditation_valid_until'] ?? null,
            'accreditation_certificate_path' => filled($state['accreditation_certificate_path'] ?? null)
                ? (string) $state['accreditation_certificate_path']
                : null,
            'vision' => filled($state['vision'] ?? null) ? (string) $state['vision'] : null,
            'mission' => filled($state['mission'] ?? null) ? (string) $state['mission'] : null,
            'address' => filled($state['address'] ?? null) ? trim((string) $state['address']) : null,
            'phone' => filled($state['phone'] ?? null) ? trim((string) $state['phone']) : null,
            'email' => filled($state['email'] ?? null) ? trim((string) $state['email']) : null,
            'website' => filled($state['website'] ?? null) ? trim((string) $state['website']) : null,
            'fax' => filled($state['fax'] ?? null) ? trim((string) $state['fax']) : null,
        ]);

        $profile->save();

        $freshProfile = $this->resolveProfile();
        $this->fillFormFromProfile($freshProfile);
        $this->isEditing = false;
        unset($this->cachedSchemas['profileInfolist']);

        Notification::make()
            ->success()
            ->title(__('academic.university_profile.notifications.saved'))
            ->send();
    }

    /**
     * Resolve the latest university profile model with eager-loaded relations.
     */
    private function resolveProfile(): UniversityProfile
    {
        if ($this->profileId !== null) {
            $found = UniversityProfile::query()
                ->with(['supervisingInstitution', 'establishedPeriod'])
                ->find($this->profileId);

            if ($found instanceof UniversityProfile) {
                return $found;
            }
        }

        $profile = app(UniversityProfileSyncService::class)->resolveOrCreateProfile();
        $this->profileId = (int) $profile->getKey();

        return $profile;
    }

    /**
     * Hydrate the Filament form state from a UniversityProfile record.
     */
    private function fillFormFromProfile(UniversityProfile $profile): void
    {
        $this->form->fill([
            'unit_code' => $profile->unit_code,
            'name' => $profile->name,
            'name_en' => $profile->name_en,
            'short_name' => $profile->short_name,
            'institution_type' => $profile->institution_type ?: UniversityProfile::TYPE_UNIVERSITAS,
            'ref_supervising_institution_id' => $profile->ref_supervising_institution_id,
            'established_period_id' => $profile->established_period_id,
            'establishment_decree_number' => $profile->establishment_decree_number,
            'establishment_decree_date' => $profile->establishment_decree_date?->format('Y-m-d'),
            'rector_name' => $profile->rector_name,
            'vice_rector_1_name' => $profile->vice_rector_1_name,
            'vice_rector_2_name' => $profile->vice_rector_2_name,
            'vice_rector_3_name' => $profile->vice_rector_3_name,
            'vice_rector_4_name' => $profile->vice_rector_4_name,
            'accreditation_agency' => $profile->accreditation_agency ?: 'BAN-PT',
            'accreditation_rank' => $profile->accreditation_rank,
            'accreditation_score' => $profile->accreditation_score,
            'accreditation_decree_number' => $profile->accreditation_decree_number,
            'accreditation_decree_date' => $profile->accreditation_decree_date?->format('Y-m-d'),
            'accreditation_valid_from' => $profile->accreditation_valid_from?->format('Y-m-d'),
            'accreditation_valid_until' => $profile->accreditation_valid_until?->format('Y-m-d'),
            'accreditation_certificate_path' => $profile->accreditation_certificate_path,
            'vision' => $profile->vision,
            'mission' => $profile->mission,
            'address' => $profile->address,
            'phone' => $profile->phone,
            'email' => $profile->email,
            'website' => $profile->website,
            'fax' => $profile->fax,
        ]);
    }

    /**
     * Build datalist autocomplete suggestions from active lecturers and academic/staff users.
     *
     * @return list<string>
     */
    private function officialNameSuggestions(): array
    {
        $lecturerNames = Lecturer::query()
            ->withoutUnitScope()
            ->where('is_active', true)
            ->orderBy('full_name')
            ->get()
            ->map(static fn (Lecturer $lecturer): string => trim($lecturer->display_name))
            ->filter();

        $staffNames = User::query()
            ->where('is_active', true)
            ->whereHas('roles', static function ($query): void {
                $query->whereIn('name', [
                    UserRole::SuperAdmin->value,
                    UserRole::AcademicAdmin->value,
                    UserRole::FacultyAdmin->value,
                    UserRole::Lecturer->value,
                    UserRole::AdmissionAdmin->value,
                    UserRole::FinanceAdmin->value,
                ]);
            })
            ->orderBy('name')
            ->pluck('name')
            ->map(static fn (mixed $name): string => trim((string) $name))
            ->filter();

        return $lecturerNames
            ->merge($staffNames)
            ->unique()
            ->sort()
            ->values()
            ->all();
    }
}
