<?php

namespace App\Models\Concerns;

use App\Support\ContentState;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Models\User;

/**
 * Shared publication workflow for every governed content model.
 *
 * Provides status/visibility casts, audit-actor relations, published
 * scoping and role-aware transition helpers used by both the admin UI
 * and the public ContentResolver.
 */
trait HasPublicationWorkflow
{
    public function initializeHasPublicationWorkflow(): void
    {
        $this->mergeCasts([
            'status' => 'string',
            'visibility' => 'string',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ]);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', ContentState::PUBLISHED)
            ->where('visibility', ContentState::VISIBILITY_PUBLIC);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $this->scopePublished($query);
    }

    public function isPubliclyVisible(): bool
    {
        return ContentState::isPublished($this->status, $this->visibility);
    }

    /** @return string[] states this record may move to for the given role */
    public function allowedTransitionsFor(?User $user): array
    {
        $isAdmin = $user !== null && $user->isAdmin();

        return ContentState::allowedTargets((string) $this->status, $isAdmin);
    }

    public function canTransitionTo(?User $user, string $to): bool
    {
        return ContentState::canTransition((string) $this->status, $to, $user !== null && $user->isAdmin());
    }

    /** Apply a status transition, maintaining approval/publication timestamps. */
    public function transitionTo(string $to, ?User $user): bool
    {
        if (! $this->canTransitionTo($user, $to)) {
            return false;
        }

        $from = (string) $this->status;
        $this->status = $to;

        if ($to === ContentState::APPROVED) {
            $this->approved_at = now();
        }
        if ($to === ContentState::PUBLISHED) {
            $this->published_at = now();
            if ($this->approved_at === null) {
                $this->approved_at = now();
            }
        }

        return true;
    }
}
