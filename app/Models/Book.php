<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'judul',
        'penerbit_id',
        'tahun_terbit',
        'isbn',
        'jumlah_halaman',
        'jumlah_buku',
        'deskripsi',
    ];

    public function publisher()
    {
        return $this->belongsTo(Publisher::class, 'penerbit_id');
    }

    public function authors()
    {
        return $this->belongsToMany(Author::class, 'buku_penulis', 'buku_id', 'penulis_id');
    }

    public function categories()
    {
        return $this->belongsToMany(Category::class, 'buku_kategori', 'buku_id', 'kategori_id');
    }
}