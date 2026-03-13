<?php
/**
 * Script de prueba para cancelación de venta
 * URL: http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api/test_cancel.php?id_venta=XXX
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');

error_log("[TEST_CANCEL] Script de test cancelación iniciado");

require_once __DIR__ . '/config/global.php';
require_once __DIR__ . '/models/VentasModel.php';

$id_venta = isset($_GET['id_venta']) ? intval($_GET['id_venta']) : null;

if (!$id_venta) {
    http_response_code(400);
    die(json_encode(['error' => 'id_venta no proporcionado']));
}

error_log("[TEST_CANCEL] Probando cancelación de venta: $id_venta");

try {
    global $conn;
    
    // 1. Obtener info de venta antes
    error_log("[TEST_CANCEL] Paso 1: Obtener info de venta");
    $stmtVentaBefore = $conn->prepare("SELECT id_venta, id_cliente, total, estatus FROM ventas WHERE id_venta = ?");
    $stmtVentaBefore->bind_param("i", $id_venta);
    $stmtVentaBefore->execute();
    $ventaBefore = $stmtVentaBefore->get_result()->fetch_assoc();
    $stmtVentaBefore->close();
    
    if (!$ventaBefore) {
        http_response_code(404);
        die(json_encode(['error' => 'Venta no encontrada']));
    }
    
    error_log("[TEST_CANCEL] Venta antes: " . json_encode($ventaBefore));
    
    $id_cliente = $ventaBefore['id_cliente'];
    
    // 2. Obtener saldo antes
    error_log("[TEST_CANCEL] Paso 2: Obtener saldo del cliente antes");
    $stmtSaldoBefore = $conn->prepare("SELECT saldo FROM usuarios WHERE id_usuario = ?");
    $stmtSaldoBefore->bind_param("i", $id_cliente);
    $stmtSaldoBefore->execute();
    $saldoBefore = $stmtSaldoBefore->get_result()->fetch_assoc();
    $stmtSaldoBefore->close();
    
    error_log("[TEST_CANCEL] Saldo antes: " . json_encode($saldoBefore));
    
    // 3. Cancelar venta
    error_log("[TEST_CANCEL] Paso 3: Cancelar venta");
    $ventasModel = new VentasModel();
    $res = $ventasModel->cancelarVenta($id_venta);
    
    error_log("[TEST_CANCEL] Respuesta de cancelarVenta: " . json_encode($res));
    
    // 4. Obtener info de venta después
    error_log("[TEST_CANCEL] Paso 4: Obtener info de venta después");
    $stmtVentaAfter = $conn->prepare("SELECT id_venta, id_cliente, total, estatus FROM ventas WHERE id_venta = ?");
    $stmtVentaAfter->bind_param("i", $id_venta);
    $stmtVentaAfter->execute();
    $ventaAfter = $stmtVentaAfter->get_result()->fetch_assoc();
    $stmtVentaAfter->close();
    
    error_log("[TEST_CANCEL] Venta después: " . json_encode($ventaAfter));
    
    // 5. Obtener saldo después
    error_log("[TEST_CANCEL] Paso 5: Obtener saldo del cliente después");
    $stmtSaldoAfter = $conn->prepare("SELECT saldo FROM usuarios WHERE id_usuario = ?");
    $stmtSaldoAfter->bind_param("i", $id_cliente);
    $stmtSaldoAfter->execute();
    $saldoAfter = $stmtSaldoAfter->get_result()->fetch_assoc();
    $stmtSaldoAfter->close();
    
    error_log("[TEST_CANCEL] Saldo después: " . json_encode($saldoAfter));
    
    // Calcular cambios
    $cambio_saldo = floatval($saldoAfter['saldo'] ?? 0) - floatval($saldoBefore['saldo'] ?? 0);
    $esperado_cambio = floatval($ventaBefore['total'] ?? 0);
    $saldo_correcto = abs($cambio_saldo - $esperado_cambio) < 0.01; // permitir pequeñas diferencias decimales
    
    // Respuesta final
    http_response_code($res['code'] ?? 200);
    echo json_encode([
        'test_cancel' => true,
        'venta_antes' => $ventaBefore,
        'saldo_antes' => $saldoBefore,
        'respuesta_cancelacion' => $res,
        'venta_despues' => $ventaAfter,
        'saldo_despues' => $saldoAfter,
        'cambio_saldo_calculado' => round($cambio_saldo, 2),
        'cambio_saldo_esperado' => round($esperado_cambio, 2),
        'saldo_correcto' => $saldo_correcto,
        'saldo_actualizado_en_respuesta' => $res['data']['saldo_actualizado'] ?? null,
        'saldo_en_bd' => $saldoAfter['saldo'] ?? null,
        'match_saldo' => ($res['data']['saldo_actualizado'] ?? 0) == ($saldoAfter['saldo'] ?? 0) ? true : false
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("[TEST_CANCEL] Exception: " . $e->getMessage());
    echo json_encode([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
