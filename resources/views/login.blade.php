@extends('layouts.app')
@section('content')
<section class="panel narrow">
    <h1>Acceso al equipo</h1>
    <p>Escribe tu nombre para entrar. Cada nombre tiene su propio tablero: si es nuevo, empezarás con 3 tareas de ejemplo.</p>
    <form method="post" action="{{ route('login.store') }}">
        @csrf
        <label>Nombre
            <input name="name" required minlength="3" maxlength="60" autofocus autocomplete="off" value="{{ old('name') }}">
        </label>
        @error('name')<small class="error" role="alert">{{ $message }}</small>@enderror
        <button class="primary">Entrar</button>
    </form>
</section>
@endsection
