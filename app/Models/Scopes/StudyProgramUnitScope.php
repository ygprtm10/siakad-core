<?php

namespace App\Models\Scopes;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Restricts Eloquent queries to the authenticated user's assigned study programs.
 */
class StudyProgramUnitScope implements Scope
{
    /**
     * Apply the unit scope to a given Eloquent query builder.
     *
     * @param  Builder<Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::hasUser()) {
            return;
        }

        $user = Auth::user();

        if (! $user instanceof User || $user->hasFullUnitAccess()) {
            return;
        }

        $column = method_exists($model, 'getUnitScopeColumn')
            ? $model->getUnitScopeColumn()
            : 'study_program_id';

        $builder->whereIn(
            $model->qualifyColumn($column),
            $user->assignedStudyProgramIds(),
        );
    }
}
