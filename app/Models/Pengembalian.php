<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengembalian extends Model
{
    use SoftDeletes;

    protected $table = 'pengembalians';

    protected $fillable = ['kode_pengembalian', 'petugas_id', 'peminjaman_id', 'waktu_pengembalian'];

    public function peminjaman(): BelongsTo
    {
        return $this->belongsTo(Peminjaman::class, 'peminjaman_id')->withTrashed();
    }

    public function petugas(): BelongsTo
    {
        return $this->belongsTo(User::class, 'petugas_id')->withTrashed();
    }

    public function details(): HasMany
    {
        return $this->hasMany(DetailPengembalian::class, 'pengembalian_id');
    }
}