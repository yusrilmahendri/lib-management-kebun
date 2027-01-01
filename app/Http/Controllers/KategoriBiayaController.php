<?php

namespace App\Http\Controllers;

use App\Models\KategoriBiaya;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KategoriBiayaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('BiayaOperasional/Categories', [
            'categories' => KategoriBiaya::query()
                ->withCount('biayaOperasional')
                ->orderBy('nama')
                ->paginate(30),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255', 'unique:workforce_kategori_biaya,nama'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);

        $category = KategoriBiaya::create([...$data, 'status' => 'aktif']);
        $this->recordActivity('kategori_ditambahkan', $category, ['sesudah' => $category->only(['nama', 'deskripsi', 'status'])]);

        return back()->with('success', 'Kategori biaya berhasil ditambahkan.');
    }

    public function update(Request $request, KategoriBiaya $kategoriBiaya): RedirectResponse
    {
        $data = $request->validate([
            'nama' => [
                'required',
                'string',
                'max:255',
                Rule::unique('workforce_kategori_biaya', 'nama')->ignore($kategoriBiaya->id),
            ],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
        ]);

        $before = $kategoriBiaya->only(['nama', 'deskripsi', 'status']);
        $kategoriBiaya->update($data);
        $this->recordActivity('kategori_diperbarui', $kategoriBiaya, [
            'sebelum' => $before,
            'sesudah' => $kategoriBiaya->only(['nama', 'deskripsi', 'status']),
        ]);

        return back()->with('success', 'Kategori biaya berhasil diperbarui.');
    }

    public function destroy(KategoriBiaya $kategoriBiaya): RedirectResponse
    {
        $before = $kategoriBiaya->only(['nama', 'deskripsi', 'status']);
        $kategoriBiaya->update(['status' => 'nonaktif']);
        $this->recordActivity('kategori_dinonaktifkan', $kategoriBiaya, ['sebelum' => $before]);

        return back()->with('success', 'Kategori biaya dinonaktifkan; riwayat transaksi tetap terjaga.');
    }

    public function activate(KategoriBiaya $kategoriBiaya): RedirectResponse
    {
        $before = $kategoriBiaya->only(['nama', 'deskripsi', 'status']);
        $kategoriBiaya->update(['status' => 'aktif']);
        $this->recordActivity('kategori_diaktifkan', $kategoriBiaya, [
            'sebelum' => $before,
            'sesudah' => $kategoriBiaya->only(['nama', 'deskripsi', 'status']),
        ]);

        return back()->with('success', 'Kategori biaya berhasil diaktifkan.');
    }

    /**
     * @param  array<string, mixed>  $detail
     */
    private function recordActivity(string $action, KategoriBiaya $category, array $detail): void
    {
        DB::table('workforce_activity_logs')->insert([
            'aksi' => $action,
            'entitas' => 'kategori_biaya',
            'entitas_id' => $category->id,
            'detail' => json_encode($detail, JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
