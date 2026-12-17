@extends('admin.layout')

@section('title', 'Pages')
@section('heading', 'Pages & sections')
@section('crumbs', 'SEO, navigation and body content')

@section('content')
  <div class="panel">
    <h2>Public pages</h2>
    <p class="sub">
      Each page owns its SEO metadata, navigation presence and ordered sections.
      A page only renders publicly when its state is <strong>Published</strong>.
    </p>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>Page</th>
            <th>Path</th>
            <th>Sections</th>
            <th>In navigation</th>
            <th>State</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($pages as $page)
            <tr>
              <td><strong>{{ $page->name }}</strong><br><code>{{ $page->slug }}</code></td>
              <td><code>{{ $page->path }}</code></td>
              <td>{{ $page->sections_count }}</td>
              <td>{{ $page->nav_label ? $page->nav_label.' (order '.$page->nav_sort.')' : '—' }}</td>
              <td><span class="badge badge--{{ $page->status }}">{{ \App\Support\ContentState::label($page->status) }}</span></td>
              <td class="row-actions">
                <a href="{{ route('admin.pages.edit', $page) }}">Edit</a>
                @if ($page->status === 'published')
                  <a href="{{ route('admin.preview', $page->slug) }}" target="_blank" rel="noopener">Preview</a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endsection
