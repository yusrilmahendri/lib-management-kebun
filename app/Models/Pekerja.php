<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pekerja extends Model
{
    protected $table = 'pekerja';
    protected $fillable = ['nama'];
    public function profil() { return $this->hasOne(ProfilPekerja::class, 'pekerja_id'); }
    public function riwayatTarif() { return $this->hasMany(RiwayatTarifPekerja::class, 'pekerja_id'); }
    public function upahHarian() { return $this->hasMany(UpahHarian::class, 'pekerja_id'); }
    public function penugasans() { return $this->hasMany(PenugasanPekerja::class, 'pekerja_id'); }
}
