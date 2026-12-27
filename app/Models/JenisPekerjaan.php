<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class JenisPekerjaan extends Model
{
    protected $table = 'workforce_jenis_pekerjaan';
    protected $fillable = ['nama','deskripsi','satuan','aktif'];
    protected $casts = ['aktif'=>'boolean'];
    public function pekerjaans() { return $this->hasMany(Pekerjaan::class); }
}
