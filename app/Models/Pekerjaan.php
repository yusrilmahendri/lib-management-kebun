<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pekerjaan extends Model
{
    use SoftDeletes;

    protected $table = 'workforce_pekerjaan';

    protected $fillable = ['jenis_pekerjaan_id', 'tanggal', 'deskripsi', 'catatan', 'status', 'foto'];

    protected $casts = ['tanggal' => 'date'];

    public function jenisPekerjaan()
    {
        return $this->belongsTo(JenisPekerjaan::class);
    }

    public function bloks()
    {
        return $this->hasMany(PekerjaanBlok::class);
    }

    public function penugasans()
    {
        return $this->hasMany(PenugasanPekerja::class);
    }

    public function biayaOperasional(): BelongsToMany
    {
        return $this->belongsToMany(
            BiayaOperasional::class,
            'workforce_biaya_operasional_pekerjaan',
            'pekerjaan_id',
            'biaya_operasional_id',
        )->withTimestamps();
    }
}
