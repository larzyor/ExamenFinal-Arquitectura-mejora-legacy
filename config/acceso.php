<?php

return [
    // El proveedor de autenticación debe exponer este atributo en el usuario autenticado.
    'campo_rol' => 'categoria',

    // Patrones de nombres de rutas autorizados para cada rol.
    'roles' => [
        'ADMIN' => [
            'estado',
            'estado.json',
            'cuentas.*',
            'registros.*',
            'almacen.*',
            'salidas.*',
            'entradas.*',
            'movimientos.*',
            'ajuste.*',
            'traslados.*',
            'almacenes.*',
            'productos.buscar',
        ],
        'ALMACEN' => [
            'ajuste.*',
            'traslados.*',
            'almacenes.*',
            'productos.buscar',
        ],
    ],

    // Una sola definición alimenta el menú y las tarjetas de inicio.
    'menu' => [
        [
            'texto' => 'Estado',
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
            'texto' => 'Registros',
            'ruta' => 'registros.index',
            'activo' => 'registros.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-journal-text',
            'detalle' => 'Consulta los movimientos registrados.',
        ],
        [
            'texto' => 'Salidas',
            'ruta' => 'salidas.create',
            'activo' => 'salidas.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-box-arrow-out-right',
            'detalle' => 'Registra salidas de inventario con número de documento.',
        ],
        [
            'texto' => 'Entradas',
            'ruta' => 'entradas.create',
            'activo' => 'entradas.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-box-arrow-in-down',
            'detalle' => 'Registra entradas de inventario con número de documento.',
        ],
        [
            'texto' => 'Movimiento rápido',
            'ruta' => 'almacen.create',
            'activo' => 'almacen.*',
            'roles' => ['ADMIN'],
            'icono' => 'bi-arrow-left-right',
            'detalle' => 'Registra una salida o sobrante sin número de documento.',
        ],
        [
            'texto' => 'Traslados',
            'ruta' => 'traslados.create',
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
