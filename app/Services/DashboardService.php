<?php
namespace App\Services;
use App\Models\Pekerja;
use App\Models\Pekerjaan;
use App\Models\PekerjaanBlok;
use App\Models\UpahHarian;
use Illuminate\Support\Facades\DB;
class DashboardService
{
    public function __invoke(array|string|null $options = null): array
    {
        if (is_string($options) || $options === null) $options = ['tanggal' => is_string($options) ? $options : null];
        $today = $options['tanggal'] ?: now()->toDateString();
        $month = substr($today, 0, 7);
        $start = $options['start'] ?: $today;
        $end = $options['end'] ?: $today;
        $wagesToday = UpahHarian::query()->whereBetween('tanggal', [$start, $end]);
        if (!empty($options['pekerja_id'])) $wagesToday->where('pekerja_id', $options['pekerja_id']);
        $monthWages = UpahHarian::query()->where('tanggal','like',$month.'-%');
        $daily = $monthWages->get()->groupBy(fn($w) => $w->tanggal->format('Y-m-d'))->map(fn($g) => (float) $g->sum('total_upah'))->sortKeys();
        $jobs = Pekerjaan::query()->whereBetween('tanggal', [$start, $end]);
        if (!empty($options['jenis_id'])) $jobs->where('jenis_pekerjaan_id', $options['jenis_id']);
        if (!empty($options['blok_id'])) $jobs->whereHas('bloks', fn($q) => $q->where('blok_kebun_id', $options['blok_id']));
        if (!empty($options['pekerja_id'])) $jobs->whereHas('penugasans', fn($q) => $q->where('pekerja_id', $options['pekerja_id']));
        $jenis = (clone $jobs)->with('jenisPekerjaan')->get()->groupBy(fn($p) => $p->jenisPekerjaan->nama)->map(fn($g) => $g->count());
        return [
            'pekerja_aktif' => Pekerja::query()->count(),
            'pekerja_bekerja_hari_ini' => (clone $wagesToday)->where('kehadiran','penuh')->distinct('pekerja_id')->count('pekerja_id'),
            'pekerja_setengah_hari' => (clone $wagesToday)->where('kehadiran','setengah')->distinct('pekerja_id')->count('pekerja_id'),
            'total_hok' => (float) (clone $wagesToday)->sum('bobot_kehadiran'),
            'jumlah_kegiatan_hari_ini' => (clone $jobs)->count(),
            'pekerjaan_selesai' => (clone $jobs)->where('status','selesai')->count(),
            'jumlah_blok_dikerjakan' => PekerjaanBlok::whereHas('pekerjaan', fn($q) => $q->whereBetween('tanggal',[$start,$end]))->distinct('blok_kebun_id')->count('blok_kebun_id'),
            'total_upah_harian' => (float) $wagesToday->sum('total_upah'),
            'total_dibayar' => (float) $wagesToday->sum('jumlah_dibayar'),
            'total_belum_dibayar' => (float) $wagesToday->get()->sum(fn ($w) => (float)$w->total_upah - (float)$w->jumlah_dibayar),
            'biaya_bulan_ini' => (float) $monthWages->sum('total_upah'),
            'grafik_harian' => ['labels'=>$daily->keys()->values(),'values'=>$daily->values()],
            'grafik_jenis' => ['labels'=>$jenis->keys()->values(),'values'=>$jenis->values()],
            'grafik_produktivitas' => ['labels'=>[],'values'=>[]],
            'pekerjaan_terbaru' => (clone $jobs)->with(['jenisPekerjaan','bloks.blok'])->latest('tanggal')->limit(8)->get(),
            'pekerjaan_belum_selesai' => (clone $jobs)->with('jenisPekerjaan')->whereIn('status',['direncanakan','sedang_dikerjakan','dilanjutkan'])->latest('tanggal')->limit(8)->get(),
            'tanggal' => $today,
        ];
    }
}
