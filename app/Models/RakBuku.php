<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class RakBuku extends Model
{
    use SoftDeletes;

    protected $table = 'rak_bukus';

    protected $fillable = ['kode_rak', 'nama_rak', 'deskripsi_lokasi'];

    public function eksemplar(): HasMany
    {
        return $this->hasMany(EksemplarBuku::class, 'rak_id');
    }

    /** Inisial untuk kode rak: 3 karakter pertama nama (kata "Rak" di awal diabaikan). */
    public static function inisial(string $namaRak): string
    {
        $bersih = preg_replace('/^\s*rak\b/i', '', Str::ascii($namaRak));
        $inisial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $bersih), 0, 3));

        return str_pad($inisial, 3, 'X');
    }

    /**
     * Kode rak otomatis: RAK-{inisial nama}-{urutan}, misalnya RAK-FIK-001.
     * Urutan berlanjut per inisial, termasuk rak di Sampah karena kode tidak boleh kembar.
     */
    public static function buatKode(string $namaRak): string
    {
        $awalan = 'RAK-' . static::inisial($namaRak) . '-';

        $terakhir = static::withTrashed()
            ->where('kode_rak', 'like', $awalan . '%')
            ->pluck('kode_rak')
            ->map(fn ($kode) => (int) substr($kode, strlen($awalan)))
            ->max() ?? 0;

        return $awalan . str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Kode untuk nama tertentu. Jika rak sudah ada dan inisial namanya tidak berubah,
     * kode lama dipertahankan (kode itu masih sesuai dengan namanya).
     */
    public static function kodeUntuk(string $namaRak, ?self $rak = null): string
    {
        if ($rak && str_starts_with((string) $rak->kode_rak, 'RAK-' . static::inisial($namaRak) . '-')) {
            return $rak->kode_rak;
        }

        return static::buatKode($namaRak);
    }
}