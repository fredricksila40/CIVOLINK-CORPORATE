<?php

namespace App\Models;

use App\Models\Concerns\HasPublicationWorkflow;
use Illuminate\Database\Eloquent\Model;

/** Planned or operational destination domain — single authoritative list. */
class Domain extends Model
{
    use HasPublicationWorkflow;

    public const STATES = [
        'operational' => 'Operational',
        'planned' => 'Planned',
        'future' => 'Future',
        'future_concept' => 'Future concept',
    ];

    protected $fillable = [
        'domain',
        'label',
        'state',
        'status',
        'visibility',
        'internal_note',
        'sort',
        'created_by',
        'updated_by',
        'approved_at',
        'published_at',
    ];

    /** Display label used in public listings (footer uses "live" for operational). */
    public function stateLabel(): string
    {
        return match ($this->state) {
            'operational' => 'live',
            'future_concept' => 'future concept',
            default => (string) $this->state,
        };
    }
}
