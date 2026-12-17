@php
    $resolver = app(\App\Support\ContentResolver::class);
    $channels = $resolver->records('contact')->values();
    $d = $section->data ?? [];
    $labels = [
        'general_email' => 'Business email',
        'sales_email' => 'Sales',
        'support_email' => 'Technical support',
        'phone' => 'Telephone',
        'whatsapp' => 'WhatsApp',
        'social' => 'Social accounts',
        'hours' => 'Support hours',
    ];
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

    <div class="grid grid--2">
      <div class="notice" role="note">
        @if ($channels->isNotEmpty())
          <p><strong>Approved channels</strong></p>
          <ul class="mb-0">
            @foreach ($channels as $record)
              <li>
                {{ $labels[$record->key] ?? $record->label }}:
                @if ($record->value_type === 'email' || str_contains((string) $record->value, '@'))
                  <span class="domain-ref"><a href="mailto:{{ $record->value }}">{{ $record->value }}</a></span>
                @else
                  <span class="domain-ref">{{ $record->value }}</span>
                @endif
              </li>
            @endforeach
          </ul>
        @else
          <p class="mb-0">Approved contact channels are published here as soon as they exist.</p>
        @endif
      </div>

      @if (!empty($d['note_body']))
        <div class="notice notice--restrict" role="note">
          @if (!empty($d['note_title']))
            <p><strong>{{ $d['note_title'] }}</strong></p>
          @endif
          <p @if (empty($d['note_title'])) class="mb-0" @endif>{{ $d['note_body'] }}</p>
        </div>
      @endif
    </div>
  </div>
</section>
