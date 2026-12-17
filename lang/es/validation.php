<?php

/*
| Mensajes en español de las reglas que usa la aplicación.
| Los mensajes propios de cada formulario están en su controlador y tienen prioridad.
*/
return [

    'after_or_equal' => 'El campo :attribute debe ser una fecha igual o posterior a :date.',
    'array' => 'El campo :attribute debe ser una lista.',
    'before_or_equal' => 'El campo :attribute debe ser una fecha igual o anterior a :date.',
    'date_format' => 'El campo :attribute debe tener el formato :format.',
    'decimal' => 'El campo :attribute debe tener :decimal decimales.',
    'different' => 'Los campos :attribute y :other deben ser distintos.',
    'enum' => 'El valor elegido en :attribute no es válido.',
    'gt' => [
        'array' => 'El campo :attribute debe tener más de :value elementos.',
        'numeric' => 'El campo :attribute debe ser mayor que :value.',
        'string' => 'El campo :attribute debe tener más de :value caracteres.',
    ],
    'in' => 'El valor elegido en :attribute no es válido.',
    'integer' => 'El campo :attribute debe ser un número entero.',
    'max' => [
        'array' => 'El campo :attribute no debe tener más de :max elementos.',
        'numeric' => 'El campo :attribute no debe ser mayor que :max.',
        'string' => 'El campo :attribute no debe tener más de :max caracteres.',
    ],
    'min' => [
        'array' => 'El campo :attribute debe tener al menos :min elementos.',
        'numeric' => 'El campo :attribute debe ser como mínimo :min.',
        'string' => 'El campo :attribute debe tener al menos :min caracteres.',
    ],
    'numeric' => 'El campo :attribute debe ser un número.',
    'regex' => 'El formato del campo :attribute no es válido.',
    'required' => 'El campo :attribute es obligatorio.',
    'string' => 'El campo :attribute debe ser un texto.',
    'uuid' => 'El campo :attribute debe ser un UUID válido.',

    'custom' => [
        'fecha' => ['date_format' => 'El campo fecha debe tener el formato AAAA-MM-DD.'],
        'desde' => ['date_format' => 'El campo desde debe tener el formato AAAA-MM-DD.'],
        'hasta' => ['date_format' => 'El campo hasta debe tener el formato AAAA-MM-DD.'],
    ],

    // Nombres que ve el usuario en lugar del nombre técnico del campo.
    'attributes' => [
        'almacen' => 'almacén',
        'documento' => 'Nº de documento',
        'envio' => 'envío',
        'items' => 'productos',
        'items.*.cantidad' => 'cantidad',
        'items.*.producto' => 'producto',
        'numop' => 'documento',
        'q' => 'búsqueda',
        'sesion' => 'tipo de sesión',
        'texto' => 'texto libre',
    ],

];
