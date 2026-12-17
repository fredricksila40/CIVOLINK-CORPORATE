@extends('admin.layout')

@section('title', 'Destinations')
@section('heading', 'Planned & operational destinations')
@section('crumbs', 'Single authoritative domain list')

@section('topbar-actions')
  <a class="btn btn--primary" href="{{ route('admin.domains.create') }}">+ New destination</a>
@endsection

@section('content')
  <div class="panel">
    <h2>Destination records</h2>
    <p class="sub">
      Rendered in the footer and on the Platforms page. Domains are shown as text with their
      state until each one actually exists — never as live links unless operational.
    </p>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>Domain</th>
            <th>Label</th>
            <th>State</th>
            <th>State</th>
            <th>Visibility</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($domains as $domain)
            <tr>
              <td><code>{{ $domain->domain }}</code></td>
              <td>{{ $domain->label }}</td>
              <td><span class="badge badge--stage">{{ $domain->stateLabel() }}</span></td>
              <td><span class="badge badge--{{ $domain->status }}">{{ \App\Support\ContentState::label($domain->status) }}</span></td>
              <td>
                <span class="badge badge--{{ $domain->visibility === 'internal' ? 'internal' : 'public' }}">
                  {{ $domain->visibility === 'internal' ? 'Internal' : 'Public' }}
                </span>
              </td>
              <td class="row-actions"><a href="{{ route('admin.domains.edit', $domain) }}">Edit</a></td>
            </tr>
          @empty
            <tr><td colspan="6">No destinations yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
