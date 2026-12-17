@extends('admin.layout')

@section('title', 'Records')
@section('heading', 'Content records')
@section('crumbs', 'One authoritative record per fact')

@section('content')
  <div class="tabs">
    @foreach ($groups as $groupKey => $groupLabel)
      <a href="{{ route('admin.content.index', ['group' => $groupKey]) }}"
         class="{{ $activeGroup === $groupKey ? 'active' : '' }}">{{ $groupLabel }}</a>
    @endforeach
  </div>

  <div class="panel">
    <h2>{{ $groups[$activeGroup] }}</h2>
    <p class="sub">
      Records here are the single source for text reused across the site.
      Only <strong>published</strong> records with <strong>public</strong> visibility ever render on the public site.
    </p>

    @if ($records->isEmpty())
      <p class="sub" style="margin:0">No records in this group yet.</p>
    @else
      <div class="table-wrap">
        <table class="data">
          <thead>
            <tr>
              <th>Label</th>
              <th>Key</th>
              <th>Value</th>
              <th>State</th>
              <th>Visibility</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            @foreach ($records as $record)
              <tr>
                <td><strong>{{ $record->label }}</strong></td>
                <td><code>{{ $record->group }}.{{ $record->key }}</code></td>
                <td>
                  @if ($record->value === null || $record->value === '')
                    <em style="color:#627d98">— empty —</em>
                  @elseif (mb_strlen($record->value) > 70)
                    {{ mb_substr($record->value, 0, 70) }}…
                  @else
                    {{ $record->value }}
                  @endif
                </td>
                <td><span class="badge badge--{{ $record->status }}">{{ \App\Support\ContentState::label($record->status) }}</span></td>
                <td>
                  <span class="badge badge--{{ $record->visibility === 'internal' ? 'internal' : 'public' }}">
                    {{ $record->visibility === 'internal' ? 'Internal' : 'Public' }}
                  </span>
                </td>
                <td class="row-actions"><a href="{{ route('admin.content.edit', $record) }}">Edit</a></td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif
  </div>
@endsection
