<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class KategoriBiaya extends Model
{
    protected $table = 'workforce_kategori_biaya';

    protected $fillable = ['nama', 'deskripsi', 'status'];

    public function biayaOperasional(): HasMany
    {
        return $this->hasMany(BiayaOperasional::class, 'kategori_biaya_id');
    }
}
