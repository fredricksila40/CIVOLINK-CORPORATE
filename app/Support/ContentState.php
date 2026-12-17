<?php

namespace App\Support;

/**
 * Central publication workflow vocabulary and transition rules.
 *
 * States: draft → review → approved → published (plus safe reversals).
 * Editors may move content between draft and review; administrators own
 * approval and publication. Internal-only content is governed separately
 * by the `visibility` field and never renders publicly regardless of state.
 */
final class ContentState
{
    public const DRAFT = 'draft';
    public const REVIEW = 'review';
    public const APPROVED = 'approved';
    public const PUBLISHED = 'published';

    public const VISIBILITY_PUBLIC = 'public';
    public const VISIBILITY_INTERNAL = 'internal';

    public const ALL = [self::DRAFT, self::REVIEW, self::APPROVED, self::PUBLISHED];
    public const VISIBILITIES = [self::VISIBILITY_PUBLIC, self::VISIBILITY_INTERNAL];

    /** @var array<string, string[]> allowed target states keyed by current state */
    public const TRANSITIONS = [
        self::DRAFT => [self::REVIEW],
        self::REVIEW => [self::APPROVED, self::DRAFT],
        self::APPROVED => [self::PUBLISHED, self::DRAFT],
        self::PUBLISHED => [self::APPROVED],
    ];

    /** Transitions that require the administrator role. */
    public const ADMIN_ONLY = [
        [self::REVIEW, self::APPROVED],
        [self::APPROVED, self::PUBLISHED],
        [self::PUBLISHED, self::APPROVED],
        [self::APPROVED, self::DRAFT],
    ];

    public static function label(string $state): string
    {
        return match ($state) {
            self::DRAFT => 'Draft',
            self::REVIEW => 'In review',
            self::APPROVED => 'Approved',
            self::PUBLISHED => 'Published',
            default => ucfirst($state),
        };
    }

    public static function isValid(string $state): bool
    {
        return in_array($state, self::ALL, true);
    }

    public static function canTransition(string $from, string $to, bool $isAdmin): bool
    {
        if (! self::isValid($from) || ! self::isValid($to) || $from === $to) {
            return false;
        }

        if (! in_array($to, self::TRANSITIONS[$from] ?? [], true)) {
            return false;
        }

        $adminOnly = in_array([$from, $to], self::ADMIN_ONLY, true);

        return $adminOnly ? $isAdmin : true;
    }

    /** @return string[] */
    public static function allowedTargets(string $from, bool $isAdmin): array
    {
        return array_values(array_filter(
            self::TRANSITIONS[$from] ?? [],
            static fn (string $to): bool => self::canTransition($from, $to, $isAdmin)
        ));
    }

    public static function isPublished(?string $status, ?string $visibility): bool
    {
        return $status === self::PUBLISHED && $visibility === self::VISIBILITY_PUBLIC;
    }
}
