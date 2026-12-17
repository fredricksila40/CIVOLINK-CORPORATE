<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An ordered, typed content section belonging to a page. */
class Section extends Model
{
    use HasPublicationWorkflow;

    public const TYPES = [
        'hero' => 'Hero banner',
        'prose' => 'Text block',
        'cards' => 'Card grid',
        'list' => 'List',
        'notice' => 'Notice',
        'cta' => 'Call to action',
        'mission' => 'Mission / vision / values',
        'registration' => 'Registration particulars (from records)',
        'contact_channels' => 'Contact channels (from records)',
        'contact_form' => 'Contact form (inert)',
        'products' => 'Product listing (from products)',
        'domains' => 'Domain listing (from domains)',
    ];

    protected $fillable = [
        'page_id',
        'key',
        'type',
        'title',
        'body',
        'data',
        'status',
        'visibility',
        'sort_order',
        'internal_note',
        'created_by',
        'updated_by',
        'approved_at',
        'published_at',
    ];

    protected $casts = [
        'data' => 'array',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->type] ?? $this->type;
    }
}
