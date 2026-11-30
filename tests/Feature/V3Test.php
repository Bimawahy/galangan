<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Sale;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V3Test extends TestCase
{
    use RefreshDatabase;

    public function test_admin_hanya_melihat_penjualan_cabang_sendiri(): void
    {
        $pusat = Branch::query()->where('code', 'PST')->first();
        $cabangB = Branch::create(['name' => 'Cabang Timur', 'code' => 'TIM']);

        $adminPusat = User::factory()->create(['username' => uniqid('a1'), 'role' => 'admin', 'branch_id' => $pusat->id]);
        $adminTimur = User::factory()->create(['username' => uniqid('a2'), 'role' => 'admin', 'branch_id' => $cabangB->id]);
        $owner = User::factory()->create(['username' => uniqid('o'), 'role' => 'owner', 'branch_id' => null]);

        $salePusat = Sale::create(['invoice_no' => 'PUSAT-1', 'user_id' => $adminPusat->id, 'branch_id' => $pusat->id, 'total' => 100, 'paid' => 100]);
        $saleTimur = Sale::create(['invoice_no' => 'TIMUR-1', 'user_id' => $adminTimur->id, 'branch_id' => $cabangB->id, 'total' => 200, 'paid' => 200]);

        $this->actingAs($adminPusat)->get('/penjualan')->assertOk()->assertSee('PUSAT-1')->assertDontSee('TIMUR-1');
        $this->actingAs($adminTimur)->get('/penjualan')->assertOk()->assertSee('TIMUR-1')->assertDontSee('PUSAT-1');

        $this->actingAs($adminPusat)->get(route('sales.show', $saleTimur))->assertForbidden();
        $this->actingAs($owner)->get('/penjualan')->assertOk()->assertSee('PUSAT-1')->assertSee('TIMUR-1');
    }
}