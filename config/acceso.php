<?php

return [
    // El proveedor de autenticación debe exponer este atributo en el usuario autenticado.
    'campo_rol' => 'rol',

    // Patrones de nombres de rutas autorizados para cada rol.
    'roles' => [
        'ADMIN' => [
            'estado',
            'estado.json',
            'cuentas.*',
            'registros.*',
            'almacen.*',
            'ajuste.*',
            'traslados.*',
            'almacenes.*',
        ],
        'ALMACEN' => [
            'ajuste.*',
            'traslados.*',
            'almacenes.*',
        ],
    ],

    // Una sola definición alimenta el menú y las tarjetas de inicio.
    'menu' => [
        [
            'texto' => 'Inicio',
            'ruta' => 'estado',
            'activo' => 'estado',
            'roles' => ['ADMIN'],
            'icono' => 'bi-house-door',
            'detalle' => 'Consulta el estado general del sistema.',
        ],
        [
            'texto' => 'Cuentas',
            'ruta' => 'cuentas.index',
            'activo' => 'cuentas.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-people',
            'detalle' => 'Administra las cuentas del sistema.',
        ],
        [
            'texto' => 'Entradas/Salidas',
            'ruta' => 'registros.index',
            'activo' => 'registros.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-arrow-left-right',
            'detalle' => 'Consulta los movimientos de inventario.',
        ],
        [
            'texto' => 'Nuevo movimiento',
            'ruta' => 'almacen.create',
            'activo' => 'almacen.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-box-arrow-in-down',
            'detalle' => 'Registra una entrada o salida de almacén.',
        ],
        [
            'texto' => 'Traslados',
            'ruta' => 'traslados.index',
            'activo' => 'traslados.*',
            'roles' => ['ADMIN', 'ALMACEN'],
            'icono' => 'bi-truck',
            'detalle' => 'Gestiona traslados entre almacenes.',
        ],
        [
            'texto' => 'Ajuste de stock',
            'ruta' => 'ajuste.index',
            'activo' => 'ajuste.*',
            'roles' => ['ADMIN', 'ALMACEN'],
            'icono' => 'bi-sliders',
            'detalle' => 'Actualiza las cantidades de inventario.',
        ],
        [
            'texto' => 'Almacenes',
            'ruta' => 'almacenes.index',
            'activo' => 'almacenes.*',
            'roles' => ['ADMIN', 'ALMACEN'],
            'icono' => 'bi-building',
            'detalle' => 'Consulta los almacenes disponibles.',
        ],
    ],
];
