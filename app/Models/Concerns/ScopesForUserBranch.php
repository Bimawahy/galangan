<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

trait ScopesForUserBranch
{
    /** Admin terikat cabang; owner/master melihat semua cabang. */
    public function scopeForUser(Builder $query, User $user): Builder
    {
        if ($user->activeRole() === 'admin') {
            $branchId = $user->operationalBranchId();
            if ($branchId !== null) {
                $query->where($this->getTable().'.branch_id', $branchId);
            }
        }

        return $query;
    }
}