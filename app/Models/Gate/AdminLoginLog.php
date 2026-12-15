<?php

namespace App\Models\Gate;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Audit record capturing every user authentication sign-in and sign-out event
 * with an auto-incrementing per-user activity sequence number.
 */
class AdminLoginLog extends Model
{
    protected $table = 'admin_login_logs';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'username',
        'user_name',
        'activity',
        'activity_sequence',
        'ip_address',
        'user_agent',
        'logged_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'activity_sequence' => 'integer',
            'logged_at' => 'datetime',
        ];
    }

    /**
     * The user account associated with this authentication log entry.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Record a login or logout event for the given user with an incremented per-user activity sequence.
     */
    public static function recordForUser(
        User $user,
        string $activity = 'login',
        ?string $ipAddress = null,
        ?string $userAgent = null,
        ?CarbonInterface $loggedAt = null,
    ): self {
        $normalizedActivity = in_array(strtolower($activity), ['login', 'logout'], true)
            ? strtolower($activity)
            : 'login';

        $username = filled($user->username)
            ? (string) $user->username
            : (filled($user->email) ? (string) $user->email : (string) $user->getKey());

        $previousSequence = (int) (static::query()
            ->where('user_id', $user->getKey())
            ->max('activity_sequence') ?? 0);

        $resolvedIp = $ipAddress ?? request()?->ip();
        $resolvedAgent = $userAgent ?? request()?->userAgent();

        return static::query()->create([
            'user_id' => $user->getKey(),
            'username' => Str::limit($username, 80, ''),
            'user_name' => Str::limit((string) $user->name, 150, ''),
            'activity' => $normalizedActivity,
            'activity_sequence' => $previousSequence + 1,
            'ip_address' => filled($resolvedIp) ? Str::limit((string) $resolvedIp, 45, '') : null,
            'user_agent' => filled($resolvedAgent) ? Str::limit((string) $resolvedAgent, 255, '') : null,
            'logged_at' => $loggedAt ?? now(),
        ]);
    }
}
