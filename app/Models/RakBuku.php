<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class RakBuku extends Model
{
    use SoftDeletes;

    protected $table = 'rak_bukus';

    protected $fillable = ['kode_rak', 'nama_rak', 'deskripsi_lokasi'];

    public function eksemplar(): HasMany
    {
        return $this->hasMany(EksemplarBuku::class, 'rak_id');
    }
}