@extends('layouts.app')
@section('content')
<div class="toolbar">
    <div><h1>Panel de tareas de {{ session('member_name') }}</h1><p>Organización de tu trabajo en el grupo.</p></div>
    <a class="button primary" href="{{ route('tasks.create') }}">Nueva tarea</a>
</div>

<form id="quickForm" class="panel quick" method="post" action="{{ route('tasks.store') }}">
    @csrf
    <input type="hidden" name="status" value="pending">
    <input name="title" required maxlength="120" placeholder="Alta rápida: escribe un título y pulsa Añadir" aria-label="Título de la tarea rápida">
    <select name="priority" aria-label="Prioridad de la tarea rápida">
        @foreach(config('teamtask.priorities') as $key => $label)
            <option value="{{ $key }}" @selected($key === 'medium')>{{ $label }}</option>
        @endforeach
    </select>
    <button class="primary">Añadir</button>
</form>

<form class="filters" method="get">
    <input name="q" placeholder="Buscar por título" aria-label="Buscar por título" value="{{ request('q') }}">
    <select name="status" aria-label="Filtrar por estado">
        <option value="">Todos los estados</option>
        @foreach(config('teamtask.statuses') as $key => $label)
            <option value="{{ $key }}" @selected(request('status') === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button>Filtrar</button>
    <button type="button" id="printBtn">Abrir vista de impresión</button>
</form>

<section id="taskList" class="grid" aria-label="Lista de tareas">
    @foreach($tasks as $task)
        @include('tasks._card', ['task' => $task])
    @endforeach
    <p id="empty" @if($tasks->isNotEmpty()) hidden @endif>No hay tareas que coincidan.</p>
</section>

<section class="panel">
    <h2>Estadísticas</h2>
    <button type="button" id="statsBtn" data-url="{{ route('tasks.stats') }}">Cargar matriz por estado y prioridad</button>
    <div id="stats" aria-live="polite"></div>
</section>
@endsection
