<?php

namespace App\Models\Concerns;

use App\Models\Scopes\StudyProgramUnitScope;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reusable trait to isolate model records by the authenticated user's study program scopes.
 */
trait HasUnitScope
{
    /**
     * Boot the HasUnitScope trait and register the global unit scope.
     */
    public static function bootHasUnitScope(): void
    {
        static::addGlobalScope(new StudyProgramUnitScope);
    }

    /**
     * Get the column name representing the study program identifier on this model.
     */
    public function getUnitScopeColumn(): string
    {
        return 'study_program_id';
    }

    /**
     * Scope a query explicitly for a given user's assigned study programs.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForUnitUser(Builder $query, User $user): Builder
    {
        $query->withoutGlobalScope(StudyProgramUnitScope::class);

        if ($user->hasFullUnitAccess()) {
            return $query;
        }

        return $query->whereIn(
            $this->qualifyColumn($this->getUnitScopeColumn()),
            $user->assignedStudyProgramIds(),
        );
    }

    /**
     * Bypass the study program unit scope for administrative queries.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeWithoutUnitScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(StudyProgramUnitScope::class);
    }
}
