<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RiwayatTarifPekerja extends Model
{
    protected $table = 'workforce_riwayat_tarif';
    protected $fillable = ['pekerja_id','tarif_lama','tarif_baru','alasan'];
}
