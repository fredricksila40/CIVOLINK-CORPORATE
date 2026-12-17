@php
    $resolver = app(\App\Support\ContentResolver::class);
    $domains = $resolver->domains();
    $d = $section->data ?? [];
@endphp

<section class="section {{ !empty($d['cloud']) ? 'section--cloud' : '' }}" id="{{ $section->key }}">
  <div class="container">
    <div class="section__intro">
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

    @if ($domains->isNotEmpty())
      <ul class="domains">
        @foreach ($domains as $entry)
          <li>
            @if ($entry->state === 'operational')
              <a href="https://{{ $entry->domain }}"><code>{{ $entry->domain }}</code></a>
            @else
              <code>{{ $entry->domain }}</code>
            @endif
            <span>{{ $entry->label }}</span>
            @if ($entry->state !== 'operational')
              <span class="domain-state">{{ $entry->stateLabel() }}</span>
            @endif
          </li>
        @endforeach
      </ul>
    @endif
  </div>
</section>
