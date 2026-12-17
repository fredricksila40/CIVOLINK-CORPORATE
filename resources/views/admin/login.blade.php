<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Sign in — CIVOLINK administration</title>
  <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body>
<div class="login-wrap">
  <div class="login-card">
    <div class="logo">CIVOL<span>INK</span></div>
    <div class="tag">Corporate website administration</div>
    <h1>Sign in to manage content</h1>

    @if (session('flash_success'))
      <div class="flash flash--ok">{{ session('flash_success') }}</div>
    @endif

    @if ($errors->any())
      <div class="flash flash--err">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    <form method="post" action="{{ route('admin.login.store') }}">
      @csrf
      <div class="field">
        <label for="email">Email address</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email ?? '') }}" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Password</label>
        <input id="password" type="password" name="password" required autocomplete="current-password">
      </div>
      <div class="form-actions">
        <button class="btn btn--primary" type="submit" style="width:100%">Sign in</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
