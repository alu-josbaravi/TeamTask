@extends('layouts.app')
@section('content')<section class="panel"><h1>{{ $task->exists ? 'Editar tarea' : 'Nueva tarea' }}</h1>
<form method="post" action="{{ $task->exists ? route('tasks.update',$task) : route('tasks.store') }}">@csrf @if($task->exists)@method('PATCH')@endif
<label>Título<input name="title" required maxlength="120" value="{{ old('title',$task->title) }}"></label>
<label>Descripción<textarea name="description" maxlength="1000">{{ old('description',$task->description) }}</textarea></label>
<div class="two"><label>Estado<select name="status">@foreach(config('teamtask.statuses') as $k=>$v)<option value="{{ $k }}" @selected(old('status',$task->status ?: 'pending')===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Prioridad<select name="priority">@foreach(config('teamtask.priorities') as $k=>$v)<option value="{{ $k }}" @selected(old('priority',$task->priority ?: 'medium')===$k)>{{ $v }}</option>@endforeach</select></label></div>
<div class="two"><label>Responsable<input name="assigned_to" value="{{ old('assigned_to',$task->assigned_to) }}"></label><label>Fecha límite<input type="date" name="due_date" value="{{ old('due_date',$task->due_date?->format('Y-m-d')) }}"></label></div>
@if($errors->any())<div class="error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<button class="primary">Guardar</button> <a class="button" href="{{ route('tasks.index') }}">Cancelar</a></form></section>@endsection
