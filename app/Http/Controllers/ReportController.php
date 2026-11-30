<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): mixed
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
        $from = Carbon::parse($request->input('from') ?: now()->startOfMonth())->startOfDay();
        $to = Carbon::parse($request->input('to') ?: now())->endOfDay();
        $user = $request->user();

        $sales = fn () => Sale::forUser($user)->whereBetween('created_at', [$from, $to]);

        if ($request->query('export') === 'csv') {
            $perDay = $sales()->selectRaw('date(created_at) as hari, COUNT(*) as trx, SUM(total) as omzet')
                ->groupBy('hari')->orderBy('hari')->get();
            $perMethod = $sales()->selectRaw('payment_method, COUNT(*) as trx, SUM(total) as omzet')
                ->groupBy('payment_method')->get();
            $perProduct = SaleItem::query()
                ->whereHas('sale', fn ($q) => $q->forUser($user)->whereBetween('created_at', [$from, $to]))
                ->selectRaw('product_name, unit, SUM(qty) as qty, SUM(subtotal) as omzet')
                ->groupBy('product_name', 'unit')->orderByDesc('omzet')->get();
            $rows = $sales()->with('user')->withCount('items')->orderBy('created_at')->get();

            return $this->csv($rows, $from, $to, $perDay, $perMethod, $perProduct);
        }

        $summary = $sales()->selectRaw('COUNT(*) as trx, COALESCE(SUM(total),0) as omzet, COALESCE(SUM(discount),0) as diskon, COALESCE(SUM(total-paid),0) as piutang')->first();
        // shortcut: date() ada di SQLite/MySQL/Postgres-compatible? Postgres juga mendukung date(); SQL Server tidak, ganti ke CAST bila pindah.
        $perDay =$sales()->selectRaw('date(created_at) as hari, COUNT(*) as trx, SUM(total) as omzet')->groupBy('hari')->orderBy('hari')->get();
        $perMethod = $sales()->selectRaw('payment_method, COUNT(*) as trx, SUM(total) as omzet')->groupBy('payment_method')->get();
        $perProduct = SaleItem::query()
            ->whereHas('sale', fn ($q) => $q->forUser($user)->whereBetween('created_at', [$from, $to]))
            ->selectRaw('product_name, unit, SUM(qty) as qty, SUM(subtotal) as omzet')
            ->groupBy('product_name', 'unit')->orderByDesc('omzet')->get();

        return view('reports.index', compact('from', 'to', 'summary', 'perDay', 'perMethod', 'perProduct'));
    }

    private function csv($sales, Carbon $from, Carbon $to, $perDay, $perMethod, $perProduct): StreamedResponse
    {
        // Pemisah ; supaya kolom tidak “numpuk” di satu sel saat dibuka di Excel (locale Indonesia).
        $sep = ';';
        $methods = ['tunai' => 'Tunai', 'transfer' => 'Transfer', 'tempo' => 'Tempo'];

        return response()->streamDownload(function () use ($sales, $from, $to, $sep, $methods, $perDay, $perMethod, $perProduct) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 untuk Excel

            $row = fn (array $cols) => fputcsv($out, $cols, $sep);
            $table = function (string $title, array $headers, iterable $lines) use ($row) {
                $row([$title]);
                $row($headers);
                foreach ($lines as $line) {
                    $row($line);
                }
                $row([]);
            };

            $row(['Laporan Penjualan — Galian Pasir POS']);
            $row(['Dicetak', now()->format('d/m/Y H:i')]);
            $row(['Periode', $from->format('d/m/Y').' s/d '.$to->format('d/m/Y')]);
            $row([]);

            $omzet = $sales->sum('total');
            $diskon = $sales->sum('discount');
            $piutang = $sales->sum(fn ($s) => $s->total - $s->paid);

            $table('RINGKASAN', ['Keterangan', 'Nilai'], [
                ['Jumlah transaksi', $sales->count()],
                ['Total omzet (Rp)', $omzet],
                ['Total diskon (Rp)', $diskon],
                ['Total piutang (Rp)', $piutang],
            ]);

            $table('PER HARI', ['Tanggal', 'Jumlah transaksi', 'Omzet (Rp)'], $perDay->map(fn ($d) => [
                Carbon::parse($d->hari)->format('d/m/Y'),
                $d->trx,
                $d->omzet,
            ]));

            $table('PER METODE BAYAR', ['Metode', 'Jumlah transaksi', 'Omzet (Rp)'], $perMethod->map(fn ($m) => [
                $methods[$m->payment_method] ?? $m->payment_method,
                $m->trx,
                $m->omzet,
            ]));

            $table('PER PRODUK', ['Produk', 'Satuan', 'Qty terjual', 'Omzet (Rp)'], $perProduct->map(fn ($p) => [
                $p->product_name,
                $p->unit,
                round((float) $p->qty, 2),
                $p->omzet,
            ]));

            $no = 0;
            $table('DETAIL TRANSAKSI', [
                'No', 'Invoice', 'Tanggal', 'Kasir', 'Pelanggan', 'Plat kendaraan', 'Metode bayar',
                'Jumlah baris', 'Subtotal barang (Rp)', 'Diskon (Rp)', 'Total (Rp)', 'Dibayar (Rp)', 'Piutang (Rp)', 'Status', 'Catatan',
            ], $sales->map(function ($s) use ($methods, &$no) {
                $piutang = $s->total - $s->paid;

                return [
                    ++$no,
                    $s->invoice_no,
                    $s->created_at->format('d/m/Y H:i'),
                    $s->user?->name ?? '',
                    $s->customer_name ?: 'Umum',
                    $s->vehicle_plate ?? '',
                    $methods[$s->payment_method] ?? $s->payment_method,
                    $s->items_count,
                    $s->total + $s->discount,
                    $s->discount,
                    $s->total,
                    $s->paid,
                    $piutang,
                    $piutang <= 0 ? 'Lunas' : 'Ada piutang',
                    $s->note ?? '',
                ];
            }));

            fclose($out);
        }, 'laporan-'.$from->format('Ymd').'-'.$to->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}
