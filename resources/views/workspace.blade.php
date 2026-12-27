@extends('layouts.app')

@section('content')
<div id="app"><div class="loading-panel"><strong>SK Nexus</strong><p>Loading your workspace…</p></div></div>
<div id="modal-root"></div>
<div id="toast" role="status" aria-live="polite"></div>
<form id="logout-form" method="POST" action="{{ route('logout') }}" hidden>@csrf</form>
@endsection

@section('scripts')
<script src="{{ asset('js/core.js') }}" defer></script>
<script src="{{ asset('js/views.js') }}" defer></script>
<script src="{{ asset('js/forms.js') }}" defer></script>
<script src="{{ asset('js/export.js') }}" defer></script>
<script src="{{ asset('js/app.js') }}" defer></script>
@endsection
