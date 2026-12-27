<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DashboardService;
use App\Models\JenisPekerjaan;
use App\Models\ReferensiBlokKebun;
use App\Models\Pekerja;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function __invoke(Request $request, DashboardService $dashboard)
    {
        return Inertia::render('Dashboard/Index', [
            'dashboard' => $dashboard([
                'tanggal' => $request->string('tanggal')->toString() ?: null,
                'start' => $request->string('start')->toString() ?: null,
                'end' => $request->string('end')->toString() ?: null,
                'jenis_id' => $request->integer('jenis_id') ?: null,
                'blok_id' => $request->integer('blok_id') ?: null,
                'pekerja_id' => $request->integer('pekerja_id') ?: null,
            ]),
            'filters' => [
                'jenis' => JenisPekerjaan::where('aktif', true)->orderBy('nama')->get(),
                'blok' => ReferensiBlokKebun::orderBy('nama')->get(),
                'pekerja' => Pekerja::orderBy('nama')->get(),
                'values' => $request->only(['tanggal','start','end','jenis_id','blok_id','pekerja_id']),
            ],
        ]);
    }
}
