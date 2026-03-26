<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Request-ID, X-Diag-Action, X-Diag-View');

require_once __DIR__ . '/lib/DiagnosticLogger.php';

$requestId = $_SERVER['HTTP_X_REQUEST_ID'] ?? ('req_' . bin2hex(random_bytes(6)) . '_' . time());
$_SERVER['REQUEST_ID'] = $requestId;
header('X-Request-ID: ' . $requestId);

DiagnosticLogger::boot('index.php');
DiagnosticLogger::logRequestStart();

// Manejar preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// Recurso solicitado (usuarios, servicios, tramites, facturas, casos, ventas)
$resource = isset($_GET['resource']) ? $_GET['resource'] : null;

// Mapear 'facturas' a 'ventas' para compatibilidad
if ($resource === 'facturas') {
    $resource = 'ventas';
}

// Validación básica
if (!$resource) {
    http_response_code(400);
    DiagnosticLogger::logHttpResult(400, 'Recurso no especificado', [
        'suggested_solution' => 'Enviar query param resource con nombre de controlador válido.',
        'review_files' => ['backend/api/index.php']
    ]);
    echo json_encode([
        'error' => 'Debe especificar un recurso',
        'code'  => 400
    ]);
    exit;
}

// Ruta al controller correspondiente
$controllerPath = __DIR__ . '/controllers/' . $resource . '.php';

// Validar existencia del controller
if (!file_exists($controllerPath)) {
    http_response_code(404);
    DiagnosticLogger::logHttpResult(404, 'Controller no encontrado', [
        'controller_path' => $controllerPath,
        'suggested_solution' => 'Verificar nombre de recurso y existencia del archivo en backend/api/controllers.',
        'review_files' => ['backend/api/index.php', 'backend/api/controllers']
    ]);
    echo json_encode([
        'error' => 'Recurso no encontrado',
        'code'  => 404
    ]);
    exit;
}

// Cargar controller
require_once $controllerPath;
?>
