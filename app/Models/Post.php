<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Post extends Model
{
    protected $fillable = ['title', 'content', 'file_path', 'file_name'];

    /**
     * Lokasi file di server tidak perlu dikirim ke client.
     *
     * @var list<string>
     */
    protected $hidden = ['file_path'];

    /**
     * Atribut tambahan yang ikut dikirim di JSON.
     *
     * @var list<string>
     */
    protected $appends = ['file_url'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * URL untuk membuka file lampiran, null jika tidak ada file.
     * Contoh: http://192.168.1.15:8000/api/posts/1/file
     */
    protected function fileUrl(): Attribute
    {
        return Attribute::get(
            fn (): ?string => $this->file_path ? url("/api/posts/{$this->id}/file") : null
        );
    }
}
