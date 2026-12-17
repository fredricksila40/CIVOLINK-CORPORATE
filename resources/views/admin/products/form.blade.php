@extends('admin.layout')

@section('title', isset($product->id) ? $product->name : 'New product')
@section('heading', isset($product->id) ? 'Edit product: '.$product->name : 'New product')
@section('crumbs')
  <a href="{{ route('admin.products.index') }}">Products</a> / {{ isset($product->id) ? $product->slug : 'create' }}
@endsection

@section('content')
  @if (isset($product->id))
    @include('admin.partials.status-bar', ['subject' => $product, 'type' => 'product', 'returnUrl' => url()->current()])
  @endif

  <div class="panel">
    <h2>{{ isset($product->id) ? 'Product details' : 'Create product' }}</h2>
    <p class="sub">Stage labels are evidence-based: only mark a product “Operational” when it is genuinely live.</p>

    <form method="post"
          action="{{ isset($product->id) ? route('admin.products.update', $product) : route('admin.products.store') }}">
      @csrf
      @if (isset($product->id)) @method('PUT') @endif

      <div class="form-grid">
        <div class="field">
          <label for="name">Name</label>
          <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required>
          @error('name')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="slug">Slug</label>
          <input id="slug" type="text" name="slug" value="{{ old('slug', $product->slug) }}" required placeholder="civoli-wifi">
          <div class="hint">Lowercase letters, numbers and hyphens.</div>
          @error('slug')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="stage">Stage</label>
          <select id="stage" name="stage" required>
            @foreach ($stages as $stageKey => $stageLabel)
              <option value="{{ $stageKey }}" @selected(old('stage', $product->stage) === $stageKey)>{{ $stageLabel }}</option>
            @endforeach
          </select>
          <div class="hint">The same stage badge is used everywhere this product appears.</div>
          @error('stage')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="anchor">Services-page anchor (optional)</label>
          <input id="anchor" type="text" name="anchor" value="{{ old('anchor', $product->anchor) }}" placeholder="civoli-wifi">
          <div class="hint">Footer links to /services#anchor when set.</div>
          @error('anchor')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field full">
          <label for="summary">Summary (one or two sentences)</label>
          <textarea id="summary" name="summary" rows="3" required>{{ old('summary', $product->summary) }}</textarea>
          @error('summary')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field full">
          <label for="description">Full description (optional)</label>
          <textarea id="description" name="description" rows="5">{{ old('description', $product->description) }}</textarea>
          @error('description')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field full">
          <label for="availability">Availability statement (optional)</label>
          <input id="availability" type="text" name="availability" value="{{ old('availability', $product->availability) }}" maxlength="300" placeholder="Not generally available">
          <div class="hint">Shown in the status summary table; override the default wording per product.</div>
          @error('availability')<div class="error">{{ $message }}</div>@enderror
        </div>

        @php $detail = old('detail', $product->detail) ?? []; @endphp
        <div class="field full">
          <label>Services-page detail block (optional)</label>
          <div class="hint">Used by the “Products in the portfolio” section on /services. Leave empty to skip this product there.</div>
          <div class="form-grid">
            <div class="field full">
              <label for="detail_intro">Checklist lead-in</label>
              <input id="detail_intro" type="text" name="detail[intro]" value="{{ $detail['intro'] ?? '' }}" placeholder="What “in development” means here:">
            </div>
            <div class="field full">
              <label>Checklist items</label>
              <div data-repeat-list="detail_checklist">
                @foreach (($detail['checklist'] ?? []) as $ci => $line)
                  <div class="repeat-item">
                    <button type="button" class="remove-row">Remove</button>
                    <div class="repeat-head">Line {{ $ci + 1 }}</div>
                    <div class="form-grid">
                      <div class="field full"><input type="text" name="detail[checklist][{{ $ci }}]" value="{{ $line }}"></div>
                    </div>
                  </div>
                @endforeach
              </div>
              <template data-repeat-template="detail_checklist">
                <div class="repeat-item">
                  <button type="button" class="remove-row">Remove</button>
                  <div class="repeat-head">New line</div>
                  <div class="form-grid">
                    <div class="field full"><input type="text" name="detail[checklist][{i}]"></div>
                  </div>
                </div>
              </template>
              <button type="button" class="btn btn--ghost btn--sm" data-repeat-add="detail_checklist">+ Add line</button>
            </div>
            <div class="field">
              <label for="detail_button_href">Detail link target (optional)</label>
              <input id="detail_button_href" type="text" name="detail[button_href]" value="{{ $detail['button_href'] ?? '' }}" placeholder="/platforms#inventory">
            </div>
            <div class="field">
              <label for="detail_button_label">Detail link label</label>
              <input id="detail_button_label" type="text" name="detail[button_label]" value="{{ $detail['button_label'] ?? '' }}" placeholder="See it in the directory">
            </div>
            <div class="field full">
              <label for="detail_text">Plain block text (used when there is no checklist)</label>
              <textarea id="detail_text" name="detail[text]" rows="2">{{ $detail['text'] ?? '' }}</textarea>
            </div>
          </div>
        </div>

        <div class="field">
          <label>Footer link</label>
          <div class="checkbox-row">
            <input id="show_in_footer" type="checkbox" name="show_in_footer" value="1" @checked(old('show_in_footer', $product->show_in_footer))>
            <label for="show_in_footer">Show in the footer product list</label>
          </div>
        </div>

        <div class="field">
          <label for="visibility">Visibility</label>
          <select id="visibility" name="visibility">
            <option value="public" @selected(old('visibility', $product->visibility) === 'public')>Public</option>
            <option value="internal" @selected(old('visibility', $product->visibility) === 'internal')>Internal — never rendered</option>
          </select>
          @error('visibility')<div class="error">{{ $message }}</div>@enderror
        </div>

        <div class="field">
          <label for="sort">Sort order</label>
          <input id="sort" type="number" name="sort" value="{{ old('sort', $product->sort ?? 0) }}" min="0" max="9999">
        </div>

        <div class="field">
          <label for="internal_note">Internal note</label>
          <textarea id="internal_note" name="internal_note" rows="2">{{ old('internal_note', $product->internal_note) }}</textarea>
          <div class="hint">Never displayed publicly.</div>
        </div>
      </div>

      <div class="form-actions">
        <button class="btn btn--primary" type="submit">{{ isset($product->id) ? 'Save product' : 'Create product' }}</button>
        <a class="btn btn--ghost" href="{{ route('admin.products.index') }}">Back to list</a>
        @if (isset($product->id) && auth()->user()->isAdmin())
          <button class="btn btn--danger" type="submit"
                  formaction="{{ route('admin.products.destroy', $product) }}"
                  onclick="return confirm('Delete this product permanently?');">Delete</button>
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
