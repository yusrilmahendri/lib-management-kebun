<?php

namespace App\Services;

use App\Models\BiayaOperasional;
use App\Models\Pekerjaan;
use App\Models\UpahHarian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class ReportService
{
    public function pekerjaan(?string $start, ?string $end): Collection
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

    public function upah(?string $start, ?string $end): Collection
    {
        $q = UpahHarian::query()->with('pekerja');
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
     * @param  array<string, float>  $buckets
     */
    private function addAmount(array &$buckets, string $label, float $amount): void
    {
        $buckets[$label] = ($buckets[$label] ?? 0) + $amount;
    }
}
