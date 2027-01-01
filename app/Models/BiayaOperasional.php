<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BiayaOperasional extends Model
{
    use SoftDeletes;

    protected $table = 'workforce_biaya_operasional';

    protected $fillable = [
        'kategori_biaya_id',
        'tanggal',
        'nama',
        'kuantitas',
        'satuan',
        'harga_satuan',
        'jumlah',
        'metode_pembayaran',
        'status_pembayaran',
        'bukti_pembayaran',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'kuantitas' => 'decimal:3',
            'harga_satuan' => 'decimal:2',
            'jumlah' => 'decimal:2',
        ];
    }

    public function kategoriBiaya(): BelongsTo
    {
        return $this->belongsTo(KategoriBiaya::class, 'kategori_biaya_id');
    }

    public function bloks(): BelongsToMany
    {
        return $this->belongsToMany(
            ReferensiBlokKebun::class,
            'workforce_biaya_operasional_blok',
            'biaya_operasional_id',
            'blok_kebun_id',
        )->withTimestamps();
    }

    public function pekerjaans(): BelongsToMany
    {
        return $this->belongsToMany(
            Pekerjaan::class,
            'workforce_biaya_operasional_pekerjaan',
            'biaya_operasional_id',
            'pekerjaan_id',
        )->withTimestamps();
    }
}
