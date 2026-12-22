<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama_kategori'];

    public function books()
    {
        return $this->belongsToMany(Book::class, 'buku_kategoris', 'kategori_id', 'buku_id');
    }
}