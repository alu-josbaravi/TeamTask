<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>{{ config('teamtask.app_name') }}</title>
<link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header>
    <a href="{{ route('tasks.index') }}"><strong>TeamTask</strong></a>
    @if(session('member_name'))
        <span>Hola, {{ session('member_name') }}</span>
        <form action="{{ route('logout') }}" method="post">@csrf<button>Salir</button></form>
    @endif
</header>
<main id="contenido">
    @if(session('ok'))<p class="notice" role="status">{{ session('ok') }}</p>@endif
    @if(session('error'))<p class="error" role="alert">{{ session('error') }}</p>@endif
    @yield('content')
</main>
<div id="toast" class="toast" role="status" aria-live="polite"></div>
<script src="{{ asset('js/app.js') }}" defer></script>
</body>
</html>
