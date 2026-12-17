@extends('admin.layout')

@section('title', isset($domain->id) ? $domain->domain : 'New destination')
@section('heading', isset($domain->id) ? 'Edit destination: '.$domain->domain : 'New destination')
@section('crumbs')
  <a href="{{ route('admin.domains.index') }}">Destinations</a> / {{ isset($domain->id) ? $domain->domain : 'create' }}
@endsection

@section('content')
  @if (isset($domain->id))
    @include('admin.partials.status-bar', ['subject' => $domain, 'type' => 'domain', 'returnUrl' => url()->current()])
  @endif

  <div class="panel">
    <h2>{{ isset($domain->id) ? 'Destination details' : 'Create destination' }}</h2>
    <p class="sub">State vocabulary: <strong>operational</strong> (exists), <strong>planned</strong> (intended), <strong>future</strong> (concept only), <strong>future concept</strong> (considered, not started).</p>

    <form method="post"
          action="{{ isset($domain->id) ? route('admin.domains.update', $domain) : route('admin.domains.store') }}">
      @csrf
      @if (isset($domain->id)) @method('PUT') @endif

      <div class="form-grid">
        <div class="field">
          <label for="domain">Domain</label>
          <input id="domain" type="text" name="domain" value="{{ old('domain', $domain->domain) }}" required placeholder="example.co.ke">
          @error('domain')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="label">Label</label>
          <input id="label" type="text" name="label" value="{{ old('label', $domain->label) }}" required placeholder="corporate site">
          @error('label')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="state">State</label>
          <select id="state" name="state" required>
            @foreach (\App\Models\Domain::STATES as $stateKey => $stateLabel)
              <option value="{{ $stateKey }}" @selected(old('state', $domain->state) === $stateKey)>{{ $stateLabel }}</option>
            @endforeach
          </select>
          @error('state')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="sort">Sort order</label>
          <input id="sort" type="number" name="sort" value="{{ old('sort', $domain->sort ?? 0) }}" min="0" max="9999">
        </div>

        <div class="field">
          <label for="visibility">Visibility</label>
          <select id="visibility" name="visibility">
            <option value="public" @selected(old('visibility', $domain->visibility) === 'public')>Public</option>
            <option value="internal" @selected(old('visibility', $domain->visibility) === 'internal')>Internal — never rendered</option>
          </select>
          @error('visibility')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="internal_note">Internal note</label>
          <textarea id="internal_note" name="internal_note" rows="2">{{ old('internal_note', $domain->internal_note) }}</textarea>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn--primary" type="submit">{{ isset($domain->id) ? 'Save destination' : 'Create destination' }}</button>
        <a class="btn btn--ghost" href="{{ route('admin.domains.index') }}">Back to list</a>
        @if (isset($domain->id) && auth()->user()->isAdmin())
          <button class="btn btn--danger" type="submit"
                  formaction="{{ route('admin.domains.destroy', $domain) }}"
                  onclick="return confirm('Delete this destination permanently?');">Delete</button>
        @endif
      </div>
    </form>
  </div>

  @if (!empty($history) && $history->isNotEmpty())
    <div class="panel">
      <h2>Change history</h2>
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
