@extends('layouts.admin')
@section('title', 'Pembelian Stok')
@section('content')
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); $n = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ','); @endphp
<h1>Pembelian Stok</h1>

<div class="card">
    <h2>Catat pembelian baru</h2>
    <p class="muted">Stok produk akan <b>bertambah</b> otomatis setelah disimpan.</p>
    <form method="POST" action="{{ route('purchases.store') }}" id="form-pembelian">
        @csrf
        <div class="row">
            <div class="field"><label>Supplier / sumber</label><input name="supplier" value="{{ old('supplier') }}" placeholder="CV Pasir Jaya"></div>
            <div class="field"><label>Catatan</label><input name="note" value="{{ old('note') }}"></div>
        </div>
        <table style="margin:12px 0">
            <thead>
                <tr><th>Produk</th><th class="r" style="width:110px">Qty</th><th class="r" style="width:130px">Harga beli / unit</th><th style="width:40px"></th></tr>
            </thead>
            <tbody id="lines">
                <tr class="line">
                    <td>
                        <select name="items[0][product_id]" required>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->name }} (stok {{ $n($p->stock) }} {{ $p->unit }})</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input name="items[0][qty]" type="number" step="0.01" min="0.01" required></td>
                    <td><input name="items[0][unit_price]" type="number" min="0" placeholder="Opsional"></td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        <button type="button" class="btn ghost sm" id="add-line">+ Baris</button>
        <button type="submit" class="btn" style="margin-left:8px">Simpan pembelian</button>
    </form>
    @foreach ($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
</div>

<div class="card">
    <h2>Riwayat pembelian</h2>
    <table>
        <tr><th>No. PB</th><th>Waktu</th><th>Supplier</th><th class="r">Item</th><th class="r">Total</th><th>Oleh</th></tr>
        @forelse ($purchases as $p)
            <tr>
                <td><a href="{{ route('purchases.show', $p) }}"><b>{{ $p->purchase_no }}</b></a></td>
                <td>{{ $p->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $p->supplier ?: '—' }}</td>
                <td class="r">{{ $p->items_count }}</td>
                <td class="r">{{ $rp($p->total) }}</td>
                <td>{{ $p->user->name }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Belum ada pembelian.</td></tr>
        @endforelse
    </table>
    <div class="pager">{{ $purchases->links() }}</div>
</div>

<script>
const products = @json($products);
let lineIdx = 1;
document.getElementById('add-line').onclick = () => {
    const opts = products.map(p => `<option value="${p.id}">${p.name}</option>`).join('');
    document.getElementById('lines').insertAdjacentHTML('beforeend',
        `<tr class="line"><td><select name="items[${lineIdx}][product_id]" required>${opts}</select></td>
        <td><input name="items[${lineIdx}][qty]" type="number" step="0.01" min="0.01" required></td>
        <td><input name="items[${lineIdx}][unit_price]" type="number" min="0" placeholder="Opsional"></td>
        <td><button type="button" class="x" title="Hapus">×</button></td></tr>`);
    lineIdx++;
};
document.getElementById('lines').onclick = e => {
    if (e.target.classList.contains('x')) { e.target.closest('tr').remove(); }
};
</script>
<style>.x{background:none;border:0;color:var(--danger);cursor:pointer;font-size:18px}</style>
@endsection