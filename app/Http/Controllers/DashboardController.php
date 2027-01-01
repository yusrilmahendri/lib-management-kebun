<?php

namespace App\Http\Controllers;

use App\Models\JenisPekerjaan;
use App\Models\KategoriBiaya;
use App\Models\Pekerja;
use App\Models\ReferensiBlokKebun;
use App\Services\DashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard): Response
    {
        $filters = Validator::make($request->all(), [
            'tanggal' => ['nullable', 'date'],
            'start' => ['nullable', 'date'],
            'end' => ['nullable', 'date', 'after_or_equal:start'],
            'jenis_id' => ['nullable', 'integer', 'exists:workforce_jenis_pekerjaan,id'],
            'blok_id' => ['nullable', 'integer', 'exists:blok_kebun,id'],
            'pekerja_id' => ['nullable', 'integer', 'exists:pekerja,id'],
            'kategori_id' => ['nullable', 'integer', 'exists:workforce_kategori_biaya,id'],
        ])->validate();

        return Inertia::render('Dashboard/Index', [
            'dashboard' => $dashboard([
                'tanggal' => $filters['tanggal'] ?? null,
                'start' => $filters['start'] ?? null,
                'end' => $filters['end'] ?? null,
                'jenis_id' => $filters['jenis_id'] ?? null,
                'blok_id' => $filters['blok_id'] ?? null,
                'pekerja_id' => $filters['pekerja_id'] ?? null,
                'kategori_id' => $filters['kategori_id'] ?? null,
            ]),
            'filters' => [
                'jenis' => JenisPekerjaan::where('aktif', true)->orderBy('nama')->get(),
                'blok' => ReferensiBlokKebun::orderBy('nama')->get(),
                'pekerja' => Pekerja::orderBy('nama')->get(),
                'kategori' => KategoriBiaya::orderBy('nama')->get(['id', 'nama', 'status']),
                'values' => $filters,
            ],
        ]);
    }
}
