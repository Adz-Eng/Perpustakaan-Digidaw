<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Author extends Model
{
    use SoftDeletes;

    protected $fillable = ['nama_penulis', 'biografi'];

    public function books(): BelongsToMany
    {
        return $this->belongsToMany(Book::class, 'buku_penulis', 'penulis_id', 'buku_id');
    }
}