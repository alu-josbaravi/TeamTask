<article class="card{{ $task->isOverdue() ? ' overdue' : '' }}" data-id="{{ $task->id }}" data-status="{{ $task->status }}" data-title="{{ mb_strtolower($task->title) }}">
    <div>
        <span class="badge {{ $task->priority }}">{{ config('teamtask.priorities.'.$task->priority) }}</span>
        @if($task->isOverdue())<span class="badge late">Vencida</span>@endif
        <h2>{{ $task->title }}</h2>
    </div>
    <p>{{ $task->description ?: 'Sin descripción' }}</p>
    <ul>
        <li>
            <label class="inline">Estado
                <select class="statusSelect" data-url="{{ route('tasks.status', $task) }}" aria-label="Cambiar estado de {{ $task->title }}">
                    @foreach(config('teamtask.statuses') as $key => $label)
                        <option value="{{ $key }}" @selected($task->status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
        </li>
        <li>Responsable: {{ $task->assigned_to ?: 'Sin asignar' }}</li>
        <li>Fecha: {{ $task->due_date?->format('d/m/Y') ?: 'Sin fecha' }}</li>
    </ul>
    <div class="actions">
        <a href="{{ route('tasks.edit', $task) }}">Editar</a>
        <button type="button" class="deleteBtn" data-url="{{ route('tasks.destroy', $task) }}">Eliminar</button>
    </div>
</article>
