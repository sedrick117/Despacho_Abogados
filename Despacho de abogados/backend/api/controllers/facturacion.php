<?php
ini_set('display_errors', '0');
ini_set('html_errors', '0');
ob_start();

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../../config/facturama.php';
require_once __DIR__ . '/../lib/DiagnosticLogger.php';

if (empty($_SERVER['REQUEST_ID'])) {
    $_SERVER['REQUEST_ID'] = $_SERVER['HTTP_X_REQUEST_ID'] ?? ('req_' . bin2hex(random_bytes(6)) . '_' . time());
}
header('X-Request-ID: ' . $_SERVER['REQUEST_ID']);

DiagnosticLogger::boot('controllers/facturacion.php');
DiagnosticLogger::logRequestStart();

function respond(int $status, array $payload): void {
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    DiagnosticLogger::logHttpResult($status, 'Facturacion response', [
        'payload_keys' => array_keys($payload),
        'payload_error' => isset($payload['error']) ? (string)$payload['error'] : '',
        'review_files' => ['backend/api/controllers/facturacion.php']
    ]);
    http_response_code($status);
    echo json_encode($payload);
    exit;
}

function getBody(): array {
    $body = json_decode(file_get_contents('php://input'), true);
    return is_array($body) ? $body : [];
}

function getClienteFacturacionIdColumn(mysqli $conexion): string {
    $result = $conexion->query("SHOW COLUMNS FROM clientes_facturacion LIKE 'id_facturacion'");
    if ($result && $result->num_rows > 0) {
        return 'id_facturacion';
    }
    return 'id';
}

function getFacturaById(mysqli $conexion, int $idFactura): ?array {
    $clienteIdCol = getClienteFacturacionIdColumn($conexion);
    $stmt = $conexion->prepare(
        'SELECT f.id_factura AS factura_id, f.id_venta AS venta_id, f.folio, f.uuid, f.serie, f.estado,
                f.subtotal, f.impuestos, f.total, f.metodo_pago, f.forma_pago, f.uso_cfdi,
                f.xml_path, f.pdf_path, f.fecha_emision, f.fecha_timbrado,
                cf.rfc, cf.razon_social, cf.correo
         FROM facturas f
         INNER JOIN clientes_facturacion cf ON cf.' . $clienteIdCol . ' = f.id_cliente_facturacion
         WHERE f.id_factura = ? LIMIT 1'
    );
    $stmt->bind_param('i', $idFactura);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    return $row ?: null;
}

function getFacturaDetalles(mysqli $conexion, int $idFactura): array {
    $stmt = $conexion->prepare(
        'SELECT id_factura_detalle, id_producto AS producto_id, descripcion, cantidad, precio_unitario, importe
         FROM factura_detalles
         WHERE id_factura = ?
         ORDER BY id_factura_detalle ASC'
    );
    $stmt->bind_param('i', $idFactura);
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows ?: [];
}

