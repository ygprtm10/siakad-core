<?php

namespace App\Services\Gate;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

/**
 * Handles secure default password generation, password resets, and explicit password changes
 * with Gate audit logging (never logging plaintext secrets).
 */
class UserPasswordService
{
    private const UPPER = 'ABCDEFGHJKLMNPQRSTUVWXYZ';

    private const LOWER = 'abcdefghijkmnopqrstuvwxyz';

    private const DIGITS = '23456789';

    /**
     * Generate an alphanumeric default password of the requested length (default 8 characters).
     */
    public function generateDefaultPassword(int $length = 8): string
    {
        $length = max(8, $length);
        $pool = self::UPPER.self::LOWER.self::DIGITS;

        $chars = [
            self::UPPER[random_int(0, strlen(self::UPPER) - 1)],
            self::LOWER[random_int(0, strlen(self::LOWER) - 1)],
            self::DIGITS[random_int(0, strlen(self::DIGITS) - 1)],
        ];

        $poolMax = strlen($pool) - 1;

        while (count($chars) < $length) {
            $chars[] = $pool[random_int(0, $poolMax)];
        }

        // Fisher-Yates shuffle using cryptographically secure random_int.
        for ($i = count($chars) - 1; $i > 0; $i--) {
            $j = random_int(0, $i);
            [$chars[$i], $chars[$j]] = [$chars[$j], $chars[$i]];
        }

        return implode('', $chars);
    }

    /**
     * Reset a user's password to their stored default password, generating one if empty.
     */
    public function resetToDefaultPassword(User $user): string
    {
        $plainPassword = filled($user->default_password_plain)
            ? (string) $user->default_password_plain
            : $this->generateDefaultPassword(8);

        $user->disableLogging();
        $user->forceFill([
            'default_password_plain' => $plainPassword,
            'password' => $plainPassword,
        ])->save();
        $user->enableLogging();

        $logger = activity('gate')
            ->performedOn($user)
            ->event('password_reset')
            ->withProperties([
                'target_user_id' => $user->getKey(),
                'target_username' => $user->username,
            ]);

        if (Auth::hasUser()) {
            $logger->causedBy(Auth::user());
        }

        $logger->log('Reset user password to default password');

        return $plainPassword;
    }

    /**
     * Update a user's password explicitly from the Change Password modal.
     */
    public function changePassword(User $user, string $newPassword): void
    {
        $user->disableLogging();
        $user->forceFill([
            'password' => $newPassword,
        ])->save();
        $user->enableLogging();

        $logger = activity('gate')
            ->performedOn($user)
            ->event('password_changed')
            ->withProperties([
                'target_user_id' => $user->getKey(),
                'target_username' => $user->username,
            ]);

        if (Auth::hasUser()) {
            $logger->causedBy(Auth::user());
        }

        $logger->log('Changed user password');
    }
}
