<?php

namespace App\Http\Controllers;

use App\Models\PembayaranUpah;
use App\Services\ReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        $filters = Validator::make($request->all(), [
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
        ])->validate();
        $start = $filters['start'] ?? null;
        $end = $filters['end'] ?? null;
        $upah = $reports->upah($start, $end);
        $biaya = $reports->biayaOperasional($start, $end);
        $totalUpah = (float) $upah->sum('total_upah');
        $upahDibayar = $reports->totalPembayaranTercatatUntukUpah($upah->modelKeys());

        return Inertia::render('Laporan/Index', [
            'pekerjaan' => $reports->pekerjaan($start, $end),
            'upah' => $upah,
            'pembayaran' => PembayaranUpah::with('details.upah.pekerja')
                ->when($start, fn ($query) => $query->whereDate('tanggal_pembayaran', '>=', $start))
                ->when($end, fn ($query) => $query->whereDate('tanggal_pembayaran', '<=', $end))
                ->latest()
                ->get(),
            'biaya' => $biaya,
            'ringkasan' => [
                'total_upah_nonpanen' => $totalUpah,
                'total_upah_dibayar' => $upahDibayar,
                'total_upah_belum_dibayar' => max(0, $totalUpah - $upahDibayar),
                'total_biaya_pekerjaan_kebun' => $totalUpah + $biaya['total'],
                'pengeluaran_kas' => $upahDibayar + $biaya['dibayar'],
            ],
            'filters' => ['start' => $start, 'end' => $end],
        ]);
    }

    public function dailyPrint(Request $request, ReportService $reports): View
    {
        $filters = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
        ]);

        return view('reports.rekap-harian-print', [
            'report' => $reports->rekapHarian($filters['tanggal']),
        ]);
    }
}
