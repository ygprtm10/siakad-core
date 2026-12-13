<?php

namespace App\Filament\Spmbfront\Pages\Auth;

use App\Enums\FeeBlockingStage;
use App\Models\Admission\Applicant;
use App\Models\Finance\Invoice;
use App\Models\User;
use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Schema;
use Filament\Support\Components\Attributes\Unexposed;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;
use Illuminate\Validation\ValidationException;
use SensitiveParameter;

/**
 * Dedicated native Filament login page at /spmbfront/login accepting
 * Registration Number (ID Pendaftar) and PIN (ddmmyyyy), blocking login
 * until the Admission Form fee invoice is settled (paid or waived).
 */
class SpmbfrontLogin extends Login
{
    public ?string $unpaidInvoiceUrl = null;

    public ?string $unpaidRegistrationNumber = null;

    #[Unexposed]
    public function mount(): void
    {
        if (Filament::auth()->check()) {
            $user = Filament::auth()->user();

            if ($user instanceof User && $user->canAccessPanel(Filament::getPanel('spmbfront'))) {
                redirect()->to(Filament::getPanel('spmbfront')->getUrl() ?? url('/spmbfront'));

                return;
            }
        }

        $this->form->fill();
    }

    #[Unexposed]
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                $this->getRegistrationNumberFormComponent(),
                $this->getPinFormComponent(),
                $this->getRememberFormComponent(),
            ]);
    }

    /**
     * Authenticate the applicant using ID Pendaftar + PIN (ddmmyyyy) and enforce
     * that any Admission Form fee invoice is paid or waived before entering /spmbfront.
     */
    public function authenticate(): ?LoginResponse
    {
        $this->unpaidInvoiceUrl = null;
        $this->unpaidRegistrationNumber = null;

        try {
            $this->rateLimit(5);
        } catch (TooManyRequestsException $exception) {
            $this->getRateLimitedNotification($exception)?->send();

            return null;
        }

        $data = $this->form->getState();
        $credentials = $this->getCredentialsFromFormData($data);

        if (! Filament::auth()->attempt($credentials, (bool) ($data['remember'] ?? false))) {
            $this->throwFailureValidationException();
        }

        $user = Filament::auth()->user();
        $panel = Filament::getCurrentOrDefaultPanel();

        if (! $user instanceof User || ! $user->canAccessPanel($panel)) {
            Filament::auth()->logout();
            $this->throwFailureValidationException();
        }

        // Enforce form fee settlement before permitting access to the Applicant Journey portal.
        $applicant = Applicant::query()
            ->where('user_id', $user->getKey())
            ->first();

        if ($applicant !== null) {
            /** @var Invoice|null $formInvoice */
            $formInvoice = Invoice::query()
                ->where('applicant_id', $applicant->getKey())
                ->where('blocking_stage', FeeBlockingStage::AdmissionForm->value)
                ->latest('id')
                ->first();

            if ($formInvoice !== null && ! $formInvoice->status->isSettled()) {
                Filament::auth()->logout();

                $this->unpaidRegistrationNumber = $applicant->registration_number;
                $this->unpaidInvoiceUrl = route('pmb.invoice', [
                    'registrationNumber' => $applicant->registration_number,
                ]);

                throw ValidationException::withMessages([
                    'data.registration_number' => __('pmb.spmbfront.login.unpaid_error', [
                        'url' => $this->unpaidInvoiceUrl,
                    ]),
                ]);
            }
        }

        session()->regenerate();

        return app(LoginResponse::class);
    }

    /**
     * Build the ID Pendaftar (Registration Number) input field.
     */
    protected function getRegistrationNumberFormComponent(): Component
    {
        return TextInput::make('registration_number')
            ->label(__('pmb.spmbfront.login.fields.registration_number'))
            ->placeholder(__('pmb.spmbfront.login.fields.registration_number_placeholder'))
            ->required()
            ->autocomplete('username')
            ->autofocus()
            ->extraInputAttributes(['tabindex' => 1]);
    }

    /**
     * Build the PIN (ddmmyyyy) password input field.
     */
    protected function getPinFormComponent(): Component
    {
        return TextInput::make('password')
            ->label(__('pmb.spmbfront.login.fields.pin'))
            ->placeholder(__('pmb.spmbfront.login.fields.pin_placeholder'))
            ->password()
            ->revealable(filament()->arePasswordsRevealable())
            ->autocomplete('current-password')
            ->required()
            ->extraInputAttributes(['tabindex' => 2]);
    }

    /**
     * Resolve authentication credentials from ID Pendaftar (username) and PIN (password).
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $identifier = trim((string) ($data['registration_number'] ?? ''));

        $applicant = Applicant::query()
            ->with('user')
            ->where('registration_number', $identifier)
            ->first();

        $username = $applicant?->user?->username ?? $identifier;

        return [
            'username' => $username,
            'password' => $data['password'],
        ];
    }

    /**
     * Attach authentication failure validation errors to the registration_number field.
     */
    protected function throwFailureValidationException(): never
    {
        throw ValidationException::withMessages([
            'data.registration_number' => __('filament-panels::auth/pages/login.messages.failed'),
        ]);
    }

    #[Unexposed]
    public function getTitle(): string|Htmlable
    {
        return __('pmb.spmbfront.login.title');
    }

    #[Unexposed]
    public function getHeading(): string|Htmlable|null
    {
        return __('pmb.spmbfront.login.heading');
    }

    #[Unexposed]
    public function getSubheading(): string|Htmlable|null
    {
        if ($this->unpaidInvoiceUrl !== null) {
            $safeUrl = e($this->unpaidInvoiceUrl);
            $linkText = e(__('pmb.spmbfront.login.pay_invoice_link'));
            $notice = e(__('pmb.spmbfront.login.unpaid_subheading'));

            return new HtmlString(
                $notice.' <a href="'.$safeUrl.'" style="text-decoration: underline; font-weight: 700;">'.$linkText.'</a>'
            );
        }

        return __('pmb.spmbfront.login.subheading');
    }
}

