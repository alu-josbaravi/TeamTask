<?php
return [
    'statuses' => ['pending' => 'Pendiente', 'doing' => 'En curso', 'done' => 'Terminada'],
    'priorities' => ['low' => 'Baja', 'medium' => 'Media', 'high' => 'Alta'],
    'app_name' => env('APP_NAME', 'TeamTask'),

    // Mensajes de validación en español (se pasan a $request->validate()).
    'validation' => [
        'messages' => [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe ser texto.',
            'min' => 'El campo :attribute debe tener al menos :min caracteres.',
            'max' => 'El campo :attribute no puede superar los :max caracteres.',
            'in' => 'El valor elegido para :attribute no es válido.',
            'date' => 'El campo :attribute no es una fecha válida.',
        ],
        'attributes' => [
            'title' => 'título',
            'description' => 'descripción',
            'status' => 'estado',
            'priority' => 'prioridad',
            'assigned_to' => 'responsable',
            'due_date' => 'fecha límite',
            'name' => 'nombre',
        ],
    ],
];
