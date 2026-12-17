<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>@yield('title', 'Administration') — CIVOLINK</title>
  <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body>
<div class="admin-shell">
  <aside class="admin-sidebar">
    <a class="brand" href="{{ route('admin.dashboard') }}">
      CIVOL<span>INK</span> <small>Corporate administration</small>
    </a>
    <ul class="admin-nav">
      <li><a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">Dashboard</a></li>
      <li class="nav-section">Content</li>
      <li><a href="{{ route('admin.content.index') }}" class="{{ request()->routeIs('admin.content.*') ? 'active' : '' }}">Records</a></li>
      <li><a href="{{ route('admin.products.index') }}" class="{{ request()->routeIs('admin.products.*') ? 'active' : '' }}">Products</a></li>
      <li><a href="{{ route('admin.domains.index') }}" class="{{ request()->routeIs('admin.domains.*') ? 'active' : '' }}">Destinations</a></li>
      <li><a href="{{ route('admin.pages.index') }}" class="{{ request()->routeIs('admin.pages.*') || request()->routeIs('admin.sections.*') ? 'active' : '' }}">Pages &amp; sections</a></li>
      <li class="nav-section">Assets &amp; history</li>
      <li><a href="{{ route('admin.media.index') }}" class="{{ request()->routeIs('admin.media.*') ? 'active' : '' }}">Media</a></li>
      <li><a href="{{ route('admin.revisions') }}" class="{{ request()->routeIs('admin.revisions') ? 'active' : '' }}">Change history</a></li>
      <li class="nav-section">Site</li>
      <li><a href="{{ url('/') }}" target="_blank" rel="noopener">View public site ↗</a></li>
    </ul>
    <div class="sidebar-foot">
      <div class="who">{{ auth()->user()->name }}</div>
      <div class="role">{{ auth()->user()->roleLabel() }}</div>
      <form method="post" action="{{ route('admin.logout') }}">
        @csrf
        <button type="submit">Sign out</button>
      </form>
    </div>
  </aside>

  <div class="admin-main">
    <header class="admin-topbar">
      <div>
        <h1>@yield('heading', 'Dashboard')</h1>
        @hasSection('crumbs')
          <div class="crumbs">@yield('crumbs')</div>
        @endif
      </div>
      <div>
        @yield('topbar-actions')
      </div>
    </header>

    <main class="admin-content">
      @if (session('flash_success'))
        <div class="flash flash--ok">{{ session('flash_success') }}</div>
      @endif
      @if (session('flash_error'))
        <div class="flash flash--err">{{ session('flash_error') }}</div>
      @endif
      @if ($errors->any())
        <div class="flash flash--err">
          <strong>Please correct the following:</strong>
          <ul>
            @foreach ($errors->all() as $error)
              <li>{{ $error }}</li>
            @endforeach
          </ul>
        </div>
      @endif

      @yield('content')
    </main>
  </div>
</div>
<script src="{{ asset('assets/js/admin.js') }}"></script>
</body>
</html>
