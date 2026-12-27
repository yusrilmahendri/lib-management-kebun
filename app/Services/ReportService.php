<?php
namespace App\Services;
use App\Models\Pekerjaan;
use App\Models\UpahHarian;
use Illuminate\Database\Eloquent\Collection;
class ReportService
{
    public function pekerjaan(?string $start, ?string $end): Collection
    {
        $q = Pekerjaan::query()->with(['jenisPekerjaan','bloks.blok','penugasans.pekerja']);
        if ($start) $q->whereDate('tanggal','>=',$start);
        if ($end) $q->whereDate('tanggal','<=',$end);
        return $q->latest('tanggal')->get();
    }
    public function upah(?string $start, ?string $end): Collection
    {
        $q = UpahHarian::query()->with('pekerja');
        if ($start) $q->whereDate('tanggal','>=',$start);
        if ($end) $q->whereDate('tanggal','<=',$end);
        return $q->latest('tanggal')->get();
    }
}
