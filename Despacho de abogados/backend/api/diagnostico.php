<?php
/**
 * SCRIPT DE DIAGNÓSTICO - Verifica todo el sistema de compras
 * URL: http://localhost/.../backend/api/diagnostico.php
 */

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once __DIR__ . '/config/conexion.php';
require_once __DIR__ . '/config/JwtHandler.php';
require_once __DIR__ . '/models/VentasModel.php';

$response = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => 'OK',
    'checks' => []
];

// Check 1: Conexión a BD
$response['checks']['conexion_bd'] = [
    'nombre' => 'Conexión a Base de Datos',
    'estado' => $conn ? '✓ OK' : '✗ FALLO',
    'detalles' => $conn ? 'Conectado' : 'No hay conexión'
];

if ($conn) {
    // Check 2: Tablas existen
    $tablas_necesarias = ['usuarios', 'ventas', 'productos', 'abogados'];
    $tablas_result = [];
    
    foreach ($tablas_necesarias as $tabla) {
        $check = $conn->query("SHOW TABLES LIKE '$tabla'");
        $existe = $check->num_rows > 0;
        $tablas_result[$tabla] = $existe ? '✓' : '✗';
    }
    
    $response['checks']['tablas'] = [
        'nombre' => 'Tablas de BD',
        'estado' => in_array(false, array_values($tablas_result)) ? '✗ FALTA' : '✓ OK',
        'detalles' => $tablas_result
    ];
    
    // Check 3: Stored Procedure existe
    $sp_check = $conn->query("SHOW PROCEDURE STATUS WHERE name='sp_cancelar_venta'");
    $sp_existe = $sp_check->num_rows > 0;
    
    $response['checks']['sp_cancelar_venta'] = [
        'nombre' => 'Stored Procedure sp_cancelar_venta',
        'estado' => $sp_existe ? '✓ EXISTE' : '✗ NO EXISTE',
        'descripcion' => $sp_existe ? 'El SP está disponible para cancelar ventas' : 'CRÍTICO: El SP necesita ser creado'
    ];
    
    // Check 4: Contar ventas en BD
    $ventas_count = $conn->query("SELECT COUNT(*) as total FROM ventas");
    $ventas_total = $ventas_count->fetch_assoc()['total'];
    
    $response['checks']['ventas_total'] = [
        'nombre' => 'Ventas en Base de Datos',
        'estado' => $ventas_total > 0 ? '✓ OK' : '⚠ SIN VENTAS',
        'cantidad' => $ventas_total,
        'detalles' => $ventas_total > 0 ? "Hay $ventas_total venta(s) registrada(s)" : 'No hay ventas aún'
    ];
    
    // Check 5: Mostrar últimas ventas
    if ($ventas_total > 0) {
        $ultimas = $conn->query("
            SELECT v.id_venta, v.id_cliente, v.id_abogado, v.total, v.pagado, v.fecha,
                   u.nombre AS abogado, uc.nombre AS cliente
            FROM ventas v
            LEFT JOIN usuarios u ON v.id_abogado = u.id_usuario
            LEFT JOIN usuarios uc ON v.id_cliente = uc.id_usuario
            ORDER BY v.fecha DESC
            LIMIT 5
        ");
        
        $ventas_lista = [];
        while ($row = $ultimas->fetch_assoc()) {
            $ventas_lista[] = [
                'id_venta' => $row['id_venta'],
                'cliente' => $row['cliente'] ?? 'Desconocido',
                'id_cliente' => $row['id_cliente'],
                'abogado' => $row['abogado'] ?? 'Sin asignar',
                'total' => $row['total'],
                'pagado' => $row['pagado'] == 1 ? 'Sí' : 'No',
                'fecha' => $row['fecha']
            ];
        }
        
        $response['checks']['ultimas_ventas'] = [
            'nombre' => 'Últimas 5 Ventas',
            'estado' => '✓ OK',
            'ventas' => $ventas_lista
        ];
    }
    
    // Check 6: Ejemplo query getByCliente
    // Simulamos con el primer cliente que tenga ventas
    $cliente_check = $conn->query("
        SELECT DISTINCT v.id_cliente 
        FROM ventas v 
        LIMIT 1
    ");
    
    if ($cliente_check->num_rows > 0) {
        $cliente_row = $cliente_check->fetch_assoc();
        $id_cliente = $cliente_row['id_cliente'];
        
        $ventas_model = new VentasModel();
        $ventas_cliente = $ventas_model->getByCliente($id_cliente);
        
        $response['checks']['query_get_by_cliente'] = [
            'nombre' => 'Obtener ventas por cliente (getByCliente)',
            'estado' => count($ventas_cliente) > 0 ? '✓ OK' : '⚠ SIN DATOS',
            'id_cliente_test' => $id_cliente,
            'cantidad' => count($ventas_cliente),
            'datos' => count($ventas_cliente) > 0 ? array_slice($ventas_cliente, 0, 3) : []
        ];
    } else {
        $response['checks']['query_get_by_cliente'] = [
            'nombre' => 'Obtener ventas por cliente',
            'estado' => '⚠ SIN CLIENTES',
            'cantidad' => 0
        ];
    }
    
    // Check 7: Verificar estructura de tabla ventas
    $estructura = $conn->query("DESCRIBE ventas");
    $columnas = [];
    while ($row = $estructura->fetch_assoc()) {
        $columnas[] = $row['Field'];
    }
    
    $response['checks']['estructura_ventas'] = [
        'nombre' => 'Estructura tabla ventas',
        'estado' => '✓ OK',
        'columnas' => $columnas
    ];
    
} else {
    $response['status'] = 'ERROR';
    $response['error'] = 'No se pudo conectar a BD';
}

// Resumen final
$ok_count = 0;
$fail_count = 0;

foreach ($response['checks'] as $check) {
    if (strpos($check['estado'], '✓') === 0 || strpos($check['estado'], '⚠') === 0) {
        $ok_count++;
    } else {
        $fail_count++;
    }
}

$response['resumen'] = [
    'total_checks' => count($response['checks']),
    'ok' => $ok_count,
    'problemas' => $fail_count
];

http_response_code(200);
echo json_encode($response, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
?>
