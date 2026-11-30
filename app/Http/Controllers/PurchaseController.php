<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $purchases = Purchase::with('user')->withCount('items')
            ->forUser($request->user())
            ->latest()
            ->paginate(15)
            ->withQueryString();
        $products = Product::where('active', true)->orderBy('name')->get(['id', 'name', 'unit', 'stock']);

        return view('purchases.index', compact('purchases', 'products'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'supplier' => ['nullable', 'string', 'max:120'],
            'note' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:100000'],
            'items.*.unit_price' => ['nullable', 'integer', 'min:0'],
        ], [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.min' => 'Tambahkan minimal satu barang.',
        ]);

        $purchase = DB::transaction(function () use ($data, $request) {
            $branchId = BranchContext::resolveForUser($request->user());
            $lines = [];
            $moves = [];
            $total = 0;

            foreach ($data['items'] as $row) {
                $product = Product::lockForUpdate()->find($row['product_id']);
                if (! $product) {
                    throw ValidationException::withMessages(['items' => 'Produk tidak ditemukan.']);
                }
                $qty = round((float) $row['qty'], 2);
                $unitPrice = (int) ($row['unit_price'] ?? 0);
                $subtotal = (int) round($qty * $unitPrice);
                $total += $subtotal;

                $product->increment('stock', $qty);
                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'unit' => $product->unit,
                    'qty' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ];
                $moves[] = [
                    'product_id' => $product->id,
                    'user_id' => $request->user()->id,
                    'branch_id' => $branchId,
                    'type' => 'masuk',
                    'qty' => $qty,
                    'supplier' => $data['supplier'] ?? null,
                    'note' => 'Pembelian',
                ];
            }

            $purchase = Purchase::create([
                'purchase_no' => 'TMP-'.uniqid(),
                'user_id' => $request->user()->id,
                'branch_id' => $branchId,
                'supplier' => $data['supplier'] ?? null,
                'total' => $total,
                'note' => $data['note'] ?? null,
            ]);
            $purchase->update([
                'purchase_no' => 'PB-'.now()->format('Ymd').'-'.str_pad($purchase->id, 4, '0', STR_PAD_LEFT),
            ]);
            $purchase->items()->createMany($lines);

            $pb = $purchase->purchase_no;
            foreach ($moves as &$m) {
                $m['note'] = 'Pembelian '.$pb;
                $m['created_at'] = $m['updated_at'] = now();
            }
            StockMovement::insert($moves);

            return $purchase;
        });

        return redirect()->route('purchases.show', $purchase)->with('ok', 'Pembelian disimpan & stok ditambah.');
    }

    public function show(Request $request, Purchase $purchase): View
    {
        abort_unless($request->user()->canAccessBranch($purchase->branch_id), 403);
        $purchase->load('items', 'user');

        return view('purchases.show', compact('purchase'));
    }
}