<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class EksemplarBuku extends Model
{
    use SoftDeletes;

    public const KONDISI = ['Bagus', 'Rusak', 'Hilang'];
    public const STATUS  = ['Tersedia', 'Dipinjam', 'Perawatan'];

    protected $table = 'eksemplar_bukus';

    protected $fillable = ['buku_id', 'rak_id', 'kode_barcode', 'kondisi_fisik', 'status'];

    public function buku(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'buku_id')->withTrashed();
    }

    public function rak(): BelongsTo
    {
        return $this->belongsTo(RakBuku::class, 'rak_id')->withTrashed();
    }

    /**
     * Hitung ulang stok sebuah buku dari data eksemplarnya.
     * total_stok     = semua eksemplar yang belum dihapus
     * stok_tersedia  = eksemplar berstatus Tersedia dan kondisi Bagus
     */
    public static function sinkronStok(int $bukuId): void
    {
        $total = static::where('buku_id', $bukuId)->count();

        $tersedia = static::where('buku_id', $bukuId)
            ->where('status', 'Tersedia')
            ->where('kondisi_fisik', 'Bagus')
            ->count();

        DB::table('books')->where('id', $bukuId)->update([
            'total_stok'    => $total,
            'stok_tersedia' => $tersedia,
            'updated_at'    => now(),
        ]);
    }
}