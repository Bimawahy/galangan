<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;

class BranchContext
{
    /** Cabang operasional user (admin wajib punya branch_id). */
    public static function resolveForUser(User $user): int
    {
        $id = $user->operationalBranchId();

        return $id ?? (int) Branch::query()->orderBy('id')->value('id');
    }
}