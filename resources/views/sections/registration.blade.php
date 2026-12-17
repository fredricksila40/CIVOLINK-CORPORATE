@php
    $resolver = app(\App\Support\ContentResolver::class);
    $records = $resolver->records('registration')->values();
    $statement = $section->body ?: $resolver->get('identity', 'statement');
@endphp

<section class="section" id="{{ $section->key }}">
  <div class="container">
    <div class="section__intro">
      @if (!empty($section->data['eyebrow']))
        <span class="eyebrow">{{ $section->data['eyebrow'] }}</span>
      @endif
      @if ($section->title)
        <h2>{{ $section->title }}</h2>
      @endif
    </div>

    <div class="grid grid--2">
      <div class="identity-block">
        @if ($statement)
          <p>{{ $statement }}</p>
        @endif
      </div>
      @if ($records->isNotEmpty())
        <div class="table-wrap">
          <table class="data stackable">
            <thead>
              <tr><th scope="col">Particular</th><th scope="col">Value</th></tr>
            </thead>
            <tbody>
              @foreach ($records as $record)
                <tr>
                  <th scope="row" data-label="Particular">{{ $record->label }}</th>
                  <td data-label="Value">{{ $record->value }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @endif
    </div>
  </div>
</section>
