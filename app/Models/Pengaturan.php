<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Pengaturan extends Model
{
    protected $table = 'pengaturans';

    protected $fillable = ['kunci', 'nilai'];

    private const CACHE_KEY = 'pengaturan.perpustakaan';

    /** Kunci yang boleh diatur beserta tipenya. */
    public const TIPE = [
        'lama_pinjam_hari'          => 'int',
        'maks_lama_pinjam'          => 'int',
        'denda_per_hari'            => 'int',
        'denda_rusak'               => 'int',
        'denda_hilang'              => 'int',
        'denda_hilang_pakai_harga'  => 'bool',
        'blokir_jika_ada_denda'     => 'bool',
        'blokir_jika_ada_terlambat' => 'bool',
    ];

    /** Semua nilai tersimpan, sudah dikonversi ke tipe aslinya. */
    public static function semua(): array
    {
        $mentah = Cache::rememberForever(self::CACHE_KEY, fn () => static::pluck('nilai', 'kunci')->all());

        $hasil = [];
        foreach ($mentah as $kunci => $nilai) {
            if (! isset(self::TIPE[$kunci]) || $nilai === null) {
                continue;
            }
            $hasil[$kunci] = self::TIPE[$kunci] === 'bool' ? (bool) (int) $nilai : (int) $nilai;
        }

        return $hasil;
    }

    public static function simpan(array $data): void
    {
        foreach ($data as $kunci => $nilai) {
            if (! isset(self::TIPE[$kunci])) {
                continue;
            }

            static::updateOrCreate(['kunci' => $kunci], ['nilai' => (string) (int) $nilai]);
        }

        Cache::forget(self::CACHE_KEY);
    }

    /** Hapus semua pengaturan sehingga kembali ke nilai bawaan config/.env. */
    public static function reset(): void
    {
        static::query()->delete();
        Cache::forget(self::CACHE_KEY);
    }
}