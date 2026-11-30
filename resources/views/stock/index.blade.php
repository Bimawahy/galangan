@extends('layouts.admin')
@section('title', 'Riwayat Stok')
@section('content')
@php $n = fn ($v) => rtrim(rtrim(number_format($v, 2, ',', '.'), '0'), ','); @endphp
<h1>Riwayat Stok</h1>

<div class="card">
    <h2>Catat stok masuk / koreksi</h2>
    <form method="POST" action="{{ route('stock.store') }}" class="row">
        @csrf
        <div><label>Produk</label>
            <select name="product_id" required>
                @foreach ($products as $p)
                    <option value="{{ $p->id }}" @selected(old('product_id') == $p->id)>{{ $p->name }} (sisa {{ $n($p->stock) }} {{ $p->unit }})</option>
                @endforeach
            </select>
        </div>
        <div><label>Jenis</label>
            <select name="type"><option value="masuk">Stok masuk</option><option value="koreksi" @selected(old('type') === 'koreksi')>Koreksi (+/−)</option></select>
        </div>
        <div><label>Jumlah</label><input name="qty" type="number" step="0.01" value="{{ old('qty') }}" required></div>
        <div><label>Supplier</label><input name="supplier" value="{{ old('supplier') }}"></div>
        <div><label>Catatan</label><input name="note" value="{{ old('note') }}"></div>
        <button class="btn">Simpan</button>
    </form>
    @foreach ($errors->all() as $e)<div class="err">{{ $e }}</div>@endforeach
</div>

<div class="card">
    <form method="GET" class="row" style="margin-bottom:14px">
        <div><label>Filter produk</label>
            <select name="product"><option value="">Semua</option>
                @foreach ($products as $p)<option value="{{ $p->id }}" @selected(request('product') == $p->id)>{{ $p->name }}</option>@endforeach
            </select>
        </div>
        <button class="btn ghost">Filter</button>
    </form>
    <table>
        <tr><th>Waktu</th><th>Produk</th><th>Jenis</th><th class="r">Jumlah</th><th>Supplier</th><th>Catatan</th><th>Oleh</th></tr>
        @forelse ($moves as $m)
            <tr>
                <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
                <td>{{ $m->product->name }}</td>
                <td><span class="badge {{ $m->qty < 0 ? 'low' : 'ok' }}">{{ ucfirst($m->type) }}</span></td>
                <td class="r">{{ $m->qty > 0 ? '+' : '' }}{{ $n($m->qty) }} {{ $m->product->unit }}</td>
                <td>{{ $m->supplier }}</td>
                <td>{{ $m->note }}</td>
                <td>{{ $m->user->name }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Belum ada pergerakan stok.</td></tr>
        @endforelse
    </table>
    <div class="pager">{{ $moves->links() }}</div>
</div>
@endsection
