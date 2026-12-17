@extends('admin.layout')

@section('title', 'Dashboard')
@section('heading', 'Dashboard')

@section('content')
  <div class="stat-grid">
    @foreach ($counts as $label => $c)
      <div class="stat">
        <div class="num">{{ $c['total'] }}</div>
        <div class="lbl">{{ $label }}</div>
        <div class="breakdown">
          {{ $c['draft'] }} draft · {{ $c['review'] }} review · {{ $c['approved'] }} approved · {{ $c['published'] }} published
          @if ($c['internal'] > 0)
            · {{ $c['internal'] }} internal
          @endif
        </div>
      </div>
    @endforeach
  </div>

  <div class="panel">
    <h2>Waiting on you</h2>
    <p class="sub">Sections in review or approved but not yet published.</p>
    @if ($needsAttention->isEmpty())
      <p class="sub" style="margin:0">Nothing is waiting. Every section is either a draft or already published.</p>
    @else
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr><th>Section</th><th>Page</th><th>State</th><th>Updated</th></tr>
          </thead>
          <tbody>
            @foreach ($needsAttention as $section)
              <tr>
                <td><a href="{{ route('admin.sections.edit', $section) }}">{{ $section->key }}</a> <span class="badge badge--draft">{{ $section->typeLabel() }}</span></td>
                <td>{{ $section->page?->name }}</td>
                <td><span class="badge badge--{{ $section->status }}">{{ \App\Support\ContentState::label($section->status) }}</span></td>
                <td>{{ $section->updated_at?->diffForHumans() }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>

  <div class="panel">
    <h2>Recent changes</h2>
    <p class="sub">Latest edits and publication actions across all content.</p>
    @if ($recent->isEmpty())
      <p class="sub" style="margin:0">No changes recorded yet.</p>
    @else
      <ul class="history-list">
        @foreach ($recent as $rev)
          <li>
            <span class="who">{{ $rev->user?->name ?? 'System' }}</span>
            {{ $rev->summary }}
            <span class="when"> — {{ $rev->created_at->format('Y-m-d H:i') }}</span>
          </li>
        @endforeach
      </ul>
    @endif
  </div>
@endsection
