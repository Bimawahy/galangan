@extends('layouts.admin')
@section('title', 'Pelanggan')
@section('content')
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp
<h1>Pelanggan</h1>
<div class="card">
    <form method="GET" class="row" style="margin-bottom:14px">
        <div><label>Cari</label><input name="q" value="{{ request('q') }}" placeholder="Nama pelanggan"></div>
        <button class="btn ghost">Cari</button>
    </form>
    <p class="muted">Pelanggan dibuat otomatis saat nama diisi di Kasir.</p>
    <table>
        <tr><th>Nama</th><th>Telepon</th><th class="r">Transaksi</th><th class="r">Total belanja</th><th class="r">Piutang</th><th></th></tr>
        @forelse ($customers as $c)
            @php $utang = ($c->omzet ?? 0) - ($c->dibayar ?? 0); @endphp
            <tr>
                <td><b>{{ $c->name }}</b></td>
                <td>{{ $c->phone }}</td>
                <td class="r">{{ $c->sales_count }}</td>
                <td class="r">{{ $rp($c->omzet ?? 0) }}</td>
                <td class="r">@if ($utang > 0)<span class="badge low">{{ $rp($utang) }}</span>@else — @endif</td>
                <td class="r"><a class="btn ghost sm" href="{{ route('customers.edit', $c) }}">Detail</a></td>
            </tr>
        @empty
            <tr><td colspan="6" class="muted">Belum ada pelanggan.</td></tr>
        @endforelse
    </table>
    <div class="pager">{{ $customers->links() }}</div>
</div>
@endsection
