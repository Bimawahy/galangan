<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class V2Test extends TestCase
{
    use RefreshDatabase;

    private function admin(): static
    {
        $branchId = \App\Models\Branch::query()->where('code', 'PST')->value('id');

        return $this->actingAs(User::factory()->create([
            'username' => uniqid('a'),
            'role' => 'admin',
            'branch_id' => $branchId,
        ]));
    }

    private function owner(): static
    {
        return $this->actingAs(User::factory()->create(['username' => uniqid('o'), 'role' => 'owner']));
    }

    private function product(): Product
    {
        return Product::create(['name' => 'Pasir', 'category' => 'Pasir', 'unit' => 'm3', 'price' => 100000, 'stock' => 10, 'min_stock' => 1]);
    }

    public function test_penjualan_dengan_diskon_membuat_pelanggan_dan_mencatat_stok_keluar(): void
    {
        $p = $this->product();
        $this->admin()->postJson('/kasir', [
            'customer_name' => 'Pak Budi', 'payment_method' => 'tunai', 'discount' => 50000,
            'items' => [['id' => $p->id, 'qty' => 3]],
        ])->assertOk();

        $sale = Sale::first();
        $this->assertSame(250000, $sale->total);
        $this->assertSame(50000, $sale->discount);
        $this->assertSame('Pak Budi', Customer::first()->name);
        $this->assertEquals(7, $p->fresh()->stock);
        $this->assertEquals(-3, StockMovement::first()->qty);
    }

    public function test_diskon_melebihi_total_ditolak(): void
    {
        $p = $this->product();
        $this->admin()->postJson('/kasir', [
            'payment_method' => 'tunai', 'discount' => 999999, 'items' => [['id' => $p->id, 'qty' => 1]],
        ])->assertUnprocessable();
        $this->assertEquals(10, $p->fresh()->stock);
    }

    public function test_stok_masuk_menambah_dan_koreksi_tidak_boleh_minus(): void
    {
        $p = $this->product();
        $this->admin()->post('/stok', ['product_id' => $p->id, 'type' => 'masuk', 'qty' => 5, 'supplier' => 'CV Maju'])->assertRedirect();
        $this->assertEquals(15, $p->fresh()->stock);

        $this->post('/stok', ['product_id' => $p->id, 'type' => 'koreksi', 'qty' => -100])->assertSessionHasErrors('qty');
        $this->assertEquals(15, $p->fresh()->stock);
        $this->assertSame(1, StockMovement::count());
    }

    public function test_laporan_dan_csv(): void
    {
        $sale = Sale::create([
            'invoice_no' => 'T-1',
            'user_id' => User::factory()->create()->id,
            'branch_id' => \App\Models\Branch::query()->where('code', 'PST')->value('id'),
            'total' => 300,
            'paid' => 100,
        ]);
        $this->owner()->get('/laporan')->assertOk()->assertSee('Rp 300');
        $res = $this->get('/laporan?export=csv')->assertOk()->assertDownload();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $res->streamedContent());
        $body = $res->streamedContent();
        $this->assertStringContainsString('RINGKASAN', $body);
        $this->assertStringContainsString('PER HARI', $body);
        $this->assertStringContainsString('DETAIL TRANSAKSI', $body);
        $this->assertStringContainsString('No;Invoice;Tanggal;Kasir;', $body);
    }
}
