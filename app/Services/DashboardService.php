<?php

namespace App\Services;

use App\Models\BiayaOperasional;
use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\PekerjaanBlok;
use App\Models\UpahHarian;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DashboardService
{
    public function __construct(private ReportService $reports) {}

    /**
     * @param  array<string, mixed>|string|null  $options
     * @return array<string, mixed>
     */
    public function __invoke(array|string|null $options = null): array
    {
        if (is_string($options) || $options === null) {
            $options = ['tanggal' => is_string($options) ? $options : null];
        }

        $today = ($options['tanggal'] ?? null) ?: now()->toDateString();
        $end = ($options['end'] ?? null) ?: $today;
        $start = ($options['start'] ?? null) ?: $end;
        $filters = [
            'jenis_id' => $options['jenis_id'] ?? null,
            'blok_id' => $options['blok_id'] ?? null,
            'pekerja_id' => $options['pekerja_id'] ?? null,
            'kategori_id' => $options['kategori_id'] ?? null,
        ];
        $hasAttributionFilter = filled($filters['jenis_id'])
            || filled($filters['blok_id'])
            || filled($filters['pekerja_id']);

        $wages = $this->wageQuery($start, $end, $filters);
        $jobs = $this->jobQuery($start, $end, $filters);
        $operationalCosts = $this->costQuery($start, $end, $filters);
        $unallocatedCosts = $this->unallocatedCostQuery($start, $end, $filters);
        $operationalTotal = (float) (clone $operationalCosts)->sum('jumlah');
        $unallocatedTotal = (float) (clone $unallocatedCosts)->sum('jumlah');
        $unallocatedPaid = (float) (clone $unallocatedCosts)
            ->where('status_pembayaran', 'sudah_dibayar')
            ->sum('jumlah');
        $wageTotal = (float) (clone $wages)->sum('total_upah');
        $wagePaid = $this->reports->totalPembayaranTercatatUntukUpah((clone $wages)->pluck('id')->all());
        $operationalPaid = (float) (clone $operationalCosts)
            ->where('status_pembayaran', 'sudah_dibayar')
            ->sum('jumlah');
        $categoryTotals = $this->categoryTotals($operationalCosts);
        $fuelTotal = (float) $categoryTotals
            ->filter(fn (float $amount, string $category): bool => Str::contains(
                Str::lower($category),
                ['bahan bakar', 'bensin', 'solar', 'bbm'],
            ))
            ->sum();
        $consumptionTotal = (float) $categoryTotals
            ->filter(fn (float $amount, string $category): bool => Str::contains(
                Str::lower($category),
                ['konsumsi', 'makanan', 'kue', 'air minum'],
            ))
            ->sum();
        $otherTotal = max(0, $operationalTotal - $fuelTotal - $consumptionTotal);

        $dailyWages = $this->dailyTotals(clone $wages, 'total_upah');
        $dailyCosts = $this->dailyTotals(clone $operationalCosts, 'jumlah');
        $dailyLabels = collect($dailyWages->keys())
            ->merge($dailyCosts->keys())
            ->unique()
            ->sort()
            ->values();
        $days = $dailyLabels->map(fn (string $date): string => Carbon::parse($date)->format('d M'));

        $periodLength = Carbon::parse($start)->diffInDays(Carbon::parse($end)) + 1;
        $previousEnd = Carbon::parse($start)->subDay()->toDateString();
        $previousStart = Carbon::parse($start)->subDays($periodLength)->toDateString();
        $previousWages = $this->wageQuery($previousStart, $previousEnd, $filters);
        $previousCosts = $this->costQuery($previousStart, $previousEnd, $filters);
        $currentCash = $wagePaid + $operationalPaid;

        $types = (clone $jobs)->with('jenisPekerjaan')->get()
            ->groupBy(fn (Pekerjaan $job): string => $job->jenisPekerjaan?->nama ?? 'Lainnya')
            ->map(fn ($group): int => $group->count());

        return [
            'pekerja_aktif' => Pekerja::query()->count(),
            'pekerja_bekerja_hari_ini' => (clone $wages)->where('kehadiran', 'penuh')->distinct('pekerja_id')->count('pekerja_id'),
            'pekerja_setengah_hari' => (clone $wages)->where('kehadiran', 'setengah')->distinct('pekerja_id')->count('pekerja_id'),
            'total_hok' => (float) (clone $wages)->sum('bobot_kehadiran'),
            'jumlah_kegiatan_hari_ini' => (clone $jobs)->count(),
            'pekerjaan_selesai' => (clone $jobs)->where('status', 'selesai')->count(),
            'jumlah_blok_dikerjakan' => PekerjaanBlok::query()
                ->whereHas('pekerjaan', fn (Builder $query) => $this->applyJobFilters($query, $start, $end, $filters))
                ->distinct('blok_kebun_id')
                ->count('blok_kebun_id'),
            'total_upah_harian' => $wageTotal,
            'total_upah_dibayar' => $wagePaid,
            'total_upah_belum_dibayar' => max(0, $wageTotal - $wagePaid),
            'total_biaya_operasional' => $operationalTotal,
            'total_biaya_operasional_belum_dialokasikan' => $unallocatedTotal,
            'total_biaya_operasional_belum_dibayar' => (float) (clone $operationalCosts)
                ->where('status_pembayaran', 'belum_dibayar')
                ->sum('jumlah'),
            'total_biaya_pekerjaan_kebun' => $wageTotal + $operationalTotal,
            'biaya_bahan_bakar' => $fuelTotal,
            'biaya_konsumsi' => $consumptionTotal,
            'biaya_lainnya' => $otherTotal,
            'total_pengeluaran_kas' => $currentCash,
            'pengeluaran_kas_belum_dialokasikan' => $hasAttributionFilter ? $unallocatedPaid : 0,
            'grafik_harian' => [
                'labels' => $days,
                'upah' => $dailyLabels->map(fn (string $date): float => (float) ($dailyWages[$date] ?? 0)),
                'operasional' => $dailyLabels->map(fn (string $date): float => (float) ($dailyCosts[$date] ?? 0)),
            ],
            'grafik_jenis' => [
                'labels' => $categoryTotals->keys()->values(),
                'values' => $categoryTotals->values(),
            ],
            'grafik_perbandingan' => [
                'labels' => ['Periode sebelumnya', 'Periode dipilih'],
                'upah' => [
                    (float) $previousWages->sum('total_upah'),
                    $wageTotal,
                ],
                'operasional' => [
                    (float) $previousCosts->sum('jumlah'),
                    $operationalTotal,
                ],
            ],
            'grafik_produktivitas' => ['labels' => [], 'values' => []],
            'biaya_operasional_terbaru' => (clone $operationalCosts)
                ->with('kategoriBiaya:id,nama')
                ->latest('tanggal')
                ->latest('id')
                ->limit(8)
                ->get(),
            'pekerjaan_terbaru' => (clone $jobs)->with(['jenisPekerjaan', 'bloks.blok'])
                ->latest('tanggal')->limit(8)->get(),
            'pekerjaan_belum_selesai' => (clone $jobs)->with('jenisPekerjaan')
                ->whereIn('status', ['direncanakan', 'sedang_dikerjakan', 'dilanjutkan'])
                ->latest('tanggal')->limit(8)->get(),
            'tanggal' => $today,
        ];
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<UpahHarian>
     */
    private function wageQuery(string $start, string $end, array $filters): Builder
    {
        $query = UpahHarian::query()
            ->whereNull('deleted_at')
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end);
        $hasJobFilter = filled($filters['jenis_id']) || filled($filters['blok_id']);

        if (filled($filters['pekerja_id']) && ! $hasJobFilter) {
            return $query->where('pekerja_id', $filters['pekerja_id']);
        }

        if ($hasJobFilter) {
            $assignedWorkers = DB::table('workforce_penugasan_pekerja as assignment')
                ->join('workforce_pekerjaan as job', 'job.id', '=', 'assignment.pekerjaan_id')
                ->whereNull('job.deleted_at')
                ->whereDate('job.tanggal', '>=', $start)
                ->whereDate('job.tanggal', '<=', $end)
                ->when($filters['jenis_id'], fn ($q, $type) => $q->where('job.jenis_pekerjaan_id', $type))
                ->when($filters['pekerja_id'], fn ($q, $worker) => $q->where('assignment.pekerja_id', $worker))
                ->when($filters['blok_id'], fn ($q, $block) => $q->whereExists(
                    fn ($subquery) => $subquery
                        ->selectRaw('1')
                        ->from('workforce_pekerjaan_blok as job_block')
                        ->whereColumn('job_block.pekerjaan_id', 'job.id')
                        ->where('job_block.blok_kebun_id', $block),
                ))
                ->select('assignment.pekerja_id')
                ->distinct();

            $query->whereIn('pekerja_id', $assignedWorkers);
        } elseif (filled($filters['pekerja_id'])) {
            $query->where('pekerja_id', $filters['pekerja_id']);
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Pekerjaan>
     */
    private function jobQuery(string $start, string $end, array $filters): Builder
    {
        return $this->applyJobFilters(
            Pekerjaan::query()->with('jenisPekerjaan'),
            $start,
            $end,
            $filters,
        );
    }

    /**
     * @param  Builder<Pekerjaan>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<Pekerjaan>
     */
    private function applyJobFilters(Builder $query, string $start, string $end, array $filters): Builder
    {
        return $query->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->when($filters['jenis_id'], fn ($jobs, $type) => $jobs->where('jenis_pekerjaan_id', $type))
            ->when($filters['blok_id'], fn ($jobs, $block) => $jobs->whereHas(
                'bloks',
                fn ($blocks) => $blocks->where('blok_kebun_id', $block),
            ))
            ->when($filters['pekerja_id'], fn ($jobs, $worker) => $jobs->whereHas(
                'penugasans',
                fn ($assignments) => $assignments->where('pekerja_id', $worker),
            ));
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BiayaOperasional>
     */
    private function costQuery(string $start, string $end, array $filters): Builder
    {
        $query = BiayaOperasional::query()
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->when($filters['kategori_id'], fn ($costs, $category) => $costs->where('kategori_biaya_id', $category));

        if (filled($filters['jenis_id']) || filled($filters['pekerja_id'])) {
            $query->whereHas('pekerjaans', function ($jobs) use ($start, $end, $filters): void {
                $jobs->whereDate('tanggal', '>=', $start)
                    ->whereDate('tanggal', '<=', $end)
                    ->when($filters['jenis_id'], fn ($q, $type) => $q->where('jenis_pekerjaan_id', $type))
                    ->when($filters['pekerja_id'], fn ($q, $worker) => $q->whereHas(
                        'penugasans',
                        fn ($assignments) => $assignments->where('pekerja_id', $worker),
                    ));
            });
        }

        if (filled($filters['blok_id'])) {
            $blockId = $filters['blok_id'];
            $query->where(function ($costs) use ($blockId, $start, $end): void {
                $costs->whereHas('bloks', fn ($blocks) => $blocks->whereKey($blockId))
                    ->orWhereHas('pekerjaans', function ($jobs) use ($blockId, $start, $end): void {
                        $jobs->whereDate('tanggal', '>=', $start)
                            ->whereDate('tanggal', '<=', $end)
                            ->whereHas('bloks', fn ($blocks) => $blocks->where('blok_kebun_id', $blockId));
                    });
            });
        }

        return $query;
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<BiayaOperasional>
     */
    private function unallocatedCostQuery(string $start, string $end, array $filters): Builder
    {
        return BiayaOperasional::query()
            ->whereDate('tanggal', '>=', $start)
            ->whereDate('tanggal', '<=', $end)
            ->when($filters['kategori_id'], fn ($costs, $category) => $costs->where('kategori_biaya_id', $category))
            ->whereDoesntHave('bloks')
            ->whereDoesntHave('pekerjaans');
    }

    /**
     * @param  Builder<BiayaOperasional>  $query
     * @return Collection<string, float>
     */
    private function categoryTotals(Builder $query): Collection
    {
        $query = clone $query;

        return $query->join(
            'workforce_kategori_biaya as category',
            'category.id',
            '=',
            'workforce_biaya_operasional.kategori_biaya_id',
        )
            ->selectRaw('category.nama as nama, SUM(workforce_biaya_operasional.jumlah) as total')
            ->groupBy('category.id', 'category.nama')
            ->get()
            ->mapWithKeys(fn ($row): array => [$row->nama => (float) $row->total]);
    }

    /**
     * @param  Builder<UpahHarian>|Builder<BiayaOperasional>  $query
     * @return Collection<string, float>
     */
    private function dailyTotals(Builder $query, string $amountColumn): Collection
    {
        return $query->selectRaw("tanggal, SUM({$amountColumn}) as total")
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->mapWithKeys(fn ($row): array => [(string) $row->tanggal => (float) $row->total]);
    }
}
