<?php

namespace App\Support;

use App\Models\ContentRevision;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

/** Writes immutable change-history entries for governed content. */
class RevisionRecorder
{
    public static function record(Model $subject, string $action, string $summary, ?array $snapshot = null, ?User $user = null): ContentRevision
    {
        return ContentRevision::create([
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'user_id' => $user?->id,
            'action' => $action,
            'summary' => $summary,
            'snapshot' => $snapshot,
            'created_at' => now(),
        ]);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, ContentRevision> */
    public static function for(Model $subject, int $limit = 25)
    {
        return ContentRevision::query()
            ->where('subject_type', $subject->getMorphClass())
            ->where('subject_id', $subject->getKey())
            ->with('user')
            ->latest('created_at')
            ->latest('id')
            ->limit($limit)
            ->get();
    }
}
