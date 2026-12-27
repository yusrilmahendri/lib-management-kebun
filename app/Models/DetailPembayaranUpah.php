<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class DetailPembayaranUpah extends Model
{
    protected $table = 'workforce_detail_pembayaran';
    protected $fillable = ['pembayaran_id','upah_harian_id','nominal'];
    public function upah() { return $this->belongsTo(UpahHarian::class, 'upah_harian_id'); }
}
