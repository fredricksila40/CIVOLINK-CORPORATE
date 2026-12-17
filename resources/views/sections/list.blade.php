@php
    $d = $section->data ?? [];
    $items = $d['items'] ?? [];
    $style = $d['style'] ?? 'checks';
    $band = $d['band'] ?? (!empty($d['cloud']) ? 'section--cloud' : '');
    $full = !empty($d['full']) || in_array($style, ['principles', 'values'], true);
    $paragraphs = trim((string) $section->body) === '' ? [] : preg_split('/\R{2,}/u', trim((string) $section->body));
    $paragraphs = array_values(array_filter($paragraphs, fn ($p) => trim($p) !== ''));
@endphp

<section class="section {{ $band }}" id="{{ $section->key }}">
  <div class="container {{ $full ? '' : 'split' }}">
    <div>
      @if (!empty($d['eyebrow']))
        <span class="eyebrow">{{ $d['eyebrow'] }}</span>
      @endif
      @if ($section->title)
        <h2>{{ $section->title }}</h2>
      @endif
      @foreach ($paragraphs as $i => $paragraph)
        <p @if ($i > 0) style="margin-top:var(--sp-4);" @endif>{{ $paragraph }}</p>
      @endforeach
      @if (!empty($d['button_href']))
        <a class="btn btn--primary" href="{{ $d['button_href'] }}">{{ $d['button_label'] ?? 'Learn more' }}</a>
      @endif
    </div>

    @unless ($full)
      <div class="split__media">
        @if (!empty($d['intro']))
          <p class="mb-0" style="font-size:var(--fs-sm);"><strong>{{ $d['intro'] }}</strong></p>
        @endif
        @if ($style === 'ordered')
          <ol class="plain-list" @if (!empty($d['intro'])) style="margin-top:var(--sp-3);" @endif>
            @foreach ($items as $item)
              <li>
                <strong>{{ $item['term'] ?? '' }}</strong>
                @if (!empty($item['detail']))
                  <span> — {{ $item['detail'] }}</span>
                @endif
              </li>
            @endforeach
          </ol>
        @elseif ($style === 'plain')
          <ul class="plain-list" @if (!empty($d['intro'])) style="margin-top:var(--sp-3);" @endif>
            @foreach ($items as $item)
              <li>
                <strong>{{ $item['term'] ?? '' }}</strong>
                @if (!empty($item['detail']))
                  <span> — {{ $item['detail'] }}</span>
                @endif
              </li>
            @endforeach
          </ul>
        @else
          <ul class="checks" @if (!empty($d['intro'])) style="margin-top:var(--sp-3);" @endif>
            @foreach ($items as $item)
              <li>{{ $item['term'] ?? '' }}@if (!empty($item['detail'])) — {{ $item['detail'] }}@endif</li>
            @endforeach
          </ul>
        @endif
      </div>
    @else
      @if (!empty($d['intro']))
        <p class="mb-0" style="font-size:var(--fs-sm);"><strong>{{ $d['intro'] }}</strong></p>
      @endif
      @if ($style === 'principles')
        <ol class="principles">
          @foreach ($items as $item)
            <li>
              <div>
                <h3>{{ $item['term'] ?? '' }}</h3>
                <p>{{ $item['detail'] ?? '' }}</p>
              </div>
            </li>
          @endforeach
        </ol>
      @elseif ($style === 'values')
        <ul class="values">
          @foreach ($items as $item)
            <li><strong>{{ $item['term'] ?? '' }}</strong><span>{{ $item['detail'] ?? '' }}</span></li>
          @endforeach
        </ul>
      @elseif ($style === 'ordered')
        <ol class="plain-list">
          @foreach ($items as $item)
            <li>
              <strong>{{ $item['term'] ?? '' }}</strong>
              @if (!empty($item['detail']))
                <span> — {{ $item['detail'] }}</span>
              @endif
            </li>
          @endforeach
        </ol>
      @elseif ($style === 'plain')
        <ul class="plain-list">
          @foreach ($items as $item)
            <li>
              <strong>{{ $item['term'] ?? '' }}</strong>
              @if (!empty($item['detail']))
                <span> — {{ $item['detail'] }}</span>
              @endif
            </li>
          @endforeach
        </ul>
      @else
        <ul class="checks">
          @foreach ($items as $item)
            <li>{{ $item['term'] ?? '' }}@if (!empty($item['detail'])) — {{ $item['detail'] }}@endif</li>
          @endforeach
        </ul>
      @endif
    @endunless
  </div>
</section>
