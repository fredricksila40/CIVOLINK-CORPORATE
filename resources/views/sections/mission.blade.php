@php
    $d = $section->data ?? [];
    $cloud = !empty($d['cloud']) ? 'section--cloud' : '';
@endphp

<section class="section {{ $cloud }}" id="{{ $section->key }}">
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

    @if (!empty($d['mission']) || !empty($d['vision']))
      <div class="grid grid--2">
        @if (!empty($d['mission']))
          <article class="card">
            <h3>Mission</h3>
            <p class="mb-0">{{ $d['mission'] }}</p>
          </article>
        @endif
        @if (!empty($d['vision']))
          <article class="card">
            <h3>Vision</h3>
            <p class="mb-0">{{ $d['vision'] }}</p>
          </article>
        @endif
      </div>
    @endif
  </div>
</section>
