<?php

namespace App\Filament\Admission\Pages\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Auth\Pages\Register;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Self-registration page for prospective students on the /admission Filament panel.
 */
class RegisterApplicant extends Register
{
    /**
     * Create the new applicant user account and assign the applicant role.
     *
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(array $data): Model
    {
        $baseUsername = Str::lower(Str::before((string) $data['email'], '@'));
        $sanitized = preg_replace('/[^a-z0-9._-]/', '', $baseUsername) ?: 'applicant';
        $username = $sanitized;
        $counter = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = sprintf('%s%d', $sanitized, $counter);
            $counter++;
        }

        /** @var User $user */
        $user = $this->getUserModel()::create([
            'name' => $data['name'],
            'username' => $username,
            'email' => $data['email'],
            'password' => $data['password'],
            'locale' => app()->getLocale() === 'en' ? 'en' : 'id',
            'is_active' => true,
        ]);

        $user->assignRole(UserRole::Applicant->value);

        return $user;
    }
}
