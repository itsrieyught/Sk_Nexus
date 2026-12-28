@extends('layouts.app')
@section('title', 'Sign in | SK Nexus')
@section('content')
<main class="login-layout">
  <section class="login-brand">
    <div class="login-brand-content">
      <img class="login-logo" src="{{ asset('images/logo.png') }}" width="88" height="88" alt="Seal of Barangay 16, Ong Yiu District, Butuan City">
      <p class="login-kicker">SK BARANGAY ONG YIU</p>
      <h1>Organized records.<br>Stronger youth governance.</h1>
      <p>Manage documents, council activities, attendance, and compliance securely in one workspace.</p>
    </div>
    <img class="login-figures" src="{{ asset('images/youth-figures.svg') }}" alt="">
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
          <span class="input-icon">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 7 8.5 6 8.5-6"/></svg>
            <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username" placeholder="you@example.com" autofocus>
          </span>
        </label>
        <label class="field">Password
          <span class="input-icon">
            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3M12 15v2"/></svg>
            <input type="password" name="password" required autocomplete="current-password" placeholder="Enter your password">
          </span>
        </label>
        <button class="btn primary login-submit" type="submit">Sign in
          <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h16m-6-6 6 6-6 6"/></svg>
        </button>
      </form>
      <div class="login-divider" aria-hidden="true">or</div>
      <p class="hint">Need an account? Contact the <strong>SK Chairperson</strong>.</p>
    </div>
  </section>
</main>
@endsection
