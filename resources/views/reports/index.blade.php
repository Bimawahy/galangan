@extends('layouts.admin')
@section('title', 'Laporan')
@section('content')
@php
    $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.');
    $q = ['from' => $from->toDateString(), 'to' => $to->toDateString()];
@endphp
<h1>Laporan</h1>
<div class="card noprint">
    <form method="GET" class="row">
        <div><label>Dari</label><input type="date" name="from" value="{{ $q['from'] }}"></div>
        <div><label>Sampai</label><input type="date" name="to" value="{{ $q['to'] }}"></div>
        <button class="btn ghost">Tampilkan</button>
        <a class="btn" href="{{ route('reports', $q + ['export' => 'csv']) }}">⬇ CSV</a>
        <button type="button" class="btn ghost" onclick="window.print()">🖨️ Cetak</button>
    </form>
</div>

<div class="grid g4" style="margin-bottom:20px">
    <div class="card stat"><small>Omzet</small><b>{{ $rp($summary->omzet) }}</b></div>
    <div class="card stat"><small>Transaksi</small><b>{{ $summary->trx }}</b></div>
    <div class="card stat"><small>Diskon diberikan</small><b>{{ $rp($summary->diskon) }}</b></div>
    <div class="card stat"><small>Piutang periode ini</small><b>{{ $rp($summary->piutang) }}</b></div>
</div>

<div class="grid g2">
    <div class="card">
        <h2>Per hari</h2>
        <table>
            <tr><th>Tanggal</th><th class="r">Trx</th><th class="r">Omzet</th></tr>
            @forelse ($perDay as $d)
                <tr><td>{{ \Illuminate\Support\Carbon::parse($d->hari)->format('d/m/Y') }}</td><td class="r">{{ $d->trx }}</td><td class="r">{{ $rp($d->omzet) }}</td></tr>
            @empty
                <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
            @endforelse
        </table>
    </div>
    <div>
        <div class="card">
            <h2>Per metode bayar</h2>
            <table>
                <tr><th>Metode</th><th class="r">Trx</th><th class="r">Omzet</th></tr>
                @forelse ($perMethod as $m)
                    <tr><td>{{ ucfirst($m->payment_method) }}</td><td class="r">{{ $m->trx }}</td><td class="r">{{ $rp($m->omzet) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
                @endforelse
            </table>
        </div>
        <div class="card">
            <h2>Per produk</h2>
            <table>
                <tr><th>Produk</th><th class="r">Qty</th><th class="r">Omzet</th></tr>
                @forelse ($perProduct as $p)
                    <tr><td>{{ $p->product_name }}</td><td class="r">{{ rtrim(rtrim(number_format($p->qty, 2, ',', '.'), '0'), ',') }} {{ $p->unit }}</td><td class="r">{{ $rp($p->omzet) }}</td></tr>
                @empty
                    <tr><td colspan="3" class="muted">Tidak ada data.</td></tr>
                @endforelse
            </table>
        </div>
    </div>
</div>
@endsection
