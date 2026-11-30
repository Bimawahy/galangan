<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait ScopesForUserBranch
{
    /** Admin terikat cabang; owner/master melihat semua cabang. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->branch_id !== null && $user->activeRole() === 'admin') {
            $query->where($this->getTable().'.branch_id', $user->branch_id);
        }

        return $query;
    }
}