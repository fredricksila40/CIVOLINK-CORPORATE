<?php

namespace App\Http\Controllers\Admin;

use App\Models\Page;
use App\Models\Section;
use App\Support\ContentState;
use App\Support\RevisionRecorder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Admin CRUD for public pages, their SEO metadata and their sections. */
class PageAdminController extends AdminController
{
    public function index(): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()->withCount('sections')->orderBy('nav_sort')->orderBy('id')->get(),
        ]);
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', [
            'page' => $page,
            'sections' => $page->sections()->get(),
            'sectionTypes' => Section::TYPES,
            'transitions' => $page->allowedTransitionsFor(auth()->user()),
            'history' => RevisionRecorder::for($page),
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'meta_title' => ['required', 'string', 'max:160'],
            'meta_description' => ['required', 'string', 'max:500'],
            'nav_label' => ['nullable', 'string', 'max:60'],
            'nav_sort' => ['nullable', 'integer', 'min:0', 'max:99'],
            'visibility' => ['required', Rule::in(ContentState::VISIBILITIES)],
            'internal_note' => ['nullable', 'string', 'max:4000'],
        ], [], [
            'name' => 'page name',
            'meta_title' => 'meta title',
            'meta_description' => 'meta description',
            'nav_label' => 'navigation label',
            'nav_sort' => 'navigation order',
            'visibility' => 'visibility',
            'internal_note' => 'internal note',
        ]);

        $before = $page->only(array_keys($data));
        $page->fill($data);
        $page->updated_by = auth()->id();
        $page->save();

        RevisionRecorder::record(
            $page,
            'updated',
            'Edited page “'.$page->name.'”',
            ['before' => $before, 'after' => $page->only(array_keys($data))],
            auth()->user()
        );

        $this->flashSuccess('Page “'.$page->name.'” saved — SEO and navigation updated.');

        return redirect()->route('admin.pages.edit', $page);
    }

    /* ---------- Sections ---------- */

    public function storeSection(Request $request, Page $page): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Section::TYPES))],
            'key' => ['required', 'string', 'max:80', 'regex:/^[a-z0-9_-]+$/', Rule::unique('sections', 'key')->where('page_id', $page->id)],
        ], [
            'key.regex' => 'The section key may contain lowercase letters, numbers, underscores and hyphens only.',
            'key.unique' => 'A section with this key already exists on this page.',
        ], [
            'type' => 'section type',
            'key' => 'section key',
        ]);

        $maxSort = (int) $page->sections()->max('sort_order');

        $section = new Section($data);
        $section->page_id = $page->id;
        $section->sort_order = $maxSort + 1;
        $section->status = ContentState::DRAFT;
        $section->created_by = auth()->id();
        $section->updated_by = auth()->id();
        $section->save();

        RevisionRecorder::record($section, 'created', 'Added section “'.$section->key.'” to '.$page->slug, null, auth()->user());

        $this->flashSuccess('Section “'.$section->key.'” added as draft — edit its content next.');

        return redirect()->route('admin.sections.edit', $section);
    }

    public function editSection(Section $section): View
    {
        return view('admin.sections.edit', [
            'section' => $section,
            'page' => $section->page,
            'sectionTypes' => Section::TYPES,
            'transitions' => $section->allowedTransitionsFor(auth()->user()),
            'history' => RevisionRecorder::for($section),
        ]);
    }

    public function updateSection(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:60000'],
            'data' => ['nullable', 'array'],
            'visibility' => ['required', Rule::in(ContentState::VISIBILITIES)],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
            'internal_note' => ['nullable', 'string', 'max:4000'],
        ], [], [
            'title' => 'title',
            'body' => 'body',
            'data' => 'section data',
            'visibility' => 'visibility',
            'sort_order' => 'sort order',
            'internal_note' => 'internal note',
        ]);

        $before = ['title' => $section->title, 'body' => $section->body, 'data' => $section->data, 'visibility' => $section->visibility];

        $section->title = $data['title'] ?? null;
        $section->body = $data['body'] ?? null;
        $section->data = $data['data'] ?? null;
        $section->visibility = $data['visibility'];
        $section->sort_order = $data['sort_order'];
        $section->internal_note = $data['internal_note'] ?? null;
        $section->updated_by = auth()->id();
        $section->save();

        RevisionRecorder::record(
            $section,
            'updated',
            'Edited section “'.$section->key.'” on '.$section->page->slug,
            ['before' => $before, 'after' => ['title' => $section->title, 'body' => $section->body, 'data' => $section->data, 'visibility' => $section->visibility]],
            auth()->user()
        );

        $this->flashSuccess('Section “'.$section->key.'” saved.');

        return redirect()->route('admin.sections.edit', $section);
    }

    public function moveSection(Request $request, Section $section): RedirectResponse
    {
        $request->validate([
            'direction' => ['required', Rule::in(['up', 'down'])],
        ]);

        $siblingQuery = Section::query()
            ->where('page_id', $section->page_id)
            ->orderBy('sort_order')
            ->orderBy('id');

        $siblings = $iblingQuery->get()->values();
        $index = $siblings->search(fn (Section $s): bool => $s->id === $section->id);

        if ($index === false) {
            return back()->withErrors(['direction' => 'Section not found on this page.']);
        }

        $swapWith = $request->input('direction') === 'up' ? $index - 1 : $index + 1;

        if ($swapWith < 0 || $swapWith >= $siblings->count()) {
            $this->flashSuccess('Section is already at the ' . ($request->input('direction') === 'up' ? 'top' : 'bottom') . '.');

            return redirect()->route('admin.pages.edit', $section->page_id);
        }

        $a = $siblings[$index];
        $b = $siblings[$swapWith];

        [$a->sort_order, $b->sort_order] = [$b->sort_order, $a->sort_order];
        $a->updated_by = auth()->id();
        $b->updated_by = auth()->id();
        $a->save();
        $b->save();

        $this->flashSuccess('Section order updated.');

        return redirect()->route('admin.pages.edit', $section->page_id);
    }

    public function destroySection(Section $section): RedirectResponse
    {
        $this->requireAdmin();

        $pageId = $section->page_id;
        $key = $section->key;
        $section->delete();

        $this->flashSuccess('Section “'.$key.'” deleted.');

        return redirect()->route('admin.pages.edit', $pageId);
    }
}
