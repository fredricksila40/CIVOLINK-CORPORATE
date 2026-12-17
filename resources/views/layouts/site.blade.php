<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $pageTitle ?? 'CIVOLINK' }}</title>
  <meta name="description" content="{{ $metaDescription ?? config('corporate.meta_description') }}">
  <link rel="canonical" href="{{ $canonicalUrl ?? config('corporate.canonical_base') }}">

  <!-- Open Graph / Twitter -->
  <meta property="og:title" content="{{ $pageTitle ?? 'CIVOLINK' }}">
  <meta property="og:description" content="{{ $metaDescription ?? config('corporate.meta_description') }}">
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ $canonicalUrl ?? config('corporate.canonical_base') }}">
  <meta property="og:image" content="{{ $ogImage ?? config('corporate.canonical_base').config('corporate.og_image') }}">
  <meta property="og:site_name" content="CIVOLINK">
  <meta name="twitter:card" content="summary">
  <meta name="twitter:title" content="{{ $pageTitle ?? 'CIVOLINK' }}">
  <meta name="twitter:description" content="{{ $metaDescription ?? config('corporate.meta_description') }}">
  <meta name="twitter:image" content="{{ $ogImage ?? config('corporate.canonical_base').config('corporate.og_image') }}">

  <!-- Stylesheet (single shared stylesheet — no frameworks) -->
  <link rel="stylesheet" href="{{ asset('assets/css/styles.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/css/content.css') }}">

  <!-- Favicon -->
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('assets/logos/CIVOLINK_Mark.png') }}">
  <link rel="apple-touch-icon" href="{{ asset('assets/logos/CIVOLINK_Mark.png') }}">
</head>
<body>
  @if (!empty($previewMode))
    <div class="preview-banner">PREVIEW — draft and unapproved content is visible in this view only. Visitors see published content only.</div>
  @endif
  <a class="skip-link" href="#main">Skip to content</a>

  @include('components.header')

  <main id="main" tabindex="-1">
    @yield('content')
  </main>

  @include('components.footer')

  <script src="{{ asset('assets/js/main.js') }}"></script>
</body>
</html>
