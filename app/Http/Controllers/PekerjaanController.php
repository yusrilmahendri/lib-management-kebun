<?php

namespace App\Http\Controllers;

use App\Models\JenisPekerjaan;
use App\Models\KategoriBiaya;
use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\ReferensiBlokKebun;
use App\Services\PekerjaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;

class PekerjaanController extends Controller
{
    public function index(Request $request)
    {
        $q = Pekerjaan::with(['jenisPekerjaan', 'bloks.blok', 'penugasans.pekerja']);
        if ($request->filled('tanggal')) {
            $q->whereDate('tanggal', $request->tanggal);
        }
        if ($request->filled('status')) {
            $q->where('status', $request->status);
        }

        return Inertia::render('Pekerjaan/Index', ['pekerjaan' => $q->latest('tanggal')->paginate(20)->withQueryString()]);
    }

    public function create()
    {
        return Inertia::render('Pekerjaan/Create', ['pekerja' => Pekerja::with('profil')->orderBy('nama')->get(), 'blok' => ReferensiBlokKebun::orderBy('nama')->get(), 'jenis' => JenisPekerjaan::where('aktif', true)->orderBy('nama')->get(), 'kategoriBiaya' => KategoriBiaya::where('status', 'aktif')->orderBy('nama')->get(['id', 'nama'])]);
    }

    public function store(Request $request, PekerjaanService $service)
    {
        $validator = Validator::make($request->all(), [
            'tanggal' => 'required|date',
            'jenis_pekerjaan_id' => 'required|exists:workforce_jenis_pekerjaan,id',
            'deskripsi' => 'nullable|string',
            'catatan' => 'nullable|string',
            'status' => 'required|in:direncanakan,sedang_dikerjakan,selesai,dilanjutkan,dibatalkan',
            'blok_ids' => 'nullable|array',
            'blok_ids.*' => 'integer|exists:blok_kebun,id',
            'pekerja_ids' => 'required|array|min:1',
            'pekerja_ids.*' => 'exists:pekerja,id',
            'biaya_operasional' => 'nullable|array|max:50',
            'biaya_operasional.*.kategori_biaya_id' => 'required_with:biaya_operasional|integer|exists:workforce_kategori_biaya,id',
            'biaya_operasional.*.tanggal' => 'required_with:biaya_operasional|date',
            'biaya_operasional.*.nama' => 'required_with:biaya_operasional|string|max:255',
            'biaya_operasional.*.kuantitas' => 'nullable|numeric|min:0.001|max:999999999999.999',
            'biaya_operasional.*.satuan' => 'nullable|string|max:100',
            'biaya_operasional.*.harga_satuan' => 'nullable|numeric|min:0.01|max:9999999999999.99',
            'biaya_operasional.*.jumlah' => 'nullable|numeric|min:0.01|max:9999999999999.99',
            'biaya_operasional.*.metode_pembayaran' => 'nullable|in:tunai,transfer,lainnya',
            'biaya_operasional.*.status_pembayaran' => 'nullable|in:sudah_dibayar,belum_dibayar',
            'biaya_operasional.*.bukti_pembayaran' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'biaya_operasional.*.catatan' => 'nullable|string|max:5000',
            'biaya_operasional.*.blok_ids' => 'nullable|array',
            'biaya_operasional.*.blok_ids.*' => 'integer|exists:blok_kebun,id',
        ]);
        $validator->after(function ($validator): void {
            foreach ($validator->getData()['biaya_operasional'] ?? [] as $index => $item) {
                if ((! filled($item['kuantitas'] ?? null) || ! filled($item['harga_satuan'] ?? null))
                    && blank($item['jumlah'] ?? null)) {
                    $validator->errors()->add(
                        "biaya_operasional.{$index}.jumlah",
                        'Isi total nominal atau kuantitas beserta harga satuan.',
                    );
                }
            }
        });
        $data = $validator->validate();
        $extra = $request->except(['blok_ids', 'pekerja_ids', 'biaya_operasional', 'tanggal', 'jenis_pekerjaan_id', 'deskripsi', 'catatan', 'status']);
        $service->create(array_merge($extra, $data));

        return redirect()->route('pekerjaan.index')->with('success', 'Pekerjaan berhasil disimpan. Upah harian diperbarui.');
    }

    public function show(Pekerjaan $pekerjaan)
    {
        return Inertia::render('Pekerjaan/Show', ['pekerjaan' => $pekerjaan->load(['jenisPekerjaan', 'bloks.blok', 'penugasans.pekerja', 'biayaOperasional.kategoriBiaya', 'biayaOperasional.bloks'])]);
    }

    public function update(Request $request, Pekerjaan $pekerjaan)
    {
        $data = $request->validate(['status' => 'required|in:direncanakan,sedang_dikerjakan,selesai,dilanjutkan,dibatalkan', 'catatan' => 'nullable|string']);
        $pekerjaan->update($data);

        return back()->with('success', 'Status pekerjaan diperbarui.');
    }

    public function destroy(Pekerjaan $pekerjaan)
    {
        $pekerjaan->delete();

        return back()->with('success', 'Pekerjaan dibatalkan.');
    }
}
