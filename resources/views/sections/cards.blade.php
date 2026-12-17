@php
    $d = $section->data ?? [];
    $items = $d['items'] ?? [];
    $columns = (int) ($d['columns'] ?? 3);
    $gridClass = match ($columns) {
        2 => 'grid grid--2',
        4 => 'grid grid--4',
        default => 'grid grid--3',
    };
    $cloud = !empty($d['cloud']) ? 'section--cloud' : '';
    $icons = [
        'wifi' => '<svg width="40" height="40" viewBox="0 0 40 40" fill="none" stroke="#00A6A6" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M8 16 a18 18 0 0 1 24 0"/><path d="M12 21 a12 12 0 0 1 16 0"/><path d="M16 26 a6 6 0 0 1 8 0"/><circle cx="20" cy="31" r="1.8" fill="#00A6A6" stroke="none"/></svg>',
        'laptop' => '<svg width="40" height="40" viewBox="0 0 40 40" fill="none" stroke="#00A6A6" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="9" width="28" height="20" rx="3"/><path d="M6 15 h28"/><circle cx="11" cy="12" r="1.2" fill="#00A6A6" stroke="none"/><path d="M14 24 l4-4 3 3 5-6"/></svg>',
    ];
@endphp

<section class="section {{ $cloud }}" id="{{ $section->key }}">
  <div class="container">
    @if ($section->title || !empty($d['eyebrow']) || $section->body || !empty($d['button_href']))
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
    @endif

    <div class="{{ $gridClass }}">
      @foreach ($items as $item)
        <article class="card {{ !empty($item['flat']) ? 'card--flat' : '' }}">
          @if (!empty($item['icon']) && isset($icons[$item['icon']]))
            {!! $icons[$item['icon']] !!}
          @endif
          @if (!empty($item['badge']) && ($item['badge_position'] ?? 'before') === 'before')
            <span class="badge badge--{{ $item['badge_class'] ?? 'dev' }}">{{ $item['badge'] }}</span>
          @endif
          <h3>{{ $item['title'] ?? '' }}</h3>
          @if (!empty($item['body']))
            <p>{{ $item['body'] }}</p>
          @endif
          @if (!empty($item['badge']) && ($item['badge_position'] ?? '') === 'after')
            <span class="badge badge--{{ $item['badge_class'] ?? 'dev' }}">{{ $item['badge'] }}</span>
          @endif
          @if (!empty($item['meta']))
            <p class="card__meta mb-0">{{ $item['meta_label'] ?? '' }}@if (!empty($item['meta_label'])): @endif
              @if (str_contains($item['meta'], '@'))
                <a class="domain-ref" href="mailto:{{ $item['meta'] }}">{{ $item['meta'] }}</a>
              @else
                {{ $item['meta'] }}
              @endif
            </p>
          @endif
          @if (!empty($item['href']))
            <div class="card__footer"><a href="{{ $item['href'] }}">{{ $item['label'] ?? 'Learn more' }} →</a></div>
          @elseif (!empty($item['note']))
            <div class="card__footer"><span class="muted">{{ $item['note'] }}</span></div>
          @endif
        </article>
      @endforeach
    </div>
  </div>
</section>
