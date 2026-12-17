<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A public page: canonical path, navigation and SEO metadata. */
class Page extends Model
{
    use HasPublicationWorkflow;

    protected $fillable = [
        'slug',
        'name',
        'path',
        'nav_label',
        'nav_sort',
        'meta_title',
        'meta_description',
        'status',
        'visibility',
        'internal_note',
        'created_by',
        'updated_by',
        'approved_at',
        'published_at',
    ];

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class)->orderBy('sort_order')->orderBy('id');
    }

    public function scopeInNavigation($query)
    {
        return $this->scopePublished($query)
            ->whereNotNull('nav_label')
            ->orderBy('nav_sort')
            ->orderBy('id');
    }
}
