@extends('admin.layout')

@section('title', 'Media')
@section('heading', 'Media & brand assets')
@section('crumbs', 'Alt text is required for every upload')

@section('content')
  <div class="panel">
    <h2>Upload image</h2>
    <p class="sub">PNG, JPG, WebP or SVG up to 2 MB. Files are stored under <code>/uploads/</code> and referenced by public path.</p>

    <form method="post" action="{{ route('admin.media.store') }}" enctype="multipart/form-data">
      @csrf
      <div class="form-grid">
        <div class="field">
          <label for="file">Image file</label>
          <input id="file" type="file" name="file" accept=".png,.jpg,.jpeg,.webp,.svg" required>
          @error('file')<div class="error">{{ $message }}</div>@enderror
        </div>
        <div class="field">
          <label for="alt">Alt text (required)</label>
          <input id="alt" type="text" name="alt" required maxlength="200" placeholder="Describe the image">
          @error('alt')<div class="error">{{ $message }}</div>@enderror
        </div>
      </div>
      <div class="form-actions">
        <button class="btn btn--primary" type="submit">Upload</button>
      </div>
    </form>
  </div>

  <div class="panel">
    <h2>Asset library</h2>
    <p class="sub">Pre-existing brand assets plus uploads. Used assets cannot be deleted.</p>

    <div class="media-grid">
      @foreach ($media as $item)
        <div class="media-item">
          <div class="thumb">
            <img src="{{ asset($item->path) }}" alt="{{ $item->alt }}">
          </div>
          <div class="meta">
            <div><strong>{{ $item->original_name }}</strong></div>
            <div class="path">/{{ $item->path }}</div>
            <div>{{ $item->mime_type }} · {{ number_format($item->size / 1024, 1) }} KB</div>
          </div>
          <form method="post" action="{{ route('admin.media.update', $item) }}">
            @csrf
            @method('PUT')
            <div class="field" style="margin-top:8px">
              <label>Alt text</label>
              <input type="text" name="alt" value="{{ $item->alt }}" required maxlength="200">
            </div>
            <div class="field">
              <label>Caption</label>
              <input type="text" name="caption" value="{{ $item->caption }}" maxlength="300">
            </div>
            <div class="form-actions">
              <button class="btn btn--ghost btn--sm" type="submit">Save</button>
            </div>
          </form>
          @if (auth()->user()->isAdmin() && $item->is_upload)
            <form method="post" action="{{ route('admin.media.destroy', $item) }}" style="padding:0 12px 12px">
              @csrf
              @method('DELETE')
              <button class="btn btn--danger btn--sm" type="submit"
                      onclick="return confirm('Delete this image?');">Delete</button>
            </form>
          @endif
        </div>
      @endforeach
    </div>
  </div>
@endsection
