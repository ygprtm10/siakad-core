<?php

namespace App\Filament\Academic\Pages\AppSettings;

use App\Enums\UserRole;
use App\Livewire\Academic\AllowedAttendanceIpsTable;
use App\Models\Academic\AcademicAppSetting;
use App\Models\User;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Livewire;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

/**
 * Custom Filament 5 auto-saving settings page for SIM Akademik
 * Setting > Setting Aplikasi (ms-settingapk/detail).
 *
 * @property-read Schema $form
 */
class ManageAppSettings extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'ms-settingapk/detail';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.academic.pages.app-settings.manage-app-settings';

    /**
     * Live form state bound to the singleton academic_app_settings row (id = 1).
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function getNavigationGroup(): ?string
    {
        return __('academic.nav_groups.setting');
    }

    public static function getNavigationLabel(): string
    {
        return __('academic.app_settings.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('academic.app_settings.title');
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
        $setting = AcademicAppSetting::current();

        $this->form->fill([
            'require_biodata_before_krs' => (bool) $setting->require_biodata_before_krs,
            'show_thesis_grade_composition' => (bool) $setting->show_thesis_grade_composition,
            'lock_attendance_on_arrears' => (bool) $setting->lock_attendance_on_arrears,
            'lock_lecture_schedule_edit' => (bool) $setting->lock_lecture_schedule_edit,
            'hide_thesis_exam_notes_between_examiners' => (bool) $setting->hide_thesis_exam_notes_between_examiners,
            'auto_lecturer_attendance' => (bool) $setting->auto_lecturer_attendance,
            'allow_substitute_lecturer_attendance' => (bool) $setting->allow_substitute_lecturer_attendance,
            'transcript_grade_policy' => (string) ($setting->transcript_grade_policy ?: AcademicAppSetting::POLICY_BEST),
            'show_temp_transcript_number' => (bool) $setting->show_temp_transcript_number,
            'show_student_points_in_graduation' => (bool) $setting->show_student_points_in_graduation,
            'ktm_front_bg_path' => $setting->ktm_front_bg_path,
            'ktm_back_bg_path' => $setting->ktm_back_bg_path,
        ]);
    }

    /**
     * Build the 5-section native Filament 5 auto-saving settings schema.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->columns(1)
            ->components([
                Callout::make(__('academic.app_settings.callout.heading'))
                    ->info()
                    ->description(__('academic.app_settings.callout.description'))
                    ->columnSpanFull(),

                Section::make(__('academic.app_settings.sections.student_activity.title'))
                    ->description(__('academic.app_settings.sections.student_activity.description'))
                    ->icon(Heroicon::OutlinedAcademicCap)
                    ->schema([
                        $this->makeAutoSaveToggle('require_biodata_before_krs'),
                        $this->makeAutoSaveToggle('show_thesis_grade_composition'),
                        $this->makeAutoSaveToggle('lock_attendance_on_arrears'),
                    ]),

                Section::make(__('academic.app_settings.sections.lecturer_activity.title'))
                    ->description(__('academic.app_settings.sections.lecturer_activity.description'))
                    ->icon(Heroicon::OutlinedUserGroup)
                    ->schema([
                        $this->makeAutoSaveToggle('lock_lecture_schedule_edit'),
                        $this->makeAutoSaveToggle('hide_thesis_exam_notes_between_examiners'),
                        $this->makeAutoSaveToggle('auto_lecturer_attendance'),
                        Livewire::make(AllowedAttendanceIpsTable::class)
                            ->key('allowed-attendance-ips-table'),
                        $this->makeAutoSaveToggle('allow_substitute_lecturer_attendance'),
                    ]),

                Section::make(__('academic.app_settings.sections.transcript.title'))
                    ->description(__('academic.app_settings.sections.transcript.description'))
                    ->icon(Heroicon::OutlinedDocumentText)
                    ->schema([
                        Select::make('transcript_grade_policy')
                            ->label(__('academic.app_settings.fields.transcript_grade_policy'))
                            ->helperText(__('academic.app_settings.helpers.transcript_grade_policy'))
                            ->options(static fn (): array => AcademicAppSetting::transcriptGradePolicyOptions())
                            ->selectablePlaceholder(false)
                            ->native(false)
                            ->live()
                            ->afterStateUpdated(function (?string $state): void {
                                if (! in_array($state, AcademicAppSetting::TRANSCRIPT_GRADE_POLICIES, true)) {
                                    return;
                                }

                                $this->persistColumn('transcript_grade_policy', $state);
                            }),
                        $this->makeAutoSaveToggle('show_temp_transcript_number'),
                    ]),

                Section::make(__('academic.app_settings.sections.graduation.title'))
                    ->description(__('academic.app_settings.sections.graduation.description'))
                    ->icon(Heroicon::OutlinedTrophy)
                    ->schema([
                        $this->makeAutoSaveToggle('show_student_points_in_graduation'),
                    ]),

                Section::make(__('academic.app_settings.sections.ktm.title'))
                    ->description(__('academic.app_settings.sections.ktm.description'))
                    ->icon(Heroicon::OutlinedIdentification)
                    ->columns(2)
                    ->schema([
                        $this->makeKtmUrlEntry('ktm_front_bg_path', 'ktm_front_bg_url'),
                        $this->makeKtmUrlEntry('ktm_back_bg_path', 'ktm_back_bg_url'),
                        $this->makeKtmFileUpload('ktm_front_bg_path'),
                        $this->makeKtmFileUpload('ktm_back_bg_path'),
                    ]),
            ]);
    }

    /**
     * Build a live auto-saving Filament Toggle bound to a single AcademicAppSetting boolean column.
     */
    private function makeAutoSaveToggle(string $column): Toggle
    {
        return Toggle::make($column)
            ->label(__('academic.app_settings.fields.'.$column))
            ->helperText(__('academic.app_settings.helpers.'.$column))
            ->live()
            ->afterStateUpdated(function (bool $state) use ($column): void {
                $this->persistColumn($column, $state);
            });
    }

    /**
     * Build a read-only URL TextEntry with a direct "Lihat gambar" link action when an image exists.
     */
    private function makeKtmUrlEntry(string $pathColumn, string $entryKey): TextEntry
    {
        return TextEntry::make($entryKey)
            ->label(__('academic.app_settings.fields.'.$entryKey))
            ->state(fn (): ?string => $this->resolvePublicUrl($pathColumn))
            ->placeholder(__('academic.app_settings.placeholders.no_image_uploaded'))
            ->copyable()
            ->suffixAction(
                Action::make('view_'.$pathColumn)
                    ->label(__('academic.app_settings.actions.view_image'))
                    ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                    ->color('info')
                    ->url(fn (): ?string => $this->resolvePublicUrl($pathColumn), shouldOpenInNewTab: true)
                    ->visible(fn (): bool => $this->resolvePublicUrl($pathColumn) !== null),
            );
    }

    /**
     * Build an auto-saving FileUpload field for KTM front/back background images (JPG/PNG, max 2 MB).
     */
    private function makeKtmFileUpload(string $column): FileUpload
    {
        return FileUpload::make($column)
            ->label(__('academic.app_settings.fields.'.$column))
            ->helperText(__('academic.app_settings.helpers.'.$column))
            ->disk('public')
            ->directory('ktm-backgrounds')
            ->image()
            ->acceptedFileTypes(['image/jpeg', 'image/png'])
            ->maxSize(2048)
            ->live()
            ->afterStateUpdated(function (FileUpload $component, mixed $state) use ($column): void {
                $this->persistUploadedImage($component, $column, $state);
            });
    }

    /**
     * Persist an uploaded KTM background image (or clear it when removed) immediately.
     */
    private function persistUploadedImage(FileUpload $component, string $column, mixed $state): void
    {
        $setting = AcademicAppSetting::current();
        $previousPath = $setting->getAttribute($column);

        if (blank($state) || (is_array($state) && $state === [])) {
            $setting->forceFill([$column => null])->save();

            if (is_string($previousPath) && $previousPath !== '' && Storage::disk('public')->exists($previousPath)) {
                Storage::disk('public')->delete($previousPath);
            }

            $this->sendSavedNotification();

            return;
        }

        $component->saveUploadedFiles();
        $savedState = $component->getState();

        $savedPath = is_array($savedState)
            ? (string) (reset($savedState) ?: '')
            : (string) ($savedState ?? '');

        if ($savedPath === '') {
            return;
        }

        if (is_string($previousPath) && $previousPath !== '' && $previousPath !== $savedPath && Storage::disk('public')->exists($previousPath)) {
            Storage::disk('public')->delete($previousPath);
        }

        $setting->forceFill([$column => $savedPath])->save();

        $this->sendSavedNotification();
    }

    /**
     * Persist a single column update to the singleton AcademicAppSetting row and notify the user.
     */
    private function persistColumn(string $column, mixed $value): void
    {
        $setting = AcademicAppSetting::current();
        $setting->forceFill([$column => $value])->save();

        $this->sendSavedNotification();
    }

    /**
     * Resolve the public storage URL for a KTM background image column, or null when unset.
     */
    private function resolvePublicUrl(string $column): ?string
    {
        $path = AcademicAppSetting::current()->getAttribute($column);

        if (! is_string($path) || trim($path) === '') {
            return null;
        }

        return Storage::disk('public')->url($path);
    }

    /**
     * Dispatch a subtle Filament success notification confirming auto-save completion.
     */
    private function sendSavedNotification(): void
    {
        Notification::make()
            ->success()
            ->title(__('academic.app_settings.notifications.saved'))
            ->send();
    }
}
