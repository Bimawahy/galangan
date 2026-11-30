@extends('layouts.admin')
@section('title', $customer->name)
@section('content')
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp
@php $bolehEdit = in_array(auth()->user()->activeRole(), ['admin', 'master']); @endphp
<h1>{{ $customer->name }}</h1>
<div class="card" style="max-width:560px">
    @if ($bolehEdit)
        <form method="POST" action="{{ route('customers.update', $customer) }}">
            @csrf @method('PUT')
            <div class="field"><label>Nama</label><input name="name" value="{{ old('name', $customer->name) }}" required>@error('name')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field"><label>Telepon</label><input name="phone" value="{{ old('phone', $customer->phone) }}">@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
            <div class="field"><label>Alamat</label><input name="address" value="{{ old('address', $customer->address) }}">@error('address')<div class="err">{{ $message }}</div>@enderror</div>
            <button class="btn">Simpan</button>
            <a class="btn ghost" href="{{ route('customers.index') }}">Kembali</a>
        </form>
    @else
        <table>
            <tr><th style="width:120px">Nama</th><td>{{ $customer->name }}</td></tr>
            <tr><th>Telepon</th><td>{{ $customer->phone ?: '—' }}</td></tr>
            <tr><th>Alamat</th><td>{{ $customer->address ?: '—' }}</td></tr>
        </table>
        <a class="btn ghost" href="{{ route('customers.index') }}" style="margin-top:14px">Kembali</a>
    @endif
</div>
<div class="card">
    <h2>20 transaksi terakhir</h2>
    <table>
        <tr><th>Invoice</th><th>Tanggal</th><th class="r">Total</th><th class="r">Piutang</th></tr>
        @forelse ($sales as $s)
            <tr>
                <td><a href="{{ route('sales.show', $s) }}"><b>{{ $s->invoice_no }}</b></a></td>
                <td>{{ $s->created_at->format('d/m/Y') }}</td>
                <td class="r">{{ $rp($s->total) }}</td>
                <td class="r">{{ $s->total > $s->paid ? $rp($s->total - $s->paid) : '—' }}</td>
            </tr>
        @empty
            <tr><td colspan="4" class="muted">Belum ada transaksi.</td></tr>
        @endforelse
    </table>
</div>
@endsection
