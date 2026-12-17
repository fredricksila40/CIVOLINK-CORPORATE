@php
    $d = $section->data ?? [];
    $actions = $d['actions'] ?? [];
    // Back-compat: single href/label pair stored by older section edits.
    if (!count($actions) && !empty($d['href'])) {
        $actions = [['href' => $d['href'], 'label' => $d['label'] ?? 'Get in touch', 'variant' => $d['variant'] ?? 'accent']];
    }
@endphp

<section class="cta-band" id="{{ $section->key }}">
  <div class="container">
    @if ($section->title)
      <h2>{{ $section->title }}</h2>
    @endif
    @if ($section->body)
      <p>{{ $section->body }}</p>
    @endif
    @if (count($actions))
      <div class="cta-band__actions">
        @foreach ($actions as $action)
          <a class="btn {{ match ($action['variant'] ?? 'accent') {
              'ghost' => 'btn--ghost-light',
              'primary' => 'btn--primary',
              default => 'btn--accent',
          } }}" href="{{ $action['href'] }}">{{ $action['label'] }}</a>
        @endforeach
      </div>
    @endif
  </div>
</section>
