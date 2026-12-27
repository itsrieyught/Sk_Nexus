<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#16483f">
  <title>@yield('title', 'SK Nexus | Barangay Ong Yiu')</title>
  <link rel="stylesheet" href="{{ asset('css/app.css') }}">
  <link rel="stylesheet" href="{{ asset('css/modern.css') }}">
</head>
<body>
  @yield('content')
  @yield('scripts')
</body>
</html>
