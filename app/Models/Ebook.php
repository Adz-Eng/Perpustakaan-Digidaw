<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ebook extends Model
{
    use SoftDeletes;

    protected $table = 'ebooks';

    protected $fillable = ['buku_id', 'file_path', 'format_file', 'ukuran'];

    protected $casts = ['ukuran' => 'float'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'buku_id')->withTrashed();
    }
}