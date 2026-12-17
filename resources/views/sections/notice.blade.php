@php
    $tone = $section->data['tone'] ?? 'info';
    $toneClass = match ($tone) {
        'draft' => 'notice notice--draft',
        'restrict' => 'notice notice--restrict',
        default => 'notice',
    };
@endphp

<section class="section" id="{{ $section->key }}">
  <div class="container">
    <div class="{{ $toneClass }}" role="note">
      @if ($section->title)
        <p><strong>{{ $section->title }}</strong></p>
      @endif
      @if ($section->body)
        <p @if (empty($section->title)) class="mb-0" @endif>{{ $section->body }}</p>
      @endif
    </div>
  </div>
</section>
