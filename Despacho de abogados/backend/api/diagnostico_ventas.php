<?php
header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/conexion.php';

try {
    $db = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    $db->set_charset(DB_ENCODE);

    if ($db->connect_error) {
        die(json_encode(['error' => 'Conexión fallida', 'details' => $db->connect_error]));
    }

    // ========== ESTADÍSTICAS GENERALES ==========
    $stats = $db->query("
        SELECT
            COUNT(*) as total_ventas,
            COUNT(CASE WHEN estatus = 'CREADA' THEN 1 END) as ventas_creadas,
            COUNT(CASE WHEN estatus = 'PROCESADA' THEN 1 END) as ventas_procesadas,
            COUNT(CASE WHEN estatus = 'CANCELADA' THEN 1 END) as ventas_canceladas,
            COUNT(CASE WHEN pagado = 1 THEN 1 END) as ventas_pagadas,
            COUNT(CASE WHEN pagado = 0 THEN 1 END) as ventas_pendientes
        FROM ventas
    ")->fetch_assoc();

    // ========== ÚLTIMAS VENTAS CON DETALLES ==========
    $result = $db->query("
        SELECT
            v.id_venta,
            v.id_cliente,
            v.id_abogado,
            v.total,
            v.pagado,
            v.estatus,
            v.fecha,
            u_cliente.nombre as nombre_cliente,
            u_abogado.nombre as nombre_abogado,
            COUNT(vdp.id_detalle) as total_items
        FROM ventas v
        LEFT JOIN usuarios u_cliente ON v.id_cliente = u_cliente.id_usuario
        LEFT JOIN usuarios u_abogado ON v.id_abogado = u_abogado.id_usuario
        LEFT JOIN venta_detalle_producto vdp ON v.id_venta = vdp.id_venta
        GROUP BY v.id_venta
        ORDER BY v.id_venta DESC
        LIMIT 10
    ");

    if (!$result) {
        die(json_encode(['error' => 'Query failed', 'details' => $db->error]));
    }

    $ventas = $result->fetch_all(MYSQLI_ASSOC);

    // ========== VERIFICAR INTEGRIDAD ==========
    $integrity = [];

    // Ventas sin cliente válido
    $integrity['ventas_sin_cliente'] = $db->query("
        SELECT COUNT(*) as count FROM ventas v
        WHERE v.id_cliente NOT IN (SELECT id_usuario FROM usuarios)
    ")->fetch_assoc()['count'];

    // Ventas sin abogado válido
    $integrity['ventas_sin_abogado'] = $db->query("
        SELECT COUNT(*) as count FROM ventas v
        WHERE v.id_abogado NOT IN (SELECT id_usuario FROM usuarios)
    ")->fetch_assoc()['count'];

    // Ventas sin detalles
    $integrity['ventas_sin_detalles'] = $db->query("
        SELECT COUNT(*) as count FROM ventas v
        WHERE v.id_venta NOT IN (SELECT DISTINCT id_venta FROM venta_detalle_producto)
    ")->fetch_assoc()['count'];

    // ========== VERIFICAR TABLA CARRITOS ==========
    $carritos = $db->query("
        SELECT COUNT(*) as total_carritos FROM carritos
    ")->fetch_assoc()['total_carritos'];

    echo json_encode([
        'success' => true,
        'estadisticas' => $stats,
        'ultimas_ventas' => array_map(function($venta) {
            return [
                'id_venta' => $venta['id_venta'],
                'cliente' => $venta['nombre_cliente'] . ' (ID: ' . $venta['id_cliente'] . ')',
                'abogado' => $venta['nombre_abogado'] . ' (ID: ' . $venta['id_abogado'] . ')',
                'total' => $venta['total'],
                'pagado' => $venta['pagado'] ? 'Sí' : 'No',
                'estatus' => $venta['estatus'],
                'items' => $venta['total_items'],
                'fecha' => $venta['fecha']
            ];
        }, $ventas),
        'integridad' => [
            'ventas_sin_cliente' => $integrity['ventas_sin_cliente'] . ' ⚠️',
            'ventas_sin_abogado' => $integrity['ventas_sin_abogado'] . ' ⚠️',
            'ventas_sin_detalles' => $integrity['ventas_sin_detalles'] . ' ⚠️',
        ],
        'carritos_activos' => $carritos,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Exception',
        'message' => $e->getMessage()
    ]);
}
?>
