<?php
namespace App\Services;
use App\Models\DetailPembayaranUpah;
use App\Models\PembayaranUpah;
use App\Models\UpahHarian;
use Illuminate\Support\Facades\DB;
class PembayaranUpahService
{
    public function pay(array $wageIds, string $tanggal, ?string $catatan = null): PembayaranUpah
    {
        return DB::transaction(function () use ($wageIds, $tanggal, $catatan) {
            $wages = UpahHarian::query()->whereIn('id', array_unique($wageIds))->lockForUpdate()->get();
            $total = 0;
            foreach ($wages as $wage) {
                if ($wage->status_pembayaran === 'sudah_dibayar') {
                    throw new \RuntimeException('Pembayaran ganda ditolak: upah sudah dibayar.');
                }
                $remaining = (float) $wage->total_upah - (float) $wage->jumlah_dibayar;
                $total += $remaining;
            }
            $payment = PembayaranUpah::create([
                'tanggal_pembayaran' => $tanggal,
                'metode' => 'cash',
                'total_nominal' => $total,
                'catatan' => $catatan,
                'nomor_rekap' => 'CASH-' . now()->format('Ymd-His') . '-' . random_int(100, 999),
            ]);
            foreach ($wages as $wage) {
                $remaining = (float) $wage->total_upah - (float) $wage->jumlah_dibayar;
                DetailPembayaranUpah::create([
                    'pembayaran_id' => $payment->id,
                    'upah_harian_id' => $wage->id,
                    'nominal' => $remaining,
                ]);
                $wage->jumlah_dibayar = (float) $wage->total_upah;
                $wage->status_pembayaran = 'sudah_dibayar';
                $wage->save();
            }
            return $payment;
        });
    }
}
