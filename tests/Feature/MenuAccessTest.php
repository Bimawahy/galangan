<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuAccessTest extends TestCase
{
    use RefreshDatabase;

    /** @dataProvider roleMenus */
    public function test_menu_utama_bisa_dibuka(string $username, array $open, array $closed): void
    {
        $this->seed(DatabaseSeeder::class);
        Product::create(['name' => 'Pasir', 'category' => 'Pasir', 'unit' => 'm3', 'price' => 100000, 'stock' => 10, 'min_stock' => 1]);

        $user = User::where('username', $username)->firstOrFail();
        $this->actingAs($user);

        foreach ($open as $url) {
            $this->get($url)->assertOk("{$username} gagal buka {$url}");
        }
        foreach ($closed as $url) {
            $this->get($url)->assertForbidden("{$username} seharusnya tidak bisa {$url}");
        }
    }

    public static function roleMenus(): array
    {
        return [
            'admin' => [
                'admin',
                ['/dashboard', '/kasir', '/produk', '/penjualan', '/surat-jalan', '/stok', '/pembelian', '/pelanggan'],
                ['/laporan', '/master'],
            ],
            'owner' => [
                'owner',
                ['/dashboard', '/penjualan', '/laporan', '/pelanggan'],
                ['/kasir', '/produk', '/stok', '/surat-jalan', '/master'],
            ],
            'master' => [
                'master',
                ['/dashboard', '/kasir', '/produk', '/penjualan', '/surat-jalan', '/stok', '/pembelian', '/pelanggan', '/laporan', '/master'],
                [],
            ],
        ];
    }
}