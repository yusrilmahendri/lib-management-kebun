<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PekerjaanBlok extends Model
{
    protected $table = 'workforce_pekerjaan_blok';
    protected $fillable = ['pekerjaan_id','blok_kebun_id','nama_blok_snapshot','target','realisasi','satuan','waktu_kerja_jam'];
    public function blok() { return $this->belongsTo(ReferensiBlokKebun::class, 'blok_kebun_id'); }
    public function pekerjaan() { return $this->belongsTo(Pekerjaan::class); }
}
