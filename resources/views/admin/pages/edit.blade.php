@extends('admin.layout')

@section('title', $page->name)
@section('heading', 'Page: '.$page->name)
@section('crumbs')
  <a href="{{ route('admin.pages.index') }}">Pages</a> / {{ $page->slug }}
@endsection

@section('content')
  @include('admin.partials.status-bar', ['subject' => $page, 'type' => 'page', 'returnUrl' => url()->current()])

  <div class="panel">
    <h2>Page metadata &amp; navigation</h2>
    <p class="sub">SEO title and description appear in search results and social shares. The navigation label controls the header/footer menu entry (leave empty to hide from navigation).</p>

    <form method="post" action="{{ route('admin.pages.update', $page) }}">
      @csrf
      @method('PUT')

      <div class="form-grid">
        <div class="field">
          <label for="name">Page name (internal)</label>
          <input id="name" type="text" name="name" value="{{ old('name', $page->name) }}" required>
          @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="path">Canonical path</label>
          <input id="path" type="text" value="{{ $page->path }}" disabled>
          <div class="hint">Fixed by the route table — {{ $page->path }}.</div>
        </div>

        <div class="field full">
          <label for="meta_title">Meta title</label>
          <input id="meta_title" type="text" name="meta_title" value="{{ old('meta_title', $page->meta_title) }}" required maxlength="160">
          @error('meta_title')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field full">
          <label for="meta_description">Meta description</label>
          <textarea id="meta_description" name="meta_description" rows="2" required maxlength="500">{{ old('meta_description', $page->meta_description) }}</textarea>
          @error('meta_description')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="nav_label">Navigation label</label>
          <input id="nav_label" type="text" name="nav_label" value="{{ old('nav_label', $page->nav_label) }}" maxlength="60" placeholder="e.g. About">
          <div class="hint">Empty = hidden from header and footer menus.</div>
          @error('nav_label')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="nav_sort">Navigation order</label>
          <input id="nav_sort" type="number" name="nav_sort" value="{{ old('nav_sort', $page->nav_sort) }}" min="0" max="99">
          @error('nav_sort')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="visibility">Visibility</label>
          <select id="visibility" name="visibility">
            <option value="public" @selected(old('visibility', $page->visibility) === 'public')>Public</option>
            <option value="internal" @selected(old('visibility', $page->visibility) === 'internal')>Internal — never rendered</option>
          </select>
          @error('visibility')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="internal_note">Internal note</label>
          <textarea id="internal_note" name="internal_note" rows="2">{{ old('internal_note', $page->internal_note) }}</textarea>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn--primary" type="submit">Save page metadata</button>
        <a class="btn btn--ghost" href="{{ route('admin.pages.index') }}">Back to pages</a>
      </div>
    </form>
  </div>

  <div class="panel">
    <h2>Sections</h2>
    <p class="sub">
      Body content is built from ordered sections. Reorder with the arrows; edit text and state per section.
      Only <strong>published</strong> sections appear on the public page (or all public-visibility sections in preview).
    </p>

    @foreach ($sections as $section)
      <div class="section-row">
        <span class="grip">{{ $section->sort_order }}</span>
        <div class="main">
          <div class="key">{{ $section->title ?: $section->key }}</div>
          <div class="type">
            <code>{{ $section->key }}</code> · {{ $section->typeLabel() }}
            <span class="badge badge--{{ $section->status }}">{{ \App\Support\ContentState::label($section->status) }}</span>
            @if ($section->visibility === 'internal')
              <span class="badge badge--internal">Internal</span>
            @endif
          </div>
        </div>
        <div class="ops">
          <form class="inline-form" method="post" action="{{ route('admin.sections.move', $section) }}">
            @csrf
            <input type="hidden" name="direction" value="up">
            <button class="btn btn--ghost btn--sm" type="submit" title="Move up">↑</button>
          </form>
          <form class="inline-form" method="post" action="{{ route('admin.sections.move', $section) }}">
            @csrf
            <input type="hidden" name="direction" value="down">
            <button class="btn btn--ghost btn--sm" type="submit" title="Move down">↓</button>
          </form>
          <a class="btn btn--ghost btn--sm" href="{{ route('admin.sections.edit', $section) }}">Edit</a>
        </div>
      </div>
    @endforeach

    <div class="panel" style="margin-top:16px; margin-bottom:0; background:#f8fafc">
      <h2>Add section</h2>
      <form method="post" action="{{ route('admin.pages.sections.store', $page) }}">
        @csrf
        <div class="form-grid">
          <div class="field">
            <label for="sec_type">Section type</label>
            <select id="sec_type" name="type" required>
              @foreach ($sectionTypes as $typeKey => $typeLabel)
                <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
              @endforeach
            </select>
            @error('type')<div class="error">{{ $message }}</div>@enderror
          </div>
          <div class="field">
            <label for="sec_key">Section key</label>
            <input id="sec_key" type="text" name="key" required placeholder="e.g. intro" pattern="[a-z0-9_-]+">
            <div class="hint">Unique on this page; lowercase letters, numbers, _ and -.</div>
            @error('key')<div class="error">{{ $message }}</div>@enderror
          </div>
        </div>
        <div class="form-actions">
          <button class="btn btn--navy" type="submit">Add section as draft</button>
        </div>
      </form>
    </div>
  </div>

  @if (!empty($history) && $history->isNotEmpty())
    <div class="panel">
      <h2>Page change history</h2>
      <ul class="history-list">
        @foreach ($history as $rev)
          <li>
            <span class="who">{{ $rev->user?->name ?? 'System' }}</span> {{ $rev->summary }}
            <span class="when"> — {{ $rev->created_at->format('Y-m-d H:i') }}</span>
          </li>
        @endforeach
      </ul>
    </div>
  @endif
@endsection
