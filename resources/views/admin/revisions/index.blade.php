@extends('admin.layout')

@section('title', 'Change history')
@section('heading', 'Change history')
@section('crumbs', 'Who changed what, and when')

@section('content')
  <div class="tabs">
    @foreach (['all' => 'All', 'content' => 'Records', 'product' => 'Products', 'domain' => 'Destinations', 'page' => 'Pages', 'section' => 'Sections', 'media' => 'Media'] as $key => $label)
      <a href="{{ route('admin.revisions', ['type' => $key]) }}" class="{{ $activeType === $key ? 'active' : '' }}">{{ $label }}</a>
    @endforeach
  </div>

  <div class="panel">
    <h2>Recent activity</h2>
    <p class="sub">Latest 80 entries. Publication transitions record both the previous and new state.</p>

    @if ($revisions->isEmpty())
      <p class="sub" style="margin:0">No history yet.</p>
    @else
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr><th>When</th><th>Who</th><th>Action</th><th>Summary</th></tr>
          </thead>
          <tbody>
            @foreach ($revisions as $rev)
              <tr>
                <td style="white-space:nowrap">{{ $rev->created_at->format('Y-m-d H:i:s') }}</td>
                <td>{{ $rev->user?->name ?? 'System' }}</td>
                <td><span class="badge badge--draft">{{ $rev->action }}</span></td>
                <td>{{ $rev->summary }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection
