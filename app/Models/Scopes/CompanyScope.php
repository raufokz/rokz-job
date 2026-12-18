<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class CompanyScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (Auth::check()) {
            $user = Auth::user();

            // Admin bypasses company scope for platform-wide administration
            if ($user->isAdmin()) {
                return;
            }

            if ($user->isEmployer()) {
                $primaryCompany = $user->primaryCompany();
                if ($primaryCompany) {
                    $builder->where($model->getTable().'.company_id', $primaryCompany->id);
                } else {
                    // Prevent access if employer has no associated company
                    $builder->whereRaw('1 = 0');
                }
            }
        }
    }
}
