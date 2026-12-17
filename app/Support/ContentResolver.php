<?php

namespace App\Support;

use App\Models\ContentRecord;
use App\Models\Domain;
use App\Models\Page;
use App\Models\Product;
use App\Models\Section;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Request-scoped reader for governed public content.
 *
 * Public rendering only ever receives records that are BOTH published and
 * publicly visible — internal records and unapproved drafts never leak.
 * Editors may enable preview mode to read the latest state of public
 * records (still never internal ones) before publishing.
 */
class ContentResolver
{
    protected bool $preview = false;

    protected ?User $viewer = null;

    /** @var array<string, Collection<string, ContentRecord>> */
    protected array $recordCache = [];

    protected ?Collection $productsCache = null;

    protected ?Collection $domainsCache = null;

    protected ?Collection $navCache = null;

    public function previewAs(?User $user): void
    {
        $this->preview = $user !== null;
        $this->viewer = $user;
        $this->flush();
    }

    public function isPreview(): bool
    {
        return $this->preview;
    }

    protected function flush(): void
    {
        $this->recordCache = [];
        $this->productsCache = null;
        $this->domainsCache = null;
        $this->navCache = null;
    }

    /**
     * Latest value of a governed fact, or $default when not publicly
     * renderable (unpublished, internal, or missing).
     */
    public function get(string $group, string $key, ?string $default = null): ?string
    {
        $record = $this->record($group, $key);

        if ($record === null) {
            return $default;
        }

        return $record->value ?? $default;
    }

    public function record(string $group, string $key): ?ContentRecord
    {
        $groupRecords = $this->records($group);

        return $groupRecords->get($key);
    }

    /**
     * Renderable records of a group keyed by record key.
     *
     * @return Collection<string, ContentRecord>
     */
    public function records(string $group): Collection
    {
        if (isset($this->recordCache[$group])) {
            return $this->recordCache[$group];
        }

        $query = ContentRecord::query()->group($group)->orderBy('sort')->orderBy('id');

        if (! $this->preview) {
            $query->published();
        } else {
            // Preview still never exposes internal-only records.
            $query->where('visibility', ContentState::VISIBILITY_PUBLIC);
        }

        return $this->recordCache[$group] = $query->get()->keyBy('key');
    }

    /** @return Collection<int, Product> */
    public function products(): Collection
    {
        if ($this->productsCache !== null) {
            return $this->productsCache;
        }

        $query = Product::query()->orderBy('sort')->orderBy('id');

        if (! $this->preview) {
            $query->published();
        } else {
            $query->where('visibility', ContentState::VISIBILITY_PUBLIC);
        }

        return $this->productsCache = $query->get();
    }

    /** @return Collection<int, Product> */
    public function footerProducts(): Collection
    {
        return $this->products()->where('show_in_footer', true)->values();
    }

    /** @return Collection<int, Domain> */
    public function domains(): Collection
    {
        if ($this->domainsCache !== null) {
            return $this->domainsCache;
        }

        $query = Domain::query()->orderBy('sort')->orderBy('id');

        if (! $this->preview) {
            $query->published();
        } else {
            $query->where('visibility', ContentState::VISIBILITY_PUBLIC);
        }

        return $this->domainsCache = $query->get();
    }

    /** @return Collection<int, Page> pages rendered in the primary navigation */
    public function navPages(): Collection
    {
        if ($this->navCache !== null) {
            return $this->navCache;
        }

        $query = Page::query()->inNavigation();

        if (! $this->preview) {
            $query->published();
        }

        return $this->navCache = $query->get();
    }

    public function page(string $slug): ?Page
    {
        $query = Page::query()->where('slug', $slug);

        if (! $this->preview) {
            $query->published();
        }

        return $query->first();
    }

    /**
     * Renderable sections of a page in order.
     *
     * @return Collection<int, Section>
     */
    public function sections(Page $page): Collection
    {
        $query = $page->sections();

        if (! $this->preview) {
            $query->published();
        } else {
            $query->where('visibility', ContentState::VISIBILITY_PUBLIC);
        }

        return $query->get();
    }
}
