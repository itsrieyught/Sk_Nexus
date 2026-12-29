@extends('layouts.app')

@section('content')
<div id="app"><div class="loading-panel"><strong>SK Nexus</strong><p>Loading your workspace…</p></div></div>
<div id="modal-root"></div>
<div id="toast" role="status" aria-live="polite"></div>
<form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
@endsection

@section('scripts')
<script src="{{ asset('js/core.js') }}?v={{ filemtime(public_path('js/core.js')) }}" defer></script>
<script src="{{ asset('js/views.js') }}?v={{ filemtime(public_path('js/views.js')) }}" defer></script>
<script src="{{ asset('js/forms.js') }}?v={{ filemtime(public_path('js/forms.js')) }}" defer></script>
<script src="{{ asset('js/viewer.js') }}?v={{ filemtime(public_path('js/viewer.js')) }}" defer></script>
<script src="{{ asset('js/export.js') }}?v={{ filemtime(public_path('js/export.js')) }}" defer></script>
<script src="{{ asset('js/app.js') }}?v={{ filemtime(public_path('js/app.js')) }}" defer></script>
@endsection
