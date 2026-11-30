<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Hanya untuk dev (password default 'password'). Di server, user dibuat oleh deploy/setup-ubuntu-22.04.sh dengan password acak.
        foreach (['admin' => 'Administrator', 'owner' => 'Owner', 'master' => 'Master'] as $role => $name) {
            User::updateOrCreate(
                ['username' => $role],
                [
                    'name' => $name,
                    'email' => "{$role}@example.com",
                    'password' => env('SEED_PASSWORD', 'password'),
                    'role' => $role,
                ]
            );
        }
        $this->call(ProductSeeder::class);
    }
}
