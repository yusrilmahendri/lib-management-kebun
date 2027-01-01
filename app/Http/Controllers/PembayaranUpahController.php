<?php

namespace App\Http\Controllers;

use App\Models\PembayaranUpah;
use App\Models\UpahHarian;
use App\Services\PembayaranUpahService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PembayaranUpahController extends Controller
{
    public function index(Request $request)
    {
        $tanggal = $request->string('tanggal')->toString() ?: now()->toDateString();
        $upah = UpahHarian::with('pekerja')->whereDate('tanggal', $tanggal)->latest()->get();

        return Inertia::render('Pembayaran/Index', ['tanggal' => $tanggal, 'upah' => $upah, 'riwayat' => PembayaranUpah::query()->whereNull('deleted_at')->with('details.upah.pekerja')->latest()->limit(20)->get()]);
    }

    public function printReceipt(int $pembayaran): View
    {
        $payment = PembayaranUpah::query()
            ->whereNull('deleted_at')
            ->whereHas('details', fn ($details) => $details->where('nominal', '>', 0))
            ->with('details.upah.pekerja')
            ->findOrFail($pembayaran);
        $details = $payment->details
            ->filter(fn ($detail): bool => $detail->upah !== null && (float) $detail->nominal > 0)
            ->values();

        return view('reports.bukti-pembayaran-print', [
            'payment' => $payment,
            'details' => $details,
        ]);
    }

    public function store(Request $request, PembayaranUpahService $service)
    {
        $data = $request->validate(['tanggal_pembayaran' => 'required|date', 'upah_ids' => 'required|array|min:1', 'upah_ids.*' => 'integer', 'catatan' => 'nullable|string']);
        try {
            $payment = $service->pay($data['upah_ids'], $data['tanggal_pembayaran'], $data['catatan']);

            return back()->with('success', "Pembayaran {$payment->nomor_rekap} berhasil disimpan.");
        } catch (\RuntimeException $e) {
            return back()->withErrors(['pembayaran' => $e->getMessage()]);
        }
    }

    public function payAll(Request $request, PembayaranUpahService $service)
    {
        $tanggal = $request->validate(['tanggal' => 'required|date'])['tanggal'];
        $ids = UpahHarian::whereDate('tanggal', $tanggal)->where('status_pembayaran', '!=', 'sudah_dibayar')->pluck('id')->all();
        if (! $ids) {
            return back()->withErrors(['pembayaran' => 'Tidak ada upah yang belum dibayar pada tanggal tersebut.']);
        }
        $payment = $service->pay($ids, $tanggal, 'Pembayaran tunai seluruh upah pada tanggal '.$tanggal);

        return back()->with('success', "Pembayaran seluruh upah {$payment->nomor_rekap} berhasil.");
    }
}
