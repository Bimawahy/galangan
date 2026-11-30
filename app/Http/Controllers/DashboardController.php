<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();
        $today = Carbon::today();
        $month = Carbon::now()->startOfMonth();
        $sales = fn () => Sale::query()->forUser($user);

        $stats = [
            'omzet_hari' => $sales()->where('created_at', '>=', $today)->sum('total'),
            'trx_hari' => $sales()->where('created_at', '>=', $today)->count(),
            'omzet_bulan' => $sales()->where('created_at', '>=', $month)->sum('total'),
            'piutang' => $sales()->whereColumn('paid', '<', 'total')->get()->sum(fn ($s) => $s->total - $s->paid),
        ];

        $chart = collect(range(6, 0))->map(function ($i) use ($user) {
            $d = Carbon::today()->subDays($i);
            return [
                'label' => $d->format('d/m'),
                'total' => (int) Sale::forUser($user)->whereBetween('created_at', [$d, $d->copy()->endOfDay()])->sum('total'),
            ];
        });

        $top = SaleItem::query()
            ->selectRaw('product_name, unit, SUM(qty) as qty, SUM(subtotal) as omzet')
            ->whereHas('sale', fn ($q) => $q->forUser($user)->where('created_at', '>=', $month))
            ->groupBy('product_name', 'unit')
            ->orderByDesc('omzet')
            ->limit(5)
            ->get();

        $role = auth()->user()->activeRole();
        $lowStock = in_array($role, ['owner', 'master'], true)
            ? Product::where('active', true)->whereColumn('stock', '<=', 'min_stock')->orderBy('stock')->get()
            : collect();

        return view('dashboard', [
            'stats' => $stats,
            'chart' => $chart,
            'top' => $top,
            'lowStock' => $lowStock,
            'recent' => Sale::with('user')->forUser($user)->latest()->limit(6)->get(),
        ]);
    }
}