try {
    global $conexion;
    $clienteIdCol = getClienteFacturacionIdColumn($conexion);
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    $action = $_GET['action'] ?? null;

    $auth = AuthMiddleware::requireAuth();
    $idUsuarioAuth = (int)($auth['payload']['id_usuario'] ?? 0);

    if ($idUsuarioAuth <= 0) {
        respond(401, ['success' => false, 'error' => 'Usuario no autenticado']);
    }

    if ($method === 'GET') {
        if (isset($_GET['usuario'])) {
            $usuario = (int)$_GET['usuario'];
            if ($usuario !== $idUsuarioAuth) {
                respond(403, ['success' => false, 'error' => 'No autorizado']);
            }

            $stmt = $conexion->prepare('SELECT * FROM clientes_facturacion WHERE id_usuario = ? LIMIT 1');
            $stmt->bind_param('i', $idUsuarioAuth);
            $stmt->execute();
            $data = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$data) {
                respond(404, ['success' => false, 'error' => 'Datos de facturación no encontrados']);
            }

            respond(200, ['success' => true, 'data' => $data]);
        }

        $stmt = $conexion->prepare('SELECT *, ' . $clienteIdCol . ' AS id_facturacion_resolved FROM clientes_facturacion WHERE id_usuario = ? ORDER BY ' . $clienteIdCol . ' DESC');
        $stmt->bind_param('i', $idUsuarioAuth);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        respond(200, ['success' => true, 'data' => $rows]);
    }

    if ($method === 'POST' && $action === 'registrar_cliente_facturacion') {
        $data = getBody();

        $rfc = strtoupper(trim((string)($data['rfc'] ?? '')));
        $razonSocial = trim((string)($data['razon_social'] ?? ''));

        if ($rfc === '' || $razonSocial === '') {
            respond(400, ['success' => false, 'error' => 'RFC y Razón Social son requeridos']);
        }

        $stmt = $conexion->prepare('SELECT ' . $clienteIdCol . ' AS id_facturacion FROM clientes_facturacion WHERE id_usuario = ? LIMIT 1');
        $stmt->bind_param('i', $idUsuarioAuth);
        $stmt->execute();
        $existente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        $correo = trim((string)($data['correo'] ?? ''));
        $telefono = trim((string)($data['telefono'] ?? ''));
        $calle = trim((string)($data['calle'] ?? ''));
        $numeroExt = trim((string)($data['numero_ext'] ?? ''));
        $numeroInt = trim((string)($data['numero_int'] ?? ''));
        $colonia = trim((string)($data['colonia'] ?? ''));
        $municipio = trim((string)($data['municipio'] ?? ''));
        $estado = trim((string)($data['estado'] ?? ''));
        $pais = trim((string)($data['pais'] ?? 'México'));
        $cp = trim((string)($data['cp'] ?? ''));
        $regimen = trim((string)($data['regimen'] ?? ''));
        $usoCfdi = trim((string)($data['uso_cfdi'] ?? 'G03'));

        if ($cp === '' || !preg_match('/^\d{5}$/', $cp)) {
            respond(400, ['success' => false, 'error' => 'Código postal inválido. Debe tener 5 dígitos numéricos']);
        }

        if ($existente) {
            $idFacturacion = (int)$existente['id_facturacion'];
            $stmt = $conexion->prepare(
                'UPDATE clientes_facturacion
                 SET rfc = ?, razon_social = ?, correo = ?, telefono = ?, calle = ?, numero_ext = ?, numero_int = ?,
                     colonia = ?, municipio = ?, estado = ?, pais = ?, cp = ?, regimen = ?, uso_cfdi = ?, updated_at = NOW()
                  WHERE ' . $clienteIdCol . ' = ?'
            );
            $stmt->bind_param(
                'ssssssssssssssi',
                $rfc,
                $razonSocial,
                $correo,
                $telefono,
                $calle,
                $numeroExt,
                $numeroInt,
                $colonia,
                $municipio,
                $estado,
                $pais,
                $cp,
                $regimen,
                $usoCfdi,
                $idFacturacion
            );
            $stmt->execute();
            $stmt->close();
        } else {
            $stmt = $conexion->prepare(
                'INSERT INTO clientes_facturacion
                 (id_usuario, rfc, razon_social, correo, telefono, calle, numero_ext, numero_int, colonia, municipio, estado, pais, cp, regimen, uso_cfdi, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())'
            );
            $stmt->bind_param(
                'issssssssssssss',
                $idUsuarioAuth,
                $rfc,
                $razonSocial,
                $correo,
                $telefono,
                $calle,
                $numeroExt,
                $numeroInt,
                $colonia,
                $municipio,
                $estado,
                $pais,
                $cp,
                $regimen,
                $usoCfdi
            );
            $stmt->execute();
            $idFacturacion = (int)$stmt->insert_id;
            $stmt->close();
        }

        $stmt = $conexion->prepare('SELECT *, ' . $clienteIdCol . ' AS id_facturacion_resolved FROM clientes_facturacion WHERE ' . $clienteIdCol . ' = ? LIMIT 1');
        $stmt->bind_param('i', $idFacturacion);
        $stmt->execute();
        $cliente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (is_array($cliente) && !isset($cliente['id_facturacion']) && isset($cliente['id_facturacion_resolved'])) {
            $cliente['id_facturacion'] = $cliente['id_facturacion_resolved'];
        }

        respond(200, ['success' => true, 'cliente' => $cliente]);
    }

    if ($method === 'POST' && $action === 'generar_factura_venta') {
        $data = getBody();
        $ventaId = (int)($data['venta_id'] ?? 0);
        $clienteFacturacionId = (int)($data['cliente_facturacion_id'] ?? 0);

        if ($ventaId <= 0 || $clienteFacturacionId <= 0) {
            respond(400, ['success' => false, 'error' => 'Se requiere venta_id y cliente_facturacion_id']);
        }

        $conexion->begin_transaction();

        $stmt = $conexion->prepare('SELECT id_venta, id_cliente, total FROM ventas WHERE id_venta = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $ventaId);
        $stmt->execute();
        $venta = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$venta) {
            $conexion->rollback();
            respond(404, ['success' => false, 'error' => 'Venta no encontrada']);
        }

        if ((int)$venta['id_cliente'] !== $idUsuarioAuth) {
            $conexion->rollback();
            respond(403, ['success' => false, 'error' => 'No autorizado para facturar esta venta']);
        }

        $stmt = $conexion->prepare('SELECT * FROM clientes_facturacion WHERE ' . $clienteIdCol . ' = ? AND id_usuario = ? LIMIT 1');
        $stmt->bind_param('ii', $clienteFacturacionId, $idUsuarioAuth);
        $stmt->execute();
        $cliente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$cliente) {
            $conexion->rollback();
            respond(404, ['success' => false, 'error' => 'Cliente de facturación no encontrado']);
        }

        $stmt = $conexion->prepare('SELECT id_factura FROM facturas WHERE id_venta = ? LIMIT 1 FOR UPDATE');
        $stmt->bind_param('i', $ventaId);
        $stmt->execute();
        $existente = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existente) {
            $idFactura = (int)$existente['id_factura'];
            $factura = getFacturaById($conexion, $idFactura);
            $detalles = getFacturaDetalles($conexion, $idFactura);
            $conexion->commit();
            respond(200, ['success' => true, 'idempotent' => true, 'factura' => $factura, 'detalles' => $detalles]);
        }

        $stmt = $conexion->prepare(
            'SELECT vdp.id_producto AS producto_id, vdp.cantidad, vdp.precio_unitario, p.nombre AS producto
             FROM venta_detalle_producto vdp
             LEFT JOIN productos p ON p.id_producto = vdp.id_producto
             WHERE vdp.id_venta = ?'
        );
        $stmt->bind_param('i', $ventaId);
        $stmt->execute();
        $detallesVenta = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        if (empty($detallesVenta)) {
            $conexion->rollback();
            respond(400, ['success' => false, 'error' => 'La venta no tiene detalles']);
        }

        $subtotal = 0.0;
        foreach ($detallesVenta as $detalle) {
            $subtotal += (float)$detalle['precio_unitario'] * (int)$detalle['cantidad'];
        }
        $impuestos = 0.0;
        $total = (float)$venta['total'];

        $folioFactura = 'F-' . $ventaId;
        $uuid = bin2hex(random_bytes(8));
        $estado = 'generada';

        $stmt = $conexion->prepare(
            'INSERT INTO facturas
             (id_venta, id_cliente_facturacion, folio, uuid, subtotal, impuestos, total, estado, fecha_emision)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->bind_param(
            'iissddds',
            $ventaId,
            $clienteFacturacionId,
            $folioFactura,
            $uuid,
            $subtotal,
            $impuestos,
            $total,
            $estado
        );
        if (!$stmt->execute()) {
            if ((int)$stmt->errno === 1062) {
                $stmt->close();
                $stmtExistente = $conexion->prepare('SELECT id_factura FROM facturas WHERE id_venta = ? LIMIT 1');
                $stmtExistente->bind_param('i', $ventaId);
                $stmtExistente->execute();
                $facturaExistente = $stmtExistente->get_result()->fetch_assoc();
                $stmtExistente->close();

                if ($facturaExistente) {
                    $idFactura = (int)$facturaExistente['id_factura'];
                    $factura = getFacturaById($conexion, $idFactura);
                    $detalles = getFacturaDetalles($conexion, $idFactura);
                    $conexion->commit();
                    respond(200, ['success' => true, 'idempotent' => true, 'factura' => $factura, 'detalles' => $detalles]);
                }
            }

            $dbError = $stmt->error;
            $stmt->close();
            $conexion->rollback();
            respond(500, ['success' => false, 'error' => 'No se pudo crear la factura', 'message' => $dbError]);
        }
        $idFactura = (int)$stmt->insert_id;
        $stmt->close();

        $stmtDetalle = $conexion->prepare(
            'INSERT INTO factura_detalles
             (id_factura, id_producto, descripcion, cantidad, precio_unitario, importe)
             VALUES (?, ?, ?, ?, ?, ?)'
        );

        foreach ($detallesVenta as $detalle) {
            $productoId = isset($detalle['producto_id']) ? (int)$detalle['producto_id'] : null;
            $descripcion = (string)($detalle['producto'] ?? ('Producto #' . $productoId));
            $cantidad = (int)$detalle['cantidad'];
            $precioUnitario = (float)$detalle['precio_unitario'];
            $importe = $cantidad * $precioUnitario;

            $stmtDetalle->bind_param('iisidd', $idFactura, $productoId, $descripcion, $cantidad, $precioUnitario, $importe);
            $stmtDetalle->execute();
        }
        $stmtDetalle->close();

        if (function_exists('facturama_create_cfdi')) {
            try {
                $formaPago = '03';
                $metodoPago = 'PUE';
                $usoCfdi = (string)($cliente['uso_cfdi'] ?? 'G03');

                $fields = [
                    'CfdiType' => 'I',
                    'ExpeditionPlace' => function_exists('FacturamaCfg\expeditionPlace') ? FacturamaCfg::expeditionPlace() : '34217',
                    'PaymentForm' => $formaPago,
                    'PaymentMethod' => $metodoPago,
                    'Currency' => 'MXN',
                    'Receiver[Rfc]' => (string)($cliente['rfc'] ?? ''),
                    'Receiver[Name]' => (string)($cliente['razon_social'] ?? ''),
                    'Receiver[CfdiUse]' => $usoCfdi,
                    'SubTotal' => number_format($subtotal, 2, '.', ''),
                    'Total' => number_format($total, 2, '.', '')
                ];

                $idx = 0;
                foreach ($detallesVenta as $detalle) {
                    $cantidad = (int)$detalle['cantidad'];
                    $precioUnitario = (float)$detalle['precio_unitario'];
                    $descripcion = (string)($detalle['producto'] ?? ('Producto #' . (int)$detalle['producto_id']));

                    $fields["Items[$idx][ProductCode]"] = '01010101';
                    $fields["Items[$idx][IdentificationNumber]"] = (string)((int)$detalle['producto_id']);
                    $fields["Items[$idx][Description]"] = $descripcion;
                    $fields["Items[$idx][Unit]"] = 'Pieza';
                    $fields["Items[$idx][UnitCode]"] = 'H87';
                    $fields["Items[$idx][UnitPrice]"] = number_format($precioUnitario, 2, '.', '');
                    $fields["Items[$idx][Quantity]"] = $cantidad;
                    $fields["Items[$idx][Subtotal]"] = number_format($cantidad * $precioUnitario, 2, '.', '');
                    $fields["Items[$idx][TaxObject]"] = '01';
                    $idx++;
                }

                $resp = facturama_create_cfdi($fields);

                $facturamaId = (string)($resp['Id'] ?? ($resp['id'] ?? ''));
                $uuidResp = (string)($resp['Uuid'] ?? ($resp['uuid'] ?? ''));
                $serieResp = (string)($resp['Serie'] ?? '');
                $folioResp = isset($resp['Folio']) ? (string)$resp['Folio'] : ((string)($resp['FolioInt'] ?? $folioFactura));

                $pdfUrl = '';
                $xmlUrl = '';
                if (isset($resp['Links']) && is_array($resp['Links'])) {
                    $pdfUrl = (string)($resp['Links']['Pdf'] ?? ($resp['Links']['PdfUrl'] ?? ''));
                    $xmlUrl = (string)($resp['Links']['Xml'] ?? ($resp['Links']['XmlUrl'] ?? ''));
                }

                $stmt = $conexion->prepare(
                    'UPDATE facturas
                     SET facturama_id = ?, uuid = ?, serie = ?, folio = ?, metodo_pago = ?, forma_pago = ?, uso_cfdi = ?,
                         xml_path = ?, pdf_path = ?, estado = "timbrada", fecha_timbrado = NOW(), updated_at = NOW()
                     WHERE id_factura = ?'
                );
                $stmt->bind_param(
                    'ssssssssssi',
                    $facturamaId,
                    $uuidResp,
                    $serieResp,
                    $folioResp,
                    $metodoPago,
                    $formaPago,
                    $usoCfdi,
                    $xmlUrl,
                    $pdfUrl,
                    $idFactura
                );
                $stmt->execute();
                $stmt->close();
            } catch (Throwable $fe) {
                DiagnosticLogger::logException($fe, 'controllers/facturacion.php', [
                    'suggested_solution' => 'Validar datos fiscales, venta asociada y timbrado Facturama.',
                    'review_files' => ['backend/api/controllers/facturacion.php', 'backend/config/facturama.php']
                ]);
                error_log('Facturama timbrado falló: ' . $fe->getMessage());
            }
        }

        $factura = getFacturaById($conexion, $idFactura);
        $detalles = getFacturaDetalles($conexion, $idFactura);

        $conexion->commit();
        respond(200, ['success' => true, 'factura' => $factura, 'detalles' => $detalles]);
    }

    if ($method === 'POST' && $action === 'obtener_facturas_venta') {
        $ventaId = (int)($_GET['venta_id'] ?? 0);
        if ($ventaId <= 0) {
            respond(400, ['success' => false, 'error' => 'Se requiere venta_id']);
        }

        $stmt = $conexion->prepare('SELECT id_venta, id_cliente FROM ventas WHERE id_venta = ? LIMIT 1');
        $stmt->bind_param('i', $ventaId);
        $stmt->execute();
        $venta = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$venta || (int)$venta['id_cliente'] !== $idUsuarioAuth) {
            respond(403, ['success' => false, 'error' => 'No autorizado']);
        }

        $stmt = $conexion->prepare(
            'SELECT f.id_factura
             FROM facturas f
             WHERE f.id_venta = ?
             ORDER BY f.created_at DESC'
        );
        $stmt->bind_param('i', $ventaId);
        $stmt->execute();
        $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        $facturas = [];
        foreach ($rows as $row) {
            $idFactura = (int)$row['id_factura'];
            $factura = getFacturaById($conexion, $idFactura);
            if ($factura) {
                $factura['detalles'] = getFacturaDetalles($conexion, $idFactura);
                $facturas[] = $factura;
            }
        }

        respond(200, ['success' => true, 'facturas' => $facturas]);
    }

    respond(400, ['success' => false, 'error' => 'Acción no válida']);
} catch (Throwable $e) {
    if (isset($conexion) && $conexion instanceof mysqli && $conexion->errno === 0) {
        try {
            $conexion->rollback();
        } catch (Throwable $ignored) {
        }
    }

    respond(500, ['success' => false, 'error' => 'Error de facturación', 'message' => $e->getMessage()]);
}
