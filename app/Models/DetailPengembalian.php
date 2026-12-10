<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class DetailPengembalian extends Model
{
    use SoftDeletes;

    public const STATUS = ['Dikembalikan Bagus', 'Dikembalikan Rusak', 'Dinyatakan Hilang'];

    protected $table = 'detail_pengembalians';

    protected $fillable = ['pengembalian_id', 'detail_peminjaman_id', 'status_penyelesaian', 'catatan_kondisi'];

    public function pengembalian(): BelongsTo
    {
        return $this->belongsTo(Pengembalian::class, 'pengembalian_id');
    }

    public function detailPeminjaman(): BelongsTo
    {
        return $this->belongsTo(DetailPeminjaman::class, 'detail_peminjaman_id')->withTrashed();
    }

    public function dendas(): HasMany
    {
        return $this->hasMany(Denda::class, 'detail_pengembalian_id');
    }
}