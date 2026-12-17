@php
    $resolver = app(\App\Support\ContentResolver::class);
    $d = $section->data ?? [];
    $variant = $d['variant'] ?? 'cards';
    $products = $resolver->products();
    $cloud = !empty($d['cloud']) ? 'section--cloud' : '';
    $stageKey = $d['stage_key'] ?? [];
@endphp

<section class="section {{ $cloud }}" id="{{ $section->key }}">
  <div class="container">
    <div class="section__head">
      <div>
        @if (!empty($d['eyebrow']))
          <span class="eyebrow">{{ $d['eyebrow'] }}</span>
        @endif
        @if ($section->title)
          <h2>{{ $section->title }}</h2>
        @endif
        @if ($section->body)
          <p>{{ preg_replace('/\R{2,}/u', ' ', trim($section->body)) }}</p>
        @endif
      </div>
      @if (!empty($d['button_href']))
        <a class="btn btn--ghost" href="{{ $d['button_href'] }}">{{ $d['button_label'] ?? 'Learn more' }}</a>
      @endif
    </div>

    @if ($variant === 'inventory')
      <div class="table-wrap">
        <table class="data stackable">
          <thead>
            <tr>
              <th scope="col">Platform</th>
              <th scope="col">What it is</th>
              <th scope="col">Stage</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($products as $product)
              <tr>
                <th scope="row" data-label="Platform">{{ $product->name }}</th>
                <td data-label="What it is">{{ $product->summary }}</td>
                <td data-label="Stage"><span class="badge {{ $product->stageBadgeClass() }}">{{ $product->stageLabel() }}</span></td>
              </tr>
            @empty
              <tr><td colspan="3">No published products yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
      @if (count($stageKey))
        <ul class="stage-key" aria-label="Stage key">
          @foreach ($stageKey as $entry)
            <li><span class="badge badge--{{ $entry['badge_class'] ?? 'future' }}">{{ $entry['badge'] }}</span> {{ $entry['text'] ?? '' }}</li>
          @endforeach
        </ul>
      @endif

    @elseif ($variant === 'summary')
      <div class="table-wrap">
        <table class="data stackable">
          <thead>
            <tr>
              <th scope="col">Product</th>
              <th scope="col">Stage</th>
              <th scope="col">Availability statement</th>
            </tr>
          </thead>
          <tbody>
            @forelse ($products as $product)
              <tr>
                <th scope="row" data-label="Product">{{ $product->name }}</th>
                <td data-label="Stage"><span class="badge {{ $product->stageBadgeClass() }}">{{ $product->stageLabel() }}</span></td>
                <td data-label="Availability statement">
                  {{ $product->availability ?: ($product->stage === 'operational' ? 'Available' : 'Not presented as generally available.') }}
                </td>
              </tr>
            @empty
              <tr><td colspan="3">No published products yet.</td></tr>
            @endforelse
          </tbody>
        </table>
      </div>

    @elseif ($variant === 'details')
      @foreach ($products as $i => $product)
        @php $detail = $product->detail ?? null; @endphp
        @if (empty($detail))
          @continue
        @endif
        @if ($i > 0)<hr>@endif
        @if (!empty($detail['checklist']))
          <div class="split" id="{{ $product->anchor }}" style="margin:var(--sp-7) 0;">
            <div @if ($i % 2 === 1) class="split__media" style="order:0;" @endif>
              <span class="badge {{ $product->stageBadgeClass() }}">{{ $product->stageLabel() }}</span>
              <h3 style="margin-top:var(--sp-3);">{{ $product->name }}</h3>
              <p>{{ $product->description ?: $product->summary }}</p>
              @if (!empty($detail['button_href']))
                <a class="btn btn--ghost" href="{{ $detail['button_href'] }}">{{ $detail['button_label'] ?? 'Learn more' }}</a>
              @endif
            </div>
            <div class="split__media" @if ($i % 2 === 1) style="order:1;" @endif>
              <p class="mb-0" style="font-size:var(--fs-sm);"><strong>{{ $detail['intro'] ?? 'What this stage means here:' }}</strong></p>
              <ul class="checks" style="margin-top:var(--sp-3);">
                @foreach ($detail['checklist'] as $line)
                  <li>{{ $line }}</li>
                @endforeach
              </ul>
            </div>
          </div>
        @else
          <div id="{{ $product->anchor }}" style="margin-top:var(--sp-7);">
            <span class="badge {{ $product->stageBadgeClass() }}">{{ $product->stageLabel() }}</span>
            <h3 style="margin-top:var(--sp-3);">{{ $product->name }}</h3>
            <p style="max-width:46rem;">{{ $detail['text'] ?? $product->description ?: $product->summary }}</p>
          </div>
        @endif
      @endforeach

    @else
      <div class="grid grid--3">
        @forelse ($products as $product)
          <article class="card" @if ($product->anchor) id="{{ $product->anchor }}" @endif>
            <span class="badge {{ $product->stageBadgeClass() }}">{{ $product->stageLabel() }}</span>
            <h3>{{ $product->name }}</h3>
            <p>{{ $product->summary }}</p>
            @if ($product->anchor)
              <div class="card__footer"><a href="{{ url('/services') }}#{{ $product->anchor }}">Service details →</a></div>
            @endif
          </article>
        @empty
          <p>No published products yet.</p>
        @endforelse
      </div>
    @endif
  </div>
</section>
