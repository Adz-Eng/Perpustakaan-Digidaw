<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Denda extends Model
{
    use SoftDeletes;

    protected $table = 'dendas';

    protected $fillable = [
        'detail_pengembalian_id', 'jenis_denda', 'jumlah_denda', 'jumlah_dibayar',
        'status_pembayaran', 'tanggal_bayar', 'keterangan',
    ];

    protected $casts = [
        'jumlah_denda'   => 'float',
        'jumlah_dibayar' => 'float',
        'tanggal_bayar'  => 'datetime',
    ];

    public function detailPengembalian(): BelongsTo
    {
        return $this->belongsTo(DetailPengembalian::class, 'detail_pengembalian_id')->withTrashed();
    }

    public function getSisaAttribute(): float
    {
        return max(0, $this->jumlah_denda - $this->jumlah_dibayar);
    }
}