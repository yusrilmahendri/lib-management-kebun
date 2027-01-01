<?php

namespace App\Http\Controllers;

use App\Models\PekerjaanBlok;
use App\Models\ReferensiBlokKebun;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class BlokKebunController extends Controller
{
    public function index(Request $request)
    {
        $query = ReferensiBlokKebun::query();

        if ($request->filled('search')) {
            $query->where('nama', 'like', '%'.$request->search.'%');
        }

        return Inertia::render('Blok/Index', [
            'blok' => $query->orderBy('nama')->paginate(20)->withQueryString(),
        ]);
    }

    public function show(ReferensiBlokKebun $blok)
    {
        $history = PekerjaanBlok::with(['pekerjaan.jenisPekerjaan', 'pekerjaan.penugasans.pekerja'])
            ->where('blok_kebun_id', $blok->id)
            ->latest()
            ->limit(100)
            ->get();

        return Inertia::render('Blok/Show', [
            'blok' => $blok,
            'history' => $history,
        ]);
    }

    public function update(Request $request, ReferensiBlokKebun $blok): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:255'],
            'lokasi' => ['nullable', 'string', 'max:255'],
        ]);

        $blok->update($data);

        return back()->with('success', 'Data blok kebun berhasil diperbarui.');
    }
}
