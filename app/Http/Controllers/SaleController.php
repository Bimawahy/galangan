<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $sales = Sale::with('user', 'branch')->withCount('items')
            ->forUser($user)
            ->when($request->filled('from'), fn ($q) => $q->whereDate('created_at', '>=', $request->from))
            ->when($request->filled('to'), fn ($q) => $q->whereDate('created_at', '<=', $request->to))
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('invoice_no', '%'.$request->q.'%')
                ->orWhereLike('customer_name', '%'.$request->q.'%')
                ->orWhereLike('vehicle_plate', '%'.$request->q.'%')))
            ->latest()->paginate(15)->withQueryString();

        // Hanya tampilkan kolom cabang jika benar-benar ada lebih dari satu kantor.
        $showBranch = Branch::count() > 1 && $user->branch_id === null;

        return view('sales.index', compact('sales', 'showBranch'));
    }

    public function show(Sale $sale): View
    {
        abort_unless(request()->user()->canAccessBranch($sale->branch_id), 403);
        $sale->load('items', 'user', 'branch');

        return view('sales.show', compact('sale'));
    }

    public function suratJalanIndex(Request $request): View
    {
        $sales = Sale::withCount('items')
            ->forUser($request->user())
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('invoice_no', '%'.$request->q.'%')
                ->orWhereLike('customer_name', '%'.$request->q.'%')
                ->orWhereLike('vehicle_plate', '%'.$request->q.'%')))
            ->latest()->paginate(15)->withQueryString();

        return view('sales.surat-jalan-index', compact('sales'));
    }

    public function suratJalan(Sale $sale): View
    {
        abort_unless(request()->user()->canAccessBranch($sale->branch_id), 403);
        $sale->load('items');

        return view('sales.surat-jalan', compact('sale'));
    }

    public function settle(Sale $sale): RedirectResponse
    {
        abort_unless(request()->user()->canAccessBranch($sale->branch_id), 403);
        $sale->update(['paid' => $sale->total]);

        return back()->with('ok', 'Piutang dilunasi.');
    }
}
