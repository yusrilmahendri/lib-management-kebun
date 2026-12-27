<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PenugasanPekerja extends Model
{
    protected $table = 'workforce_penugasan_pekerja';
    protected $fillable = ['pekerjaan_id','pekerja_id','nama_pekerja_snapshot','jam_kerja'];
    public function pekerja() { return $this->belongsTo(Pekerja::class); }
    public function blokAssignments() { return $this->belongsToMany(PekerjaanBlok::class, 'workforce_penugasan_blok', 'penugasan_pekerja_id', 'pekerjaan_blok_id'); }
}
