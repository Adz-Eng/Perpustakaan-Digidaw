<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    protected $fillable = ['nama_kategori'];

    public function books()
    {
        return $this->belongsToMany(Book::class, 'buku_kategoris', 'kategori_id', 'buku_id');
    }
}
