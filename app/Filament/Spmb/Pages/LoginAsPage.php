<?php

namespace App\Filament\Spmb\Pages;

use App\Models\Admission\Applicant;
use App\Models\User;
use App\Services\Admission\ApplicantImpersonationService;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Features\SupportRedirects\Redirector;
use UnitEnum;

/**
 * SEVIMA-style top-level Login As (set_loginas) page on /spmb allowing admission staff
 * to search an applicant, preview their registration profile, and seamlessly enter /spmbfront.
 *
 * @property-read Schema $form
 */
class LoginAsPage extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $slug = 'set-loginas';

    protected static string|UnitEnum|null $navigationGroup = null;

    protected static ?int $navigationSort = 4;

    protected static string|BackedEnum|null $navigationIcon = null;

    protected string $view = 'filament.spmb.pages.login-as-page';

    /**
     * Livewire state bag backing the searchable applicant selector form.
     *
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /**
     * Currently selected applicant ID driving the preview card and impersonation action.
     */
    public ?int $selectedApplicantId = null;

    public static function getNavigationIcon(): string|BackedEnum|Htmlable|null
    {
        return null;
    }

    public static function getNavigationLabel(): string
    {
        return __('spmb.login_as.navigation_label');
    }

    public function getTitle(): string|Htmlable
    {
        return __('spmb.login_as.title');
    }

    public function getSubheading(): string|Htmlable|null
    {
        return __('spmb.login_as.subheading');
    }

    /**
     * Initialize the applicant search form state.
     */
    public function mount(): void
    {
        $this->form->fill([
            'applicantId' => null,
        ]);
    }

    /**
     * Configure the reactive searchable applicant selector form.
     */
    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('applicantId')
                    ->label(__('spmb.login_as.search.placeholder'))
                    ->placeholder(__('spmb.login_as.search.placeholder'))
                    ->searchable()
                    ->searchPrompt(__('spmb.login_as.search.search_prompt'))
                    ->noSearchResultsMessage(__('spmb.login_as.search.no_results'))
                    ->getSearchResultsUsing(
                        static fn (string $search): array => app(ApplicantImpersonationService::class)->searchApplicants($search),
                    )
                    ->getOptionLabelUsing(
                        static fn (mixed $value): ?string => app(ApplicantImpersonationService::class)->getOptionLabel($value),
                    )
                    ->live()
                    ->afterStateUpdated(function (mixed $state): void {
                        $this->selectedApplicantId = filled($state) ? (int) $state : null;
                        unset($this->selectedApplicant, $this->previewData);
                    }),
            ]);
    }

    /**
     * Apply the currently chosen applicant from the search form and refresh the preview card.
     */
    public function searchApplicant(): void
    {
        $state = $this->form->getState();
        $applicantId = $state['applicantId'] ?? null;

        if (blank($applicantId)) {
            $this->selectedApplicantId = null;
            unset($this->selectedApplicant, $this->previewData);

            Notification::make()
                ->warning()
                ->title(__('spmb.login_as.notifications.select_required'))
                ->send();

            return;
        }

        $this->selectedApplicantId = (int) $applicantId;
        unset($this->selectedApplicant, $this->previewData);

        if ($this->selectedApplicant === null) {
            $this->selectedApplicantId = null;
            unset($this->selectedApplicant, $this->previewData);

            Notification::make()
                ->warning()
                ->title(__('spmb.login_as.notifications.not_found'))
                ->send();
        }
    }

    /**
     * Clear the active search selection and reset the preview card to its empty state.
     */
    public function resetSelection(): void
    {
        $this->selectedApplicantId = null;
        $this->form->fill([
            'applicantId' => null,
        ]);
        unset($this->selectedApplicant, $this->previewData);
    }

    /**
     * Impersonate the selected applicant into /spmbfront without requiring their PIN.
     */
    public function loginAsApplicant(): RedirectResponse|Redirector|null
    {
        $impersonator = Auth::user();
        $applicant = $this->selectedApplicant;

        if (! $impersonator instanceof User || $applicant === null) {
            Notification::make()
                ->warning()
                ->title(__('spmb.login_as.notifications.select_required'))
                ->send();

            return null;
        }

        try {
            app(ApplicantImpersonationService::class)->impersonateApplicant($impersonator, $applicant);
        } catch (AuthorizationException $exception) {
            Notification::make()
                ->danger()
                ->title($exception->getMessage())
                ->send();

            return null;
        }

        return redirect()->to(url('/spmbfront'));
    }

    /**
     * Resolve the currently selected applicant with eager-loaded relations for preview.
     */
    #[Computed]
    public function selectedApplicant(): ?Applicant
    {
        return app(ApplicantImpersonationService::class)->findApplicantForPreview($this->selectedApplicantId);
    }

    /**
     * Build the view-ready preview card dataset for the Blade template.
     *
     * @return array{
     *     has_applicant: bool,
     *     applicant_id: int|null,
     *     registration_number: string,
     *     full_name: string,
     *     initials: string,
     *     photo_url: string|null,
     *     program_choices: list<string>,
     *     information: string,
     *     status_label: string|null,
     *     status_color: string|array<int|string, string>|null,
     *     email: string|null,
     *     phone: string|null,
     * }
     */
    #[Computed]
    public function previewData(): array
    {
        return app(ApplicantImpersonationService::class)->buildPreviewData($this->selectedApplicant);
    }
}
