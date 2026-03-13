<?php
/**
 * Script de validación para confirmar que el saldo usa tabla clientes
 * URL: http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api/validate_saldo_clientes.php?id_usuario=XXX
 */

error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json; charset=utf-8');

error_log("[VALIDATE_SALDO] Script iniciado");

require_once __DIR__ . '/config/global.php';
require_once __DIR__ . '/models/UsuariosModel.php';

$id_usuario = isset($_GET['id_usuario']) ? intval($_GET['id_usuario']) : null;

if (!$id_usuario) {
    http_response_code(400);
    die(json_encode(['error' => 'id_usuario no proporcionado']));
}

error_log("[VALIDATE_SALDO] Validando usuario: $id_usuario");

try {
    global $conn;
    
    // 1. Verificar que existe en usuarios
    error_log("[VALIDATE_SALDO] Paso 1: Verificar usuario en usuarios tabla");
    $stmtUser = $conn->prepare("SELECT id_usuario, nombre, email, rol FROM usuarios WHERE id_usuario = ?");
    $stmtUser->bind_param("i", $id_usuario);
    $stmtUser->execute();
    $userData = $stmtUser->get_result()->fetch_assoc();
    $stmtUser->close();
    
    if (!$userData) {
        http_response_code(404);
        die(json_encode(['error' => 'Usuario no encontrado']));
    }
    
    error_log("[VALIDATE_SALDO] Usuario encontrado: " . json_encode($userData));
    
    // 2. Si es cliente, verificar en tabla clientes
    if ($userData['rol'] === 'cliente') {
        error_log("[VALIDATE_SALDO] Paso 2: Usuario es cliente, verificar en tabla clientes");
        
        $stmtCliente = $conn->prepare("SELECT id_cliente, saldo FROM clientes WHERE id_cliente = ?");
        $stmtCliente->bind_param("i", $id_usuario);
        $stmtCliente->execute();
        $clienteData = $stmtCliente->get_result()->fetch_assoc();
        $stmtCliente->close();
        
        if (!$clienteData) {
            error_log("[VALIDATE_SALDO] ERROR: Cliente no existe en tabla clientes");
            http_response_code(400);
            die(json_encode(['error' => 'Cliente no existe en tabla clientes', 'id_usuario' => $id_usuario]));
        }
        
        error_log("[VALIDATE_SALDO] Cliente encontrado con saldo: " . $clienteData['saldo']);
        
        // 3. Verificar usando UsuariosModel.getById (que hace JOIN)
        error_log("[VALIDATE_SALDO] Paso 3: Validar getById() con JOIN");
        $usuariosModel = new UsuariosModel();
        $resultGetById = $usuariosModel->getById($id_usuario);
        
        error_log("[VALIDATE_SALDO] Resultado getById: " . json_encode($resultGetById));
        
        $saldoFromGetById = $resultGetById['data']['saldo'] ?? null;
        
        // 4. Comparar
        error_log("[VALIDATE_SALDO] Paso 4: Comparar saldos");
        error_log("[VALIDATE_SALDO] Saldo en clientes tabla: " . $clienteData['saldo']);
        error_log("[VALIDATE_SALDO] Saldo en getById: " . $saldoFromGetById);
        
        $match = ($clienteData['saldo']) == $saldoFromGetById;
        
        http_response_code(200);
        echo json_encode([
            'validacion' => true,
            'usuario' => $userData,
            'cliente_saldo_tabla' => floatval($clienteData['saldo']),
            'usuario_model_saldo' => floatval($saldoFromGetById),
            'saldos_coinciden' => $match,
            'mensaje' => $match ? 'OK: El saldo está correctamente en tabla clientes' : 'ERROR: Los saldos no coinciden'
        ]);
    } else {
        // No es cliente
        echo json_encode([
            'usuario' => $userData,
            'es_cliente' => false,
            'mensaje' => 'Usuario no es cliente, no tiene saldo'
        ]);
    }
    
} catch (Exception $e) {
    http_response_code(500);
    error_log("[VALIDATE_SALDO] Exception: " . $e->getMessage());
    echo json_encode([
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);
}
?>
