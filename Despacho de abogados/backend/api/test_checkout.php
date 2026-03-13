<?php
/**
 * Script de prueba para verificar el flujo de checkout y saldo_actualizado
 * Acceder a: http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api/test_checkout.php?id_cliente=XXX
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

// Configurar headers JSON
header('Content-Type: application/json; charset=utf-8');

// Verificar que está siendo llamado correctamente
error_log("[TEST_CHECKOUT] Script iniciado");

// Include de modelos y config
require_once __DIR__ . '/config/global.php';
require_once __DIR__ . '/models/VentasModel.php';
require_once __DIR__ . '/models/CarritoModel.php';
require_once __DIR__ . '/models/UsuariosModel.php';

$id_cliente = isset($_GET['id_cliente']) ? intval($_GET['id_cliente']) : null;

if (!$id_cliente) {
    http_response_code(400);
    die(json_encode(['error' => 'id_cliente no proporcionado']));
}

error_log("[TEST_CHECKOUT] Probando con cliente: $id_cliente");

try {
    // 1. Verificar usuario y saldo inicial
    error_log("[TEST_CHECKOUT] Paso 1: Verificar usuario y saldo inicial");
    global $conn;
    
    $stmtUser = $conn->prepare("SELECT id_usuario, email, saldo FROM usuarios WHERE id_usuario = ?");
    $stmtUser->bind_param("i", $id_cliente);
    $stmtUser->execute();
    $userResult = $stmtUser->get_result();
    $userData = $userResult->fetch_assoc();
    $stmtUser->close();
    
    if (!$userData) {
        http_response_code(404);
        error_log("[TEST_CHECKOUT] Usuario no encontrado");
        die(json_encode(['error' => 'Usuario no encontrado', 'id_cliente' => $id_cliente]));
    }
    
    error_log("[TEST_CHECKOUT] Usuario encontrado: " . json_encode($userData));
    
    // 2. Verificar carrito
    error_log("[TEST_CHECKOUT] Paso 2: Verificar carrito");
    $carritoModel = new CarritoModel();
    $carrito = $carritoModel->getByClient($id_cliente);
    
    if (!$carrito) {
        http_response_code(400);
        error_log("[TEST_CHECKOUT] No hay carrito para el cliente");
        die(json_encode(['error' => 'No hay carrito', 'id_cliente' => $id_cliente]));
    }
    
    error_log("[TEST_CHECKOUT] Carrito encontrado: " . json_encode($carrito));
    
    // 3. Obtener items del carrito
    error_log("[TEST_CHECKOUT] Paso 3: Obtener items del carrito");
    $items = $carritoModel->obtenerCarrito($id_cliente);
    
    if (empty($items)) {
        http_response_code(400);
        error_log("[TEST_CHECKOUT] Carrito vacío");
        die(json_encode(['error' => 'Carrito vacío', 'id_cliente' => $id_cliente]));
    }
    
    error_log("[TEST_CHECKOUT] Items en carrito: " . count($items) . " - " . json_encode($items));
    
    // 4. Simular checkout
    error_log("[TEST_CHECKOUT] Paso 4: Ejecutar checkout");
    $res = $carritoModel->checkout($id_cliente);
    
    // 5. Verificar respuesta
    error_log("[TEST_CHECKOUT] Respuesta de checkout: " . json_encode($res));
    
    // 6. Verificar saldo en BD después
    error_log("[TEST_CHECKOUT] Paso 5: Verificar saldo en BD después de checkout");
    $stmtSaldoFinal = $conn->prepare("SELECT saldo FROM usuarios WHERE id_usuario = ?");
    $stmtSaldoFinal->bind_param("i", $id_cliente);
    $stmtSaldoFinal->execute();
    $saldoFinalResult = $stmtSaldoFinal->get_result();
    $saldoFinalData = $saldoFinalResult->fetch_assoc();
    $stmtSaldoFinal->close();
    
    error_log("[TEST_CHECKOUT] Saldo final en BD: " . json_encode($saldoFinalData));
    
    // Respuesta final
    http_response_code($res['code'] ?? 200);
    echo json_encode([
        'test_checkout' => true,
        'usuario_inicial' => $userData,
        'carrito' => $carrito,
        'items_count' => count($items),
        'respuesta_checkout' => $res,
        'saldo_final' => $saldoFinalData,
        'saldo_actualizado_en_respuesta' => $res['data']['saldo_actualizado'] ?? null,
        'saldo_en_bd' => $saldoFinalData['saldo'] ?? null,
        'match' => ($res['data']['saldo_actualizado'] ?? 0) == ($saldoFinalData['saldo'] ?? 0) ? true : false
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("[TEST_CHECKOUT] Exception: " . $e->getMessage());
    echo json_encode([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
