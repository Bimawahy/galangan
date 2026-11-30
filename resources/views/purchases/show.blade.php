@extends('layouts.admin')
@section('title', $purchase->purchase_no)
@section('content')
@php $rp = fn ($n) => 'Rp '.number_format($n, 0, ',', '.'); @endphp
<a class="btn ghost" href="{{ route('purchases.index') }}">← Pembelian</a>
<div class="card" style="margin-top:16px;max-width:640px">
    <h2>{{ $purchase->purchase_no }}</h2>
    <p class="muted" style="margin-top:0">
        {{ $purchase->created_at->format('d/m/Y H:i') }} · {{ $purchase->user->name }}<br>
        Supplier: {{ $purchase->supplier ?: '—' }}@if($purchase->note)<br>Catatan: {{ $purchase->note }}@endif
    </p>
    <table>
        <tr><th>Produk</th><th class="r">Qty</th><th class="r">Harga beli</th><th class="r">Subtotal</th></tr>
        @foreach ($purchase->items as $i)
            <tr>
                <td>{{ $i->product_name }}</td>
                <td class="r">{{ rtrim(rtrim(number_format($i->qty, 2, ',', '.'), '0'), ',') }} {{ $i->unit }}</td>
                <td class="r">{{ $i->unit_price ? $rp($i->unit_price) : '—' }}</td>
                <td class="r">{{ $i->subtotal ? $rp($i->subtotal) : '—' }}</td>
            </tr>
        @endforeach
        <tr><td colspan="3" class="r"><b>Total pembelian</b></td><td class="r"><b>{{ $rp($purchase->total) }}</b></td></tr>
    </table>
</div>
@endsection