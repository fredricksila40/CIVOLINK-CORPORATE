@extends('admin.layout')

@section('title', $record->label)
@section('heading', $record->label)
@section('crumbs')
  <a href="{{ route('admin.content.index', ['group' => $record->group]) }}">Records</a>
  / {{ $groups[$record->group] ?? $record->group }} / {{ $record->key }}
@endsection

@section('content')
  @include('admin.partials.status-bar', ['subject' => $record, 'type' => 'content', 'returnUrl' => url()->current()])

  <div class="panel">
    <h2>Edit record</h2>
    <p class="sub">
      <code>{{ $record->group }}.{{ $record->key }}</code> · type: {{ $record->typeLabel() }}
      @if ($record->visibility === 'internal')
        · <strong>Internal only — never rendered publicly, regardless of state.</strong>
      @endif
    </p>

    <form method="post" action="{{ route('admin.content.update', $record) }}">
      @csrf
      @method('PUT')

      <div class="form-grid">
        <div class="field">
          <label for="label">Label</label>
          <input id="label" type="text" name="label" value="{{ old('label', $record->label) }}" required>
          @error('label')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="sort">Sort order</label>
          <input id="sort" type="number" name="sort" value="{{ old('sort', $record->sort) }}" min="0" max="9999">
          <div class="hint">Lower numbers appear first within the group.</div>
          @error('sort')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field full">
          <label for="value">Value</label>
          @if ($record->value_type === 'textarea' || $record->value_type === 'json')
            <textarea id="value" name="value" class="{{ $record->value_type === 'json' ? 'tall' : '' }}" rows="7">{{ old('value', $record->value) }}</textarea>
          @else
            <input id="value" type="{{ $record->value_type === 'email' ? 'email' : ($record->value_type === 'url' ? 'url' : 'text') }}"
                   name="value" value="{{ old('value', $record->value) }}">
          @endif
          <div class="hint">
            @if ($record->value_type === 'json')
              Structured JSON — must parse as an object or array.
            @else
              Leave empty to render nothing.
            @endif
          </div>
          @error('value')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="visibility">Visibility</label>
          <select id="visibility" name="visibility">
            <option value="public" @selected(old('visibility', $record->visibility) === 'public')>Public — may render on the site</option>
            <option value="internal" @selected(old('visibility', $record->visibility) === 'internal')>Internal — never rendered publicly</option>
          </select>
          <div class="hint">Internal records are excluded from every public page and from previews.</div>
          @error('visibility')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="internal_note">Internal note</label>
          <textarea id="internal_note" name="internal_note" rows="3">{{ old('internal_note', $record->internal_note) }}</textarea>
          <div class="hint">Working notes for the team. Never displayed publicly.</div>
          @error('internal_note')<div class="error">{{ $message }}</div>@enderror
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn--primary" type="submit">Save record</button>
        <a class="btn btn--ghost" href="{{ route('admin.content.index', ['group' => $record->group]) }}">Back to list</a>
      </div>
    </form>
  </div>

  @if (!empty($history) && $history->isNotEmpty())
    <div class="panel">
      <h2>Change history</h2>
      <p class="sub">Most recent first.</p>
      <ul class="history-list">
        @foreach ($history as $rev)
          <li>
            <span class="who">{{ $rev->user?->name ?? 'System' }}</span>
            {{ $rev->summary }}
            <span class="when"> — {{ $rev->created_at->format('Y-m-d H:i') }}</span>
          </li>
        @endforeach
      </ul>
    </div>
  @endif
@endsection
