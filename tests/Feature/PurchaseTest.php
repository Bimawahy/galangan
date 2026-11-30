<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembelian_menambah_stok_dan_mencatat_riwayat(): void
    {
        $branchId = Branch::query()->where('code', 'PST')->value('id');
        $admin = User::factory()->create(['role' => 'admin', 'branch_id' => $branchId]);
        $p = Product::create(['name' => 'Pasir', 'category' => 'Pasir', 'unit' => 'm3', 'price' => 100000, 'stock' => 5, 'min_stock' => 1]);

        $this->actingAs($admin)->post('/pembelian', [
            'supplier' => 'CV Maju',
            'items' => [
                ['product_id' => $p->id, 'qty' => 10, 'unit_price' => 80000],
            ],
        ])->assertRedirect();

        $this->assertEquals(15, $p->fresh()->stock);
        $pb = Purchase::first();
        $this->assertStringStartsWith('PB-', $pb->purchase_no);
        $this->assertSame(800000, $pb->total);
        $this->assertSame('masuk', StockMovement::where('product_id', $p->id)->latest('id')->value('type'));
    }
}