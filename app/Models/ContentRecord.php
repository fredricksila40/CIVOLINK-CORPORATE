<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Database\Eloquent\Model;

/**
 * A single governed fact (key/value) with publication state and visibility.
 * One authoritative record per fact — reused everywhere it appears.
 */
class ContentRecord extends Model
{
    use HasPublicationWorkflow;

    protected $fillable = [
        'group',
        'key',
        'label',
        'value',
        'value_type',
        'status',
        'visibility',
        'internal_note',
        'sort',
        'created_by',
        'updated_by',
        'approved_at',
        'published_at',
    ];

    public function scopeGroup($query, string $group)
    {
        return $query->where('group', $group);
    }

    public function scopeForDisplay($query)
    {
        return $this->scopePublished($query)->orderBy('sort')->orderBy('id');
    }

    public function typeLabel(): string
    {
        return match ($this->value_type) {
            'textarea' => 'Long text',
            'email' => 'Email',
            'url' => 'URL',
            'phone' => 'Phone',
            'boolean' => 'Yes / no',
            'json' => 'Structured data',
            default => 'Short text',
        };
    }
}
