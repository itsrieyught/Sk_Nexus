@extends('layouts.app')
@section('title', 'Sign in | SK Nexus')
@section('content')
<main class="login-layout">
  <section class="login-brand">
    <div class="login-brand-content">
      <div class="login-logo" aria-hidden="true"><svg viewBox="0 0 24 24" width="34" height="34" stroke="currentColor" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5ZM3 12l9 5 9-5M3 16l9 5 9-5"/></svg></div>
      <p class="login-kicker">SK BARANGAY ONG YIU</p>
      <h1>Organized records.<br>Stronger youth governance.</h1>
      <p>Manage documents, council activities, attendance, and compliance securely in one workspace.</p>
      <div class="login-art" aria-hidden="true"><div class="hero-circle"></div><div class="hero-circle two"></div><div class="paper"><span></span><span></span><span></span></div><div class="folder-art"></div></div>
    </div>
  </section>
  <section class="login-form-wrap">
    <div class="login-form">
      <p class="mini-label">SK Nexus</p>
      <h1>Welcome back</h1>
      <p class="subtitle">Sign in with your authorized council account.</p>
      @if ($errors->any())
        <div class="login-error" role="alert">{{ $errors->first() }}</div>
      @endif
      <form method="POST" action="{{ route('login') }}">
        @csrf
        <label class="field">Email address
          <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="you@example.com" autofocus>
        </label>
        <label class="field">Password
          <input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
        </label>
        <button class="btn primary login-submit" type="submit">Sign in</button>
      </form>
      <p class="hint">Need an account? Contact the SK Chairperson.</p>
    </div>
  </section>
</main>
@endsection
