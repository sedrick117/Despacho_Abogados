<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true);

AuthMiddleware::requireAuthUserId();

if ($method === 'GET') {
    if (isset($_GET['venta_id'])) {
        generarTicket($_GET['venta_id']);
    } else if (isset($_GET['listar'])) {
        listarTickets();
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'Parámetro no válido']);
    }
} else if ($method === 'POST') {
    if (isset($_GET['action']) && $_GET['action'] === 'generar') {
        $venta_id = $data['venta_id'] ?? 0;
        if ($venta_id > 0) {
            generarTicket($venta_id);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'ID de venta requerido']);
        }
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}

function generarTicket($venta_id) {
    global $conexion;
    
    try {
        // Obtener datos completos de la venta
        $stmt = $conexion->prepare("
            SELECT 
                v.id_venta as venta_id,
                v.total,
                v.fecha as fecha_venta,
                v.estatus,
                v.pagado,
                u.nombre as cliente_nombre,
                u.email as cliente_email,
                u.telefono as cliente_telefono,
                a.nombre as abogado_nombre,
                ab.especialidad as abogado_especialidad
            FROM ventas v
            LEFT JOIN usuarios u ON v.id_cliente = u.id_usuario
            LEFT JOIN abogados ab ON v.id_abogado = ab.id_abogado
            LEFT JOIN usuarios a ON ab.id_abogado = a.id_usuario
            WHERE v.id_venta = ?
        ");
        $stmt->bind_param("i", $venta_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $venta = $result->fetch_assoc();
        
        if (!$venta) {
            http_response_code(404);
            echo json_encode(['error' => 'Venta no encontrada']);
            return;
        }
        
        // Obtener detalles de la venta
        $stmt = $conexion->prepare("
            SELECT 
                vdp.id_producto,
                vdp.cantidad,
                vdp.precio_unitario,
                p.nombre as producto_nombre,
                p.descripcion as producto_descripcion,
                p.categoria as producto_categoria
            FROM venta_detalle_producto vdp
            LEFT JOIN productos p ON vdp.id_producto = p.id_producto
            WHERE vdp.id_venta = ?
            ORDER BY vdp.id_producto
        ");
        $stmt->bind_param("i", $venta_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $detalles = [];
        while ($row = $result->fetch_assoc()) {
            $detalles[] = $row;
        }
        
        // Calcular subtotal
        $subtotal = 0;
        foreach ($detalles as $detalle) {
            $subtotal += $detalle['cantidad'] * $detalle['precio_unitario'];
        }
        
        // Generar número de ticket único
        $ticket_numero = 'TK-' . str_pad($venta_id, 6, '0', STR_PAD_LEFT) . '-' . date('Ymd');
        
        // Crear estructura del ticket
        $ticket = [
            'ticket' => [
                'numero' => $ticket_numero,
                'fecha_emision' => date('Y-m-d H:i:s'),
                'tipo' => 'VENTA',
                'venta' => [
                    'id' => $venta['venta_id'],
                    'folio' => $venta['venta_id'],
                    'fecha' => $venta['fecha_venta'],
                    'estatus' => $venta['estatus'],
                    'pagado' => $venta['pagado'] ? 'Sí' : 'No'
                ],
                'cliente' => [
                    'nombre' => $venta['cliente_nombre'] ?: 'N/A',
                    'email' => $venta['cliente_email'] ?: 'N/A',
                    'telefono' => $venta['cliente_telefono'] ?: 'N/A'
                ],
                'abogado' => [
                    'nombre' => $venta['abogado_nombre'] ?: 'N/A',
                    'especialidad' => $venta['abogado_especialidad'] ?: 'N/A'
                ],
                'detalles' => array_map(function($detalle) {
                    return [
                        'id_producto' => intval($detalle['id_producto']),
                        'producto' => $detalle['producto_nombre'],
                        'descripcion' => $detalle['producto_descripcion'] ?: '',
                        'categoria' => $detalle['producto_categoria'] ?: '',
                        'cantidad' => $detalle['cantidad'],
                        'precio_unitario' => floatval($detalle['precio_unitario']),
                        'subtotal' => $detalle['cantidad'] * floatval($detalle['precio_unitario'])
                    ];
                }, $detalles),
                'totales' => [
                    'subtotal' => $subtotal,
                    'impuestos' => 0.00,
                    'total' => floatval($venta['total'])
                ],
                'empresa' => [
                    'nombre' => 'Despacho de Abogados',
                    'direccion' => 'Dirección del Despacho',
                    'telefono' => 'Teléfono del Despacho',
                    'email' => 'contacto@despacho.com'
                ]
            ]
        ];
        
        // Generar HTML para impresión
        $html_ticket = generarHTMLTicket($ticket);
        
        echo json_encode([
            'success' => true,
            'ticket' => $ticket,
            'html' => $html_ticket,
            'message' => 'Ticket generado exitosamente'
        ]);
        
    } catch (Exception $e) {
        error_log('Error al generar ticket: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error al generar ticket: ' . $e->getMessage()]);
    }
}

function listarTickets() {
    global $conexion;
    
    try {
        $result = $conexion->query("
            SELECT 
                v.id_venta,
                v.total,
                v.fecha,
                v.estatus,
                v.pagado,
                u.nombre as cliente_nombre,
                a.nombre as abogado_nombre
            FROM ventas v
            LEFT JOIN usuarios u ON v.id_cliente = u.id_usuario
            LEFT JOIN abogados ab ON v.id_abogado = ab.id_abogado
            LEFT JOIN usuarios a ON ab.id_abogado = a.id_usuario
            ORDER BY v.fecha DESC
            LIMIT 50
        ");
        
        $ventas = [];
        while ($row = $result->fetch_assoc()) {
            $ventas[] = $row;
        }
        
        echo json_encode([
            'success' => true,
            'tickets' => array_map(function($venta) {
                return [
                    'venta_id' => $venta['id_venta'],
                    'ticket_numero' => 'TK-' . str_pad($venta['id_venta'], 6, '0', STR_PAD_LEFT) . '-' . date('Ymd', strtotime($venta['fecha'])),
                    'folio' => $venta['id_venta'],
                    'cliente' => $venta['cliente_nombre'],
                    'abogado' => $venta['abogado_nombre'],
                    'total' => floatval($venta['total']),
                    'fecha' => $venta['fecha'],
                    'estatus' => $venta['estatus'],
                    'pagado' => $venta['pagado']
                ];
            }, $ventas)
        ]);
        
    } catch (Exception $e) {
        error_log('Error al listar tickets: ' . $e->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Error al listar tickets: ' . $e->getMessage()]);
    }
}

function generarHTMLTicket($ticket) {
    $t = $ticket['ticket'];
    $detalles_html = '';
    
    foreach ($t['detalles'] as $detalle) {
        $detalles_html .= "
            <tr>
                <td>{$detalle['producto']}</td>
                <td style='text-align: center;'>{$detalle['cantidad']}</td>
                <td style='text-align: right;'>\$" . number_format($detalle['precio_unitario'], 2) . "</td>
                <td style='text-align: right;'>\$" . number_format($detalle['subtotal'], 2) . "</td>
            </tr>
        ";
    }
    
    return "
    <!DOCTYPE html>
    <html>
    <head>
        <meta charset='UTF-8'>
        <title>Ticket - {$t['numero']}</title>
        <style>
            body { 
                font-family: 'Courier New', monospace; 
                margin: 0; 
                padding: 20px; 
                background: white;
                width: 300px;
                margin: 0 auto;
            }
            .ticket-header {
                text-align: center;
                border-bottom: 2px dashed #000;
                padding-bottom: 10px;
                margin-bottom: 10px;
            }
            .ticket-header h1 {
                margin: 0;
                font-size: 18px;
                font-weight: bold;
            }
            .ticket-info {
                margin-bottom: 15px;
            }
            .ticket-info p {
                margin: 5px 0;
                font-size: 12px;
            }
            .ticket-table {
                width: 100%;
                border-collapse: collapse;
                margin-bottom: 15px;
            }
            .ticket-table th,
            .ticket-table td {
                padding: 5px;
                font-size: 11px;
                border-bottom: 1px dotted #ccc;
            }
            .ticket-table th {
                text-align: left;
                font-weight: bold;
                background: #f5f5f5;
            }
            .ticket-totals {
                border-top: 2px dashed #000;
                padding-top: 10px;
                margin-top: 10px;
            }
            .ticket-totals p {
                margin: 5px 0;
                font-size: 12px;
                text-align: right;
            }
            .ticket-totals .total {
                font-weight: bold;
                font-size: 14px;
                border-top: 1px solid #000;
                padding-top: 5px;
            }
            .ticket-footer {
                text-align: center;
                margin-top: 20px;
                padding-top: 10px;
                border-top: 2px dashed #000;
                font-size: 10px;
            }
            @media print {
                body { margin: 0; padding: 10px; }
                .no-print { display: none; }
            }
        </style>
    </head>
    <body>
        <div class='ticket-header'>
            <h1>{$t['empresa']['nombre']}</h1>
            <p>{$t['empresa']['direccion']}</p>
            <p>Tel: {$t['empresa']['telefono']}</p>
            <p>{$t['empresa']['email']}</p>
        </div>
        
        <div class='ticket-info'>
            <p><strong>TICKET: {$t['numero']}</strong></p>
            <p><strong>Fecha:</strong> {$t['fecha_emision']}</p>
            <p><strong>Tipo:</strong> {$t['tipo']}</p>
            <p><strong>Venta #:</strong> {$t['venta']['folio']}</p>
        </div>
        
        <div class='ticket-info'>
            <p><strong>Cliente:</strong> {$t['cliente']['nombre']}</p>
            <p><strong>Email:</strong> {$t['cliente']['email']}</p>
            <p><strong>Tel:</strong> {$t['cliente']['telefono']}</p>
        </div>
        
        <div class='ticket-info'>
            <p><strong>Abogado:</strong> {$t['abogado']['nombre']}</p>
            <p><strong>Especialidad:</strong> {$t['abogado']['especialidad']}</p>
        </div>
        
        <table class='ticket-table'>
            <thead>
                <tr>
                    <th>Concepto</th>
                    <th style='text-align: center;'>Cant</th>
                    <th style='text-align: right;'>P.U.</th>
                    <th style='text-align: right;'>Importe</th>
                </tr>
            </thead>
            <tbody>
                {$detalles_html}
            </tbody>
        </table>
        
        <div class='ticket-totals'>
            <p><strong>Subtotal:</strong> \$" . number_format($t['totales']['subtotal'], 2) . "</p>
            <p><strong>Impuestos:</strong> \$" . number_format($t['totales']['impuestos'], 2) . "</p>
            <p class='total'><strong>TOTAL:</strong> \$" . number_format($t['totales']['total'], 2) . "</p>
            <p><strong>Pagado:</strong> {$t['venta']['pagado']}</p>
            <p><strong>Estatus:</strong> {$t['venta']['estatus']}</p>
        </div>
        
        <div class='ticket-footer'>
            <p>¡Gracias por su confianza!</p>
            <p>Este documento no es un comprobante fiscal</p>
            <p>Para facturar solicite su CFDI</p>
        </div>
        
        <div class='no-print' style='text-align: center; margin-top: 20px;'>
            <button onclick='window.print()' style='padding: 10px 20px; font-size: 14px; cursor: pointer;'>
                🖨️ Imprimir Ticket
            </button>
        </div>
    </body>
    </html>
    ";
}
?>
