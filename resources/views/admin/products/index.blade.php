@extends('admin.layout')

@section('title', 'Products')
@section('heading', 'Products & platforms')
@section('crumbs', 'Single source for every product mention on the site')

@section('topbar-actions')
  <a class="btn btn--primary" href="{{ route('admin.products.create') }}">+ New product</a>
@endsection

@section('content')
  <div class="panel">
    <h2>Product records</h2>
    <p class="sub">
      Home, Services and Platforms pages all read from these records — change a stage or
      summary once and every page updates. Footer links appear for products flagged “show in footer”.
    </p>
    <div class="table-wrap">
      <table class="data">
        <thead>
          <tr>
            <th>Name</th>
            <th>Stage</th>
            <th>Summary</th>
            <th>Footer</th>
            <th>State</th>
            <th>Visibility</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @forelse ($products as $product)
            <tr>
              <td><strong>{{ $product->name }}</strong><br><code>{{ $product->slug }}</code></td>
              <td><span class="badge badge--stage">{{ $product->stageLabel() }}</span></td>
              <td>{{ \Illuminate\Support\Str::limit($product->summary, 90) }}</td>
              <td>{{ $product->show_in_footer ? 'Yes' : '—' }}</td>
              <td><span class="badge badge--{{ $product->status }}">{{ \App\Support\ContentState::label($product->status) }}</span></td>
              <td>
                <span class="badge badge--{{ $product->visibility === 'internal' ? 'internal' : 'public' }}">
                  {{ $product->visibility === 'internal' ? 'Internal' : 'Public' }}
                </span>
              </td>
              <td class="row-actions"><a href="{{ route('admin.products.edit', $product) }}">Edit</a></td>
            </tr>
          @empty
            <tr><td colspan="7">No products yet.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </div>
@endsection
