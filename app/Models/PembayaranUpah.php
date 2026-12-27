<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PembayaranUpah extends Model
{
    protected $table = 'workforce_pembayaran';
    protected $fillable = ['tanggal_pembayaran','metode','total_nominal','catatan','nomor_rekap'];
    protected $casts = ['tanggal_pembayaran'=>'date','total_nominal'=>'decimal:2'];
    public function details() { return $this->hasMany(DetailPembayaranUpah::class, 'pembayaran_id'); }
}
