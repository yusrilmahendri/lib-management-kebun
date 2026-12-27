<?php
namespace App\Services;
use App\Models\Pekerja;
use App\Models\UpahHarian;
use Illuminate\Support\Facades\DB;
class WageCalculationService
{
    public function ensureDailyWage(Pekerja $pekerja, string $tanggal, float $bobot = 1, ?string $kehadiran = null, ?float $tarifOverride = null, ?string $alasan = null): UpahHarian
    {
        return DB::transaction(function () use ($pekerja, $tanggal, $bobot, $kehadiran, $tarifOverride, $alasan) {
            $wage = UpahHarian::query()
                ->where('pekerja_id', $pekerja->id)
                ->whereDate('tanggal', $tanggal)
                ->lockForUpdate()
                ->first();
            if ($wage) return $wage;

            $tarif = $tarifOverride;
            if ($tarif === null) {
                $tarif = (float) ($pekerja->profil?->tarif_harian ?? 0);
            }
            $attendance = $kehadiran ?? ($bobot == 0.5 ? 'setengah' : 'penuh');
            return UpahHarian::create([
                'pekerja_id' => $pekerja->id,
                'nama_pekerja_snapshot' => $pekerja->nama,
                'tanggal' => $tanggal,
                'tarif_harian' => $tarif,
                'bobot_kehadiran' => $bobot,
                'kehadiran' => $attendance,
                'total_upah' => round($tarif * $bobot, 2),
                'alasan_penyesuaian' => $alasan,
                'status_pembayaran' => 'belum_dibayar',
                'jumlah_dibayar' => 0,
            ]);
        });
    }
    public function adjustBeforePayment(int $wageId, float $tarif, float $bobot, string $alasan): UpahHarian
    {
        return DB::transaction(function () use ($wageId, $tarif, $bobot, $alasan) {
            $wage = UpahHarian::query()->lockForUpdate()->findOrFail($wageId);
            if ($wage->status_pembayaran !== 'belum_dibayar') {
                throw new \RuntimeException('Upah yang sudah dibayar tidak boleh diubah tanpa koreksi.');
            }
            $wage->tarif_harian = $tarif;
            $wage->bobot_kehadiran = $bobot;
            $wage->total_upah = round($tarif * $bobot, 2);
            $wage->kehadiran = $bobot === 0.5 ? 'setengah' : ($bobot === 0 ? 'tidak_hadir' : 'penuh');
            $wage->alasan_penyesuaian = $alasan;
            $wage->save();
            return $wage;
        });
    }
}
