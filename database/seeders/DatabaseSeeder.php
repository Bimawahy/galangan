<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya untuk dev (password default 'password'). Di server, user dibuat oleh deploy/setup-ubuntu-22.04.sh dengan password acak.
        $branchId = Branch::query()->where('code', 'PST')->value('id');

        foreach (['admin' => 'Administrator', 'owner' => 'Owner', 'master' => 'Master'] as $role => $name) {
            User::updateOrCreate(
                ['username' => $role],
                [
                    'name' => $name,
                    'email' => "{$role}@example.com",
                    'password' => env('SEED_PASSWORD', 'password'),
                    'role' => $role,
                    'branch_id' => $role === 'admin' ? $branchId : null,
                ]
            );
        }
        $this->call(ProductSeeder::class);
    }
}
