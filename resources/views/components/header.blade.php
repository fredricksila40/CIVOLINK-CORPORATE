@php
    $resolver = app(\App\Support\ContentResolver::class);
    $navCurrent = $navCurrent ?? '';
    $navItems = $resolver->navPages()->map(fn ($page) => [
        'key' => $page->slug,
        'label' => $page->nav_label,
        'href' => url($page->path),
    ])->all();
@endphp

<header class="site-header">
  <div class="container site-header__inner">
    <a class="brand" href="{{ url('/') }}">
      <img class="brand__logo" src="{{ asset('assets/logos/CIVOLINK_Mark.png') }}" alt="" width="201" height="206">
      <span class="brand__wordmark">CIVOL<span>INK</span></span>
    </a>
    <button class="nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="primary-nav">
      <span></span><span></span><span></span>
      <span class="visually-hidden">Menu</span>
    </button>
    <nav class="site-nav" id="primary-nav" aria-label="Primary">
      <ul>
        @foreach ($navItems as $item)
          <li>
            <a href="{{ $item['href'] }}"
               @if ($navCurrent === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
          </li>
        @endforeach
      </ul>
    </nav>
  </div>
</header>
