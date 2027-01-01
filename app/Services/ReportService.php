<?php

namespace App\Services;

use App\Models\BiayaOperasional;
use App\Models\Pekerjaan;
use App\Models\UpahHarian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function pekerjaan(?string $start, ?string $end): EloquentCollection
    {
        $q = Pekerjaan::query()->with(['jenisPekerjaan', 'bloks.blok', 'penugasans.pekerja']);
        if ($start) {
            $q->whereDate('tanggal', '>=', $start);
        }
        if ($end) {
            $q->whereDate('tanggal', '<=', $end);
        }

        return $q->latest('tanggal')->get();
    }

    public function upah(?string $start, ?string $end): EloquentCollection
    {
        $q = UpahHarian::query()->with('pekerja')->whereNull('deleted_at');
        if ($start) {
            $q->whereDate('tanggal', '>=', $start);
        }
        if ($end) {
            $q->whereDate('tanggal', '<=', $end);
        }

        return $q->latest('tanggal')->get();
    }

    /**
     * @return array<string, mixed>
     */
    public function biayaOperasional(?string $start, ?string $end): array
    {
        $query = BiayaOperasional::query()->with([
            'kategoriBiaya',
            'bloks',
            'pekerjaans.jenisPekerjaan',
            'pekerjaans.bloks.blok',
        ]);
        if ($start) {
            $query->whereDate('tanggal', '>=', $start);
        }
        if ($end) {
            $query->whereDate('tanggal', '<=', $end);
        }

        $items = $query->orderByDesc('tanggal')->orderByDesc('id')->get();
        $daily = $items->groupBy(fn (BiayaOperasional $item): string => $item->tanggal->format('Y-m-d'))
            ->map(fn ($group, string $date): array => ['label' => $date, 'jumlah' => (float) $group->sum('jumlah')])
            ->values();
        $weekly = $items->groupBy(function (BiayaOperasional $item): string {
            return $item->tanggal->copy()->startOfWeek(Carbon::MONDAY)->format('Y-m-d');
        })->map(function ($group, string $weekStart): array {
            return [
                'label' => $weekStart,
                'akhir' => Carbon::parse($weekStart)->endOfWeek(Carbon::SUNDAY)->format('Y-m-d'),
                'jumlah' => (float) $group->sum('jumlah'),
            ];
        })->values();
        $monthly = $items->groupBy(fn (BiayaOperasional $item): string => $item->tanggal->format('Y-m'))
            ->map(fn ($group, string $month): array => ['label' => $month, 'jumlah' => (float) $group->sum('jumlah')])
            ->values();
        $byCategory = $items->groupBy(fn (BiayaOperasional $item): string => $item->kategoriBiaya?->nama ?? 'Kategori tidak tersedia')
            ->map(fn ($group, string $name): array => ['label' => $name, 'jumlah' => (float) $group->sum('jumlah')])
            ->values();
        $byBlock = [];
        $byJobType = [];

        foreach ($items as $item) {
            $blocks = $item->bloks->keyBy('id');
            foreach ($item->pekerjaans as $job) {
                foreach ($job->bloks as $jobBlock) {
                    $block = $jobBlock->blok;
                    $blocks->put($jobBlock->blok_kebun_id, $block ?? (object) [
                        'id' => $jobBlock->blok_kebun_id,
                        'nama' => $jobBlock->nama_blok_snapshot ?? 'Blok tidak tersedia',
                    ]);
                }
            }

            $blockLabel = $blocks->count() === 1
                ? (string) $blocks->first()->nama
                : ($blocks->isEmpty() ? 'Umum / belum dialokasikan' : 'Beberapa blok / belum dialokasikan');
            $this->addAmount($byBlock, $blockLabel, (float) $item->jumlah);

            $jobs = $item->pekerjaans->unique('id');
            $jobLabel = $jobs->count() === 1
                ? (string) ($jobs->first()->jenisPekerjaan?->nama ?? 'Jenis tidak tersedia')
                : ($jobs->isEmpty() ? 'Umum / belum dialokasikan' : 'Beberapa pekerjaan / belum dialokasikan');
            $this->addAmount($byJobType, $jobLabel, (float) $item->jumlah);
        }

        return [
            'items' => $items,
            'harian' => $daily,
            'mingguan' => $weekly,
            'bulanan' => $monthly,
            'kategori' => $byCategory,
            'blok' => collect($byBlock)->map(fn (float $amount, string $label): array => [
                'label' => $label,
                'jumlah' => $amount,
            ])->values(),
            'jenis_pekerjaan' => collect($byJobType)->map(fn (float $amount, string $label): array => [
                'label' => $label,
                'jumlah' => $amount,
            ])->values(),
            'total' => (float) $items->sum('jumlah'),
            'dibayar' => (float) $items->where('status_pembayaran', 'sudah_dibayar')->sum('jumlah'),
            'belum_dibayar' => (float) $items->where('status_pembayaran', 'belum_dibayar')->sum('jumlah'),
        ];
    }

    /**
     * @param  array<int, int>  $upahIds
     * @return Collection<int, object>
     */
    public function pembayaranTercatatUntukUpah(array $upahIds): Collection
    {
        if ($upahIds === []) {
            return collect();
        }

        return $this->pembayaranUpahQuery($upahIds)
            ->select([
                'detail.upah_harian_id',
                'detail.nominal',
                'payment.id as pembayaran_id',
                'payment.tanggal_pembayaran',
                'payment.nomor_rekap',
            ])
            ->orderBy('payment.tanggal_pembayaran')
            ->orderBy('payment.id')
            ->get();
    }

    /**
     * @param  array<int, int>  $upahIds
     */
    public function totalPembayaranTercatatUntukUpah(array $upahIds): float
    {
        if ($upahIds === []) {
            return 0.0;
        }

        return (float) $this->pembayaranUpahQuery($upahIds)->sum('detail.nominal');
    }

    /**
     * @return array<string, mixed>
     */
    public function rekapHarian(string $tanggal): array
    {
        $upah = $this->upah($tanggal, $tanggal);
        $jobs = Pekerjaan::query()
            ->with([
                'jenisPekerjaan:id,nama',
                'bloks.blok:id,nama',
                'penugasans.pekerja:id,nama',
                'penugasans.blokAssignments.blok:id,nama',
            ])
            ->whereDate('tanggal', $tanggal)
            ->orderBy('id')
            ->get();
        $biaya = $this->biayaOperasional($tanggal, $tanggal);
        $pembayaran = $this->pembayaranTercatatUntukUpah($upah->modelKeys());
        $pembayaranPerUpah = $pembayaran->groupBy('upah_harian_id');
        $pekerja = [];

        foreach ($upah as $dailyWage) {
            $pekerjaId = (int) $dailyWage->pekerja_id;
            $pekerja[$pekerjaId] = [
                'nama' => $dailyWage->nama_pekerja_snapshot
                    ?: ($dailyWage->pekerja?->nama ?? 'Pekerja tidak tersedia'),
                'jenis_pekerjaan' => [],
                'blok' => [],
                'kehadiran' => $dailyWage->kehadiran,
                'hok' => (float) $dailyWage->bobot_kehadiran,
                'tarif_harian' => (float) $dailyWage->tarif_harian,
                'total_upah' => (float) $dailyWage->total_upah,
                'status_pembayaran' => $dailyWage->status_pembayaran,
                'pembayaran' => $pembayaranPerUpah->get($dailyWage->id, collect())
                    ->map(static fn (object $payment): array => [
                        'tanggal' => Carbon::parse($payment->tanggal_pembayaran)->toDateString(),
                        'nomor_rekap' => $payment->nomor_rekap,
                        'nominal' => (float) $payment->nominal,
                    ])
                    ->all(),
            ];
        }

        $kegiatan = [];
        $blockIds = [];

        foreach ($jobs as $job) {
            $jenisPekerjaan = $job->jenisPekerjaan?->nama ?? 'Jenis pekerjaan tidak tersedia';

            foreach ($job->penugasans as $assignment) {
                $pekerjaId = (int) $assignment->pekerja_id;
                $pekerja[$pekerjaId] ??= [
                    'nama' => $assignment->nama_pekerja_snapshot
                        ?: ($assignment->pekerja?->nama ?? 'Pekerja tidak tersedia'),
                    'jenis_pekerjaan' => [],
                    'blok' => [],
                    'kehadiran' => null,
                    'hok' => 0.0,
                    'tarif_harian' => null,
                    'total_upah' => null,
                    'status_pembayaran' => null,
                    'pembayaran' => [],
                ];
                $pekerja[$pekerjaId]['jenis_pekerjaan'][$jenisPekerjaan] = $jenisPekerjaan;

                foreach ($assignment->blokAssignments as $assignedBlock) {
                    $blockName = $assignedBlock->nama_blok_snapshot
                        ?: ($assignedBlock->blok?->nama ?? 'Blok tidak tersedia');
                    $pekerja[$pekerjaId]['blok'][$assignedBlock->blok_kebun_id] = $blockName;
                }
            }

            if ($job->bloks->isEmpty()) {
                $kegiatan[] = [
                    'jenis_pekerjaan' => $jenisPekerjaan,
                    'blok' => 'Belum dialokasikan',
                    'pekerja' => $job->penugasans
                        ->map(static fn ($assignment): string => $assignment->nama_pekerja_snapshot
                            ?: ($assignment->pekerja?->nama ?? 'Pekerja tidak tersedia'))
                        ->unique()
                        ->join(', '),
                    'realisasi' => null,
                    'satuan' => null,
                    'status' => $job->status,
                ];

                continue;
            }

            foreach ($job->bloks as $jobBlock) {
                $blockIds[$jobBlock->blok_kebun_id] = true;
                $workerNames = $job->penugasans
                    ->filter(static fn ($assignment): bool => $assignment->blokAssignments
                        ->contains('id', $jobBlock->id))
                    ->map(static fn ($assignment): string => $assignment->nama_pekerja_snapshot
                        ?: ($assignment->pekerja?->nama ?? 'Pekerja tidak tersedia'))
                    ->unique()
                    ->values();

                $kegiatan[] = [
                    'jenis_pekerjaan' => $jenisPekerjaan,
                    'blok' => $jobBlock->nama_blok_snapshot ?: ($jobBlock->blok?->nama ?? 'Blok tidak tersedia'),
                    'pekerja' => $workerNames->join(', ') ?: 'Belum ada pekerja yang ditugaskan',
                    'realisasi' => $jobBlock->realisasi,
                    'satuan' => $jobBlock->satuan,
                    'status' => $job->status,
                ];
            }
        }

        $pekerja = collect($pekerja)
            ->map(static function (array $worker): array {
                $worker['jenis_pekerjaan'] = collect($worker['jenis_pekerjaan'])->values()->all();
                $worker['blok'] = collect($worker['blok'])->values()->all();

                return $worker;
            })
            ->sortBy('nama')
            ->values();
        $totalUpah = (float) $upah->sum('total_upah');
        $totalUpahDibayar = $this->totalPembayaranTercatatUntukUpah($upah->modelKeys());

        return [
            'tanggal' => $tanggal,
            'pekerja' => $pekerja,
            'kegiatan' => $kegiatan,
            'biaya' => $biaya['items'],
            'jumlah_pekerja' => $pekerja->count(),
            'jumlah_blok' => count($blockIds),
            'jumlah_kegiatan' => $jobs->count(),
            'total_hok' => (float) $upah->sum('bobot_kehadiran'),
            'ringkasan' => [
                'total_upah_harian' => $totalUpah,
                'total_biaya_operasional' => $biaya['total'],
                'total_biaya_kegiatan_kebun' => $totalUpah + $biaya['total'],
                'total_upah_dibayar' => $totalUpahDibayar,
                'total_upah_belum_dibayar' => max(0, $totalUpah - $totalUpahDibayar),
                'total_pengeluaran_kas' => $totalUpahDibayar + $biaya['dibayar'],
            ],
        ];
    }

    /**
     * @param  array<int, int>  $upahIds
     */
    private function pembayaranUpahQuery(array $upahIds): QueryBuilder
    {
        return DB::table('workforce_detail_pembayaran as detail')
            ->join('workforce_pembayaran as payment', 'payment.id', '=', 'detail.pembayaran_id')
            ->whereNull('payment.deleted_at')
            ->whereIn('detail.upah_harian_id', $upahIds);
    }

    /**
     * @param  array<string, float>  $buckets
     */
    private function addAmount(array &$buckets, string $label, float $amount): void
    {
        $buckets[$label] = ($buckets[$label] ?? 0) + $amount;
    }
}
