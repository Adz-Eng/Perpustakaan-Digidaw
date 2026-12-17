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

    /**
     * Kode rak otomatis: RAK-{inisial nama}-{urutan}, misalnya RAK-FIK-001.
     * Inisial = 3 karakter pertama nama rak (kata "Rak" di awal diabaikan).
     * Urutan berlanjut per inisial, termasuk rak yang sudah dihapus karena kode tidak boleh kembar.
     */
    public static function buatKode(string $namaRak): string
    {
        $bersih = preg_replace('/^\s*rak\b/i', '', Str::ascii($namaRak));
        $inisial = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $bersih), 0, 3));
        $inisial = str_pad($inisial, 3, 'X');

        $awalan = 'RAK-' . $inisial . '-';

        $terakhir = static::withTrashed()
            ->where('kode_rak', 'like', $awalan . '%')
            ->pluck('kode_rak')
            ->map(fn ($kode) => (int) substr($kode, strlen($awalan)))
            ->max() ?? 0;

        return $awalan . str_pad((string) ($terakhir + 1), 3, '0', STR_PAD_LEFT);
    }
}