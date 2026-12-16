<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ebook extends Model
{
    use SoftDeletes;

    /** Batas ukuran file yang boleh diunggah (MB). Di atas ini wajib memakai tautan. */
    public const BATAS_UPLOAD_MB = 10;

    protected $table = 'ebooks';

    protected $fillable = ['buku_id', 'sumber', 'file_path', 'link_url', 'format_file', 'ukuran'];

    protected $casts = ['ukuran' => 'float'];

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class, 'buku_id')->withTrashed();
    }

    public function isLink(): bool
    {
        return $this->sumber === 'link';
    }
}