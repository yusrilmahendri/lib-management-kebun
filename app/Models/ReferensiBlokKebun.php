<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ReferensiBlokKebun extends Model
{
    protected $table = 'blok_kebun';
    protected $fillable = ['nama','lokasi'];
}
