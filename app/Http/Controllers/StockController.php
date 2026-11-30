<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StockController extends Controller
{
    public function index(Request $request): View
    {
        $moves = StockMovement::with('product', 'user')
            ->when($request->filled('product'), fn ($q) => $q->where('product_id', $request->product))
            ->latest('id')->paginate(20)->withQueryString();
        $products = Product::orderBy('name')->get(['id', 'name', 'unit', 'stock']);

        return view('stock.index', compact('moves', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'type' => ['required', Rule::in(['masuk', 'koreksi'])],
            'qty' => ['required', 'numeric', 'not_in:0', 'between:-100000,100000'],
            'supplier' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        // Stok masuk selalu positif; koreksi boleh negatif.
        $qty = $data['type'] === 'masuk' ? abs((float) $data['qty']) : (float) $data['qty'];

        DB::transaction(function () use ($data, $qty, $request) {
            $product = Product::lockForUpdate()->findOrFail($data['product_id']);
            if ($product->stock + $qty < 0) {
                throw ValidationException::withMessages(['qty' => 'Stok tidak boleh minus.']);
            }
            $product->increment('stock', $qty);
            StockMovement::create([
                ...$data,
                'qty' => $qty,
                'user_id' => $request->user()->id,
                'branch_id' => BranchContext::resolveForUser($request->user()),
            ]);
        });

        return back()->with('ok', 'Stok dicatat.');
    }
}
