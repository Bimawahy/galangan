<?php

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('galangan:reset-akun', function () {
    $plain = env('SEED_PASSWORD', 'password');
    $branchId = Branch::query()->where('code', 'PST')->value('id');
    foreach (['admin' => 'Administrator', 'owner' => 'Owner', 'master' => 'Master'] as $role => $name) {
        User::updateOrCreate(
            ['username' => $role],
            [
                'name' => $name,
                'email' => "{$role}@example.com",
                'password' => $plain,
                'role' => $role,
                'branch_id' => $role === 'admin' ? $branchId : null,
            ]
        );
    }
    $this->info("Akun admin, owner, master direset. Password: {$plain}");
})->purpose('Reset username/password akun demo (tanpa mengubah produk)');
