@php
    $d = $section->data ?? [];
    $isLight = ($d['theme'] ?? 'dark') === 'light';
    $single = !empty($d['single']) ? 'hero--single' : '';
    $actions = $d['actions'] ?? [];
    $panel = $d['panel'] ?? null;
    $panelItems = $panel['items'] ?? [];
    $panelHasText = collect($panelItems)->contains(fn ($item) => !empty($item['text']));
@endphp

<section class="hero {{ $isLight ? 'hero--light' : 'hero--navy' }} {{ $single }}" aria-labelledby="hero-title-{{ $section->id }}">
  <div class="container hero__grid">
    <div>
      @if (!empty($d['eyebrow']))
        <span class="hero__eyebrow">{{ $d['eyebrow'] }}</span>
      @endif
      <h1 id="hero-title-{{ $section->id }}">{{ $section->title }}</h1>
      @if (!empty($d['tagline']))
        <p class="hero__tagline">{{ $d['tagline'] }}</p>
      @endif
      @if ($section->body)
        <p class="hero__lead">{{ $section->body }}</p>
      @endif
      @if (count($actions))
        <div class="hero__actions">
          @foreach ($actions as $action)
            <a class="btn {{ ($action['variant'] ?? 'accent') === 'ghost' ? 'btn--ghost-light' : 'btn--accent' }}"
               href="{{ $action['href'] }}">{{ $action['label'] }}</a>
          @endforeach
        </div>
      @endif
    </div>

    @if (!empty($d['motif']))
      <div class="hero__panel" aria-hidden="true">
        {{-- decorative network motif (abstract geometry — not logo artwork) --}}
        <svg viewBox="0 0 320 240" role="presentation" focusable="false" style="width:100%;height:auto;display:block;">
          <g fill="none" stroke="#18C3C8" stroke-width="1.5" opacity="0.9">
            <path d="M40 60 L160 40 L280 90 L240 190 L90 200 Z"/>
            <path d="M40 60 L240 190 M160 40 L90 200 M280 90 L90 200 M40 60 L280 90"/>
          </g>
          <g fill="#18C3C8">
            <circle cx="40" cy="60" r="6"/><circle cx="160" cy="40" r="6"/>
            <circle cx="280" cy="90" r="6"/><circle cx="240" cy="190" r="6"/>
            <circle cx="90" cy="200" r="6"/>
          </g>
          <g fill="none" stroke="#00A6A6" stroke-width="1.5">
            <rect x="130" y="95" width="60" height="50" rx="8"/>
            <path d="M145 120 h30 M145 132 h20"/>
          </g>
          <circle cx="160" cy="120" r="58" fill="none" stroke="#18C3C8" stroke-width="1" opacity="0.35"/>
        </svg>
        <p class="muted text-center" style="margin:0.75rem 0 0;font-size:0.75rem;letter-spacing:0.08em;text-transform:uppercase;">One brand · independent systems</p>
      </div>
    @elseif ($panel !== null)
      <aside class="hero__panel" @if (!empty($panel['light'])) style="background:var(--white);border-color:var(--navy-12);" @endif>
        @if (!empty($panel['heading']))
          <h2 @if (!empty($panel['light'])) style="color:var(--navy);" @endif>{{ $panel['heading'] }}</h2>
        @endif
        @if (!empty($panel['text']))
          <p class="mb-0" @if (!empty($panel['light'])) style="color:var(--graphite);" @endif>{{ $panel['text'] }}</p>
        @endif
        @if (count($panelItems))
          <ul class="{{ $panelHasText ? 'checks' : '' }}">
            @foreach ($panelItems as $item)
              <li>
                <strong>{{ $item['strong'] ?? '' }}</strong>
                @if (!empty($item['text'])) {{ $item['text'] }} @endif
                @if (!empty($item['badge']))
                  <span class="badge badge--{{ $item['badge_class'] ?? 'dev' }}"
                        @if (!empty($item['badge_light'])) style="background:#fff;color:#102A43;border-color:#fff;" @endif>{{ $item['badge'] }}</span>
                @endif
              </li>
            @endforeach
          </ul>
        @endif
      </aside>
    @endif
  </div>
</section>
