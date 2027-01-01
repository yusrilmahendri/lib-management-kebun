<?php

namespace App\Services;

use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\ReferensiBlokKebun;
use Illuminate\Support\Facades\DB;

class PekerjaanService
{
    public function __construct(
        private WageCalculationService $wages,
        private OperationalCostService $operationalCosts,
    ) {}

    public function create(array $data): Pekerjaan
    {
        return DB::transaction(function () use ($data) {
            $job = Pekerjaan::create([
                'jenis_pekerjaan_id' => $data['jenis_pekerjaan_id'],
                'tanggal' => $data['tanggal'],
                'deskripsi' => $data['deskripsi'] ?? null,
                'catatan' => $data['catatan'] ?? null,
                'status' => $data['status'] ?? 'direncanakan',
            ]);
            foreach ($data['blok_ids'] ?? [] as $blokId) {
                $job->bloks()->create([
                    'blok_kebun_id' => $blokId,
                    'nama_blok_snapshot' => ReferensiBlokKebun::find($blokId)?->nama,
                    'target' => $data['target_'.$blokId] ?? null,
                    'realisasi' => $data['realisasi_'.$blokId] ?? null,
                    'satuan' => $data['satuan'] ?? null,
                    'waktu_kerja_jam' => $data['waktu_'.$blokId] ?? null,
                ]);
            }
            foreach ($data['pekerja_ids'] ?? [] as $workerId) {
                $worker = Pekerja::query()->findOrFail($workerId);
                $assignment = $job->penugasans()->create([
                    'pekerja_id' => $worker->id,
                    'nama_pekerja_snapshot' => $worker->nama,
                    'jam_kerja' => $data['jam_'.$workerId] ?? null,
                ]);
                $assignedBlokIds = $data['blok_pekerja_'.$workerId] ?? $data['blok_ids'] ?? [];
                foreach ($assignedBlokIds as $jobBlockId) {
                    $block = $job->bloks()->where('blok_kebun_id', $jobBlockId)->first();
                    if ($block) {
                        $assignment->blokAssignments()->attach($block->id);
                    }
                }
                $bobot = (float) ($data['kehadiran_'.$workerId] ?? 1);
                $tarifOverride = array_key_exists('tarif_'.$workerId, $data) ? (float) $data['tarif_'.$workerId] : null;
                $this->wages->ensureDailyWage(
                    $worker,
                    $data['tanggal'],
                    $bobot,
                    $bobot == 0.5 ? 'setengah' : ($bobot == 0 ? 'tidak_hadir' : 'penuh'),
                    $tarifOverride,
                    $data['alasan_'.$workerId] ?? null
                );
            }
            $this->operationalCosts->createMany($data['biaya_operasional'] ?? [], $job);

            return $job->load(['jenisPekerjaan', 'bloks.blok', 'penugasans.pekerja']);
        });
    }
}
