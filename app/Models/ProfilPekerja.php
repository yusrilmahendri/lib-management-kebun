<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProfilPekerja extends Model
{
    protected $table = 'workforce_profil_pekerja';
    protected $fillable = ['pekerja_id','jenis_kelamin','tarif_harian','catatan'];
    protected $casts = ['tarif_harian'=>'decimal:2'];
}
