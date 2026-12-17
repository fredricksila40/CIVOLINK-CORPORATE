@php
    $d = $section->data ?? [];
    $band = match ((string) ($d['band'] ?? '')) {
        'cloud', 'section--cloud' => 'section--cloud',
        'navy', 'section--navy' => 'section--navy',
        default => (!empty($d['navy']) ? 'section--navy' : (!empty($d['cloud']) ? 'section--cloud' : '')),
    };
    $centered = !empty($d['centered']);
    $figure = $d['figure'] ?? null;
    $splitNote = $d['split_note'] ?? null;
    $notice = $d['notice'] ?? null;
    $hasButton = !empty($d['button_href']);
    $hasButton2 = !empty($d['button2_href']);
    $hasHead = $section->title || !empty($d['eyebrow']) || $hasButton;
    $paragraphs = trim((string) $section->body) === '' ? [] : preg_split('/\R{2,}/u', trim((string) $section->body));
    $paragraphs = array_values(array_filter($paragraphs, fn ($p) => trim($p) !== ''));
@endphp

<section class="section {{ $band }}" id="{{ $section->key }}">
  <div class="container {{ ($figure || $splitNote) ? 'split' : '' }} {{ $figure ? 'split--wide-left' : '' }}"
       @if ($centered) style="text-align:center;" @endif>
    <div>
      @if ($hasHead)
        <div class="section__intro">
          @if (!empty($d['eyebrow']))
            <span class="eyebrow">{{ $d['eyebrow'] }}</span>
          @endif
          @if ($section->title)
            <h2 @if ($centered) style="letter-spacing:0.08em;" @endif>{{ $section->title }}</h2>
          @endif
        </div>
      @endif

      @foreach ($paragraphs as $i => $paragraph)
        <p @if ($centered) style="max-width:52rem;margin:0 auto;" @endif @if ($i > 0) style="{{ $centered ? 'max-width:52rem;margin:0 auto;' : '' }}margin-top:var(--sp-4);" @endif>{{ $paragraph }}</p>
      @endforeach

      @if ($hasButton || $hasButton2)
        <div class="cta-band__actions" style="justify-content:flex-start;{{ $centered ? 'justify-content:center;' : '' }}{{ $section->title || count($paragraphs) ? 'margin-top:var(--sp-4);' : '' }}">
          @if ($hasButton)
            <a class="btn btn--ghost" href="{{ $d['button_href'] }}">{{ $d['button_label'] ?? 'Learn more' }}</a>
          @endif
          @if ($hasButton2)
            <a class="btn btn--ghost" href="{{ $d['button2_href'] }}">{{ $d['button2_label'] ?? 'Learn more' }}</a>
          @endif
        </div>
      @endif

      @if ($notice !== null)
        <div class="notice {{ ($notice['tone'] ?? 'info') === 'draft' ? 'notice--draft' : '' }}" role="note" style="margin-top:var(--sp-5);">
          @if (!empty($notice['title']))
            <p><strong>{{ $notice['title'] }}</strong></p>
          @endif
          <p @if (empty($notice['title'])) class="mb-0" @endif>{{ $notice['body'] ?? '' }}</p>
        </div>
      @endif
    </div>

    @if ($figure !== null)
      <figure class="split__media">
        <img src="{{ asset($figure['src']) }}" alt="{{ $figure['alt'] ?? '' }}" width="{{ $figure['width'] ?? 356 }}" height="{{ $figure['height'] ?? 110 }}">
        @if (!empty($figure['caption']))
          <figcaption class="card__meta">{{ $figure['caption'] }}</figcaption>
        @endif
      </figure>
    @elseif ($splitNote !== null)
      <div class="split__media">
        <p class="mb-0" style="font-size:var(--fs-sm);">
          @if (!empty($splitNote['lead']))<strong>{{ $splitNote['lead'] }}</strong> @endif>{{ $splitNote['text'] ?? '' }}
        </p>
      </div>
    @endif
  </div>
</section>
