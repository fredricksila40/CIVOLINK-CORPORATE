<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/** Registered image/brand asset with alt text and caption metadata. */
class Media extends Model
{
    protected $fillable = [
        'path',
        'original_name',
        'mime_type',
        'size',
        'alt',
        'caption',
        'is_upload',
        'uploaded_by',
    ];

    protected $casts = [
        'is_upload' => 'boolean',
    ];

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    /** True when the asset path is referenced by any governed content. */
    public function isUsed(): bool
    {
        $needle = '%'.$this->path.'%';

        if (ContentRecord::where('value', 'like', $needle)->exists()) {
            return true;
        }

        if (Section::where('body', 'like', $needle)->exists()) {
            return true;
        }

        if (Section::where('data', 'like', $needle)->exists()) {
            return true;
        }

        return Page::where('meta_title', 'like', $needle)->exists();
    }
}
