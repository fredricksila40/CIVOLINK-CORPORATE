<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Database\Eloquent\Model;

/** Central product/platform record — the single source for every product mention. */
class Product extends Model
{
    use HasPublicationWorkflow;

    public const STAGES = [
        'operational' => 'Operational',
        'in_development' => 'In development',
        'planned' => 'Planned',
        'future_concept' => 'Future concept',
    ];

    protected $fillable = [
        'name',
        'slug',
        'anchor',
        'stage',
        'summary',
        'description',
        'availability',
        'detail',
        'show_in_footer',
        'status',
        'visibility',
        'internal_note',
        'sort',
        'created_by',
        'updated_by',
        'approved_at',
        'published_at',
    ];

    protected $casts = [
        'show_in_footer' => 'boolean',
        'detail' => 'array',
    ];

    public function stageLabel(): string
    {
        return self::STAGES[$this->stage] ?? ucfirst(str_replace('_', ' ', (string) $this->stage));
    }

    /** CSS class fragment for the stage badge. */
    public function stageBadgeClass(): string
    {
        return match ($this->stage) {
            'operational' => 'badge--live',
            'in_development' => 'badge--dev',
            'planned' => 'badge--planned',
            default => 'badge--future',
        };
    }
}
