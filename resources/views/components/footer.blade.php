@php
    $resolver = app(\App\Support\ContentResolver::class);
    $navCurrent = $navCurrent ?? '';

    $footerNav = $resolver->navPages()->map(fn ($page) => [
        'key' => $page->slug,
        'label' => $page->nav_label,
        'href' => url($page->path),
    ])->all();

    $footerProducts = $resolver->footerProducts();
    $domains = $resolver->domains();

    $identityLine = $resolver->get('footer', 'identity_line');
    $privacyNote = $resolver->get('footer', 'privacy_note');
    $copyrightNote = $resolver->get('footer', 'copyright_suffix');
@endphp

<footer class="site-footer">
  <div class="container">
    <div class="footer-grid">
      <div class="footer-brand">
        <span class="brand__wordmark">CIVOL<span>INK</span></span>
        <p>{{ $resolver->get('footer', 'brand_blurb', 'The public brand of CIVOLINK ENTERPRISES — independently engineered products, one coherent identity.') }}</p>
      </div>
      <div>
        <h3>Site</h3>
        <ul class="footer-links">
          @foreach ($footerNav as $item)
            <li>
              <a href="{{ $item['href'] }}"
                 @if ($navCurrent === $item['key']) aria-current="page" @endif>{{ $item['label'] }}</a>
            </li>
          @endforeach
          <li><a href="{{ url('/privacy-policy') }}">Privacy Policy</a></li>
          <li><a href="{{ url('/terms') }}">Terms of Use</a></li>
        </ul>
      </div>
      @if ($footerProducts->isNotEmpty())
        <div>
          <h3>Products</h3>
          <ul class="footer-links">
            @foreach ($footerProducts as $product)
              <li>
                <a href="{{ $product->anchor ? url('/services').'#'.$product->anchor : url('/services') }}">{{ $product->name }}</a>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
      @if ($domains->isNotEmpty())
        <div>
          <h3>Planned destinations</h3>
          <ul class="footer-domains">
            @foreach ($domains as $entry)
              <li>
                @if ($entry->state === 'operational')
                  <a class="domain-ref" href="https://{{ $entry->domain }}">{{ $entry->domain }}</a>
                @else
                  <span class="domain-ref">{{ $entry->domain }}</span>
                @endif
                <span> — {{ $entry->label }}</span>
                <span class="domain-state">{{ $entry->stateLabel() }}</span>
              </li>
            @endforeach
          </ul>
        </div>
      @endif
    </div>

    @if ($identityLine)
      <div class="footer-identity">
        <p>{{ $identityLine }}</p>
      </div>
    @endif

    <div class="footer-note">
      @if ($privacyNote)
        <p>{{ $privacyNote }}</p>
      @endif
      <p>&copy; <span data-year>{{ now()->year }}</span> CIVOLINK. {{ $copyrightNote ?? 'Planned domains are shown as text until each one exists.' }}</p>
    </div>
  </div>
</footer>
