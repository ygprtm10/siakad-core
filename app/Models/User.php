<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Models\Academic\Lecturer;
use App\Models\Academic\Student;
use App\Models\Admission\Applicant;
use App\Models\Gate\UserUnitScope;
use App\Models\Reference\StudyProgram;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Activitylog\Models\Concerns\LogsActivity;
use Spatie\Activitylog\Support\LogOptions;
use Spatie\Permission\Traits\HasRoles;

/**
 * Core authenticated user model supporting multi-panel Filament access, roles, and unit scopes.
 */
#[Fillable([
    'name',
    'username',
    'email',
    'phone',
    'password',
    'locale',
    'is_active',
    'expired_at',
    'is_email_valid',
    'default_password_plain',
    'last_login_at',
    'last_login_ip',
])]
#[Hidden(['password', 'remember_token', 'default_password_plain'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;
    use HasRoles;
    use LogsActivity;
    use Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'last_login_at' => 'datetime',
            'expired_at' => 'date',
            'is_active' => 'boolean',
            'is_email_valid' => 'boolean',
            'default_password_plain' => 'encrypted',
            'password' => 'hashed',
        ];
    }

    /**
     * Configure activity logging options for user profile changes.
     */
    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->useLogName('gate')
            ->logOnly(['name', 'username', 'email', 'phone', 'locale', 'is_active', 'expired_at', 'is_email_valid'])
            ->logOnlyDirty()
            ->dontLogEmptyChanges();
    }

    /**
     * Determine whether the user account has passed its configured expiration date.
     */
    public function isExpired(): bool
    {
        return $this->expired_at !== null && $this->expired_at->copy()->endOfDay()->isPast();
    }

    /**
     * Determine whether the user can access the given Filament panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active || $this->isExpired()) {
            return false;
        }

        return match ($panel->getId()) {
            'gate' => $this->hasAnyRole(UserRole::gatePanelRoles()),
            'admin' => $this->hasAnyRole(UserRole::adminPanelRoles()),
            'academic' => $this->hasAnyRole(UserRole::academicPanelRoles()),
            'finance' => $this->hasAnyRole(UserRole::financePanelRoles()),
            'spmb' => $this->hasAnyRole(UserRole::admissionPanelRoles()),
            'bridgefeeder' => $this->hasAnyRole(UserRole::bridgefeederPanelRoles()),
            'student' => $this->hasRole(UserRole::Student->value),
            'spmbfront' => $this->hasRole(UserRole::Applicant->value),
            default => false,
        };
    }

    /**
     * Determine whether this user is allowed to impersonate other accounts.
     */
    public function canImpersonate(): bool
    {
        return $this->is_active && ! $this->isExpired() && $this->hasAnyRole([
            UserRole::SuperAdmin->value,
            UserRole::AdmissionAdmin->value,
        ]);
    }

    /**
     * Determine whether this user account can be impersonated.
     */
    public function canBeImpersonated(): bool
    {
        return $this->is_active && ! $this->isExpired() && ! $this->hasRole(UserRole::SuperAdmin->value);
    }

    /**
     * Resolve the default Filament panel path for this user's primary role.
     */
    public function getPrimaryPanelPath(): string
    {
        if ($this->hasRole(UserRole::SuperAdmin->value)) {
            return '/admin';
        }

        if ($this->hasAnyRole(UserRole::academicPanelRoles())) {
            return '/academic';
        }

        if ($this->hasRole(UserRole::FinanceAdmin->value)) {
            return '/finance';
        }

        if ($this->hasRole(UserRole::AdmissionAdmin->value)) {
            return '/spmb';
        }

        if ($this->hasRole(UserRole::Student->value)) {
            return '/student';
        }

        if ($this->hasRole(UserRole::Applicant->value)) {
            return '/spmbfront';
        }

        return '/gate';
    }

    /**
     * Determine whether this user bypasses study program unit scope restrictions.
     */
    public function hasFullUnitAccess(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin->value);
    }

    /**
     * Get the list of study program IDs assigned to this user.
     *
     * @return array<int, int>
     */
    public function assignedStudyProgramIds(): array
    {
        return UserUnitScope::query()
            ->where('user_id', $this->getKey())
            ->pluck('study_program_id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Check whether this user is authorized to manage a specific study program.
     */
    public function canAccessStudyProgram(int $studyProgramId): bool
    {
        if ($this->hasFullUnitAccess()) {
            return true;
        }

        return in_array($studyProgramId, $this->assignedStudyProgramIds(), true);
    }

    /**
     * Get the unit scope assignments belonging to this user.
     *
     * @return HasMany<UserUnitScope, $this>
     */
    public function unitScopes(): HasMany
    {
        return $this->hasMany(UserUnitScope::class, 'user_id');
    }

    /**
     * Get the study programs assigned to this user via unit scopes.
     *
     * @return BelongsToMany<StudyProgram, $this>
     */
    public function studyPrograms(): BelongsToMany
    {
        return $this->belongsToMany(
            StudyProgram::class,
            'gate_user_unit_scopes',
            'user_id',
            'study_program_id',
        )->withoutUnitScope()->withTimestamps();
    }

    /**
     * Get the admission applicant profile linked to this user account.
     *
     * @return HasOne<Applicant, $this>
     */
    public function applicant(): HasOne
    {
        return $this->hasOne(Applicant::class, 'user_id');
    }

    /**
     * Get the enrolled student profile linked to this user account.
     *
     * @return HasOne<Student, $this>
     */
    public function student(): HasOne
    {
        return $this->hasOne(Student::class, 'user_id')->withoutUnitScope();
    }

    /**
     * Get the lecturer profile linked to this user account.
     *
     * @return HasOne<Lecturer, $this>
     */
    public function lecturer(): HasOne
    {
        return $this->hasOne(Lecturer::class, 'user_id')->withoutUnitScope();
    }
}
