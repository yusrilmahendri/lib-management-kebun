<?php

namespace App\Http\Controllers;

use App\Models\Pekerja;
use App\Models\ProfilPekerja;
use App\Models\RiwayatTarifPekerja;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

class PekerjaController extends Controller
{
    public function index(Request $request)
    {
        $q = Pekerja::query()->with('profil');
        if ($request->filled('search')) {
            $q->where('nama', 'like', '%'.$request->search.'%');
        }
        if ($request->filled('tarif')) {
            if ($request->tarif === 'terdaftar') {
                $q->whereHas('profil', fn ($p) => $p->whereNotNull('tarif_harian'));
            }
            if ($request->tarif === 'belum') {
                $q->whereDoesntHave('profil', fn ($p) => $p->whereNotNull('tarif_harian'));
            }
        }
        $pekerja = $q->orderBy('nama')->paginate(20)->withQueryString();
        $total = Pekerja::count();
        $terdaftar = ProfilPekerja::whereNotNull('tarif_harian')->distinct('pekerja_id')->count('pekerja_id');

        return Inertia::render('Pekerja/Index', [
            'pekerja' => $pekerja,
            'summary' => ['total' => $total, 'terdaftar' => $terdaftar, 'belum' => $total - $terdaftar],
        ]);
    }

    public function show(Pekerja $pekerja)
    {
        $upahPanen = DB::table('detail_upah')->where('pekerja_id', $pekerja->id)->orderByDesc('created_at')->get();

        return Inertia::render('Pekerja/Show', ['pekerja' => $pekerja->load(['profil', 'riwayatTarif', 'upahHarian' => fn ($q) => $q->latest('tanggal')->limit(50), 'penugasans']), 'upahPanen' => $upahPanen]);
    }

    public function update(Request $request, Pekerja $pekerja): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'tarif_harian' => ['required', 'numeric', 'min:0'],
            'jenis_kelamin' => ['nullable', 'string', 'max:50'],
            'alasan' => ['nullable', 'string', 'max:5000'],
            'catatan' => ['nullable', 'string', 'max:5000'],
        ]);

        $this->saveWorkerData($pekerja, $data);

        return back()->with('success', 'Data pekerja berhasil diperbarui.');
    }

    public function updateTarif(Request $request, Pekerja $pekerja)
    {
        $data = $request->validate(['tarif_harian' => 'required|numeric|min:0', 'jenis_kelamin' => 'nullable|string', 'alasan' => 'nullable|string', 'catatan' => 'nullable|string']);
        $this->saveWorkerData($pekerja, $data);

        return back()->with('success', 'Tarif harian berhasil diperbarui.');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function saveWorkerData(Pekerja $pekerja, array $data): void
    {
        DB::transaction(function () use ($pekerja, $data): void {
            if (array_key_exists('nama', $data)) {
                $pekerja->update(['nama' => $data['nama']]);
            }

            $profil = ProfilPekerja::firstOrNew(['pekerja_id' => $pekerja->id]);
            $tarifLama = $profil->exists ? $profil->tarif_harian : null;

            $profil->fill([
                'jenis_kelamin' => $data['jenis_kelamin'] ?? null,
                'tarif_harian' => $data['tarif_harian'],
                'catatan' => $data['catatan'] ?? null,
            ])->save();

            if ((float) $tarifLama !== (float) $data['tarif_harian']) {
                RiwayatTarifPekerja::create([
                    'pekerja_id' => $pekerja->id,
                    'tarif_lama' => $tarifLama,
                    'tarif_baru' => $data['tarif_harian'],
                    'alasan' => $data['alasan'] ?? null,
                ]);
            }
        });
    }

    public function tarifMassal(Request $request)
    {
        $data = $request->validate(['pekerja_ids' => 'required|array|min:1', 'pekerja_ids.*' => 'integer', 'tarif_harian' => 'required|numeric|min:0', 'alasan' => 'nullable|string']);
        foreach ($data['pekerja_ids'] as $id) {
            $pekerja = Pekerja::find($id);
            if (! $pekerja) {
                continue;
            }
            $profil = ProfilPekerja::firstOrNew(['pekerja_id' => $id]);
            $lama = $profil->tarif_harian;
            $profil->tarif_harian = $data['tarif_harian'];
            $profil->save();
            if ((float) $lama !== (float) $data['tarif_harian']) {
                RiwayatTarifPekerja::create(['pekerja_id' => $id, 'tarif_lama' => $lama, 'tarif_baru' => $data['tarif_harian'], 'alasan' => $data['alasan'] ?? 'Pengaturan tarif massal']);
            }
        }

        return back()->with('success', 'Tarif pekerja terpilih berhasil diperbarui.');
    }
}
