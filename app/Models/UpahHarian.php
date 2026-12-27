<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UpahHarian extends Model
{
    protected $table = 'workforce_upah_harian';
    protected $fillable = ['pekerja_id','nama_pekerja_snapshot','tanggal','tarif_harian','bobot_kehadiran','total_upah','kehadiran','alasan_penyesuaian','status_pembayaran','jumlah_dibayar'];
    protected $casts = ['tanggal'=>'date','tarif_harian'=>'decimal:2','bobot_kehadiran'=>'decimal:2','total_upah'=>'decimal:2','jumlah_dibayar'=>'decimal:2'];
    public function pekerja() { return $this->belongsTo(Pekerja::class); }
    public function details() { return $this->hasMany(DetailPembayaranUpah::class); }
}
