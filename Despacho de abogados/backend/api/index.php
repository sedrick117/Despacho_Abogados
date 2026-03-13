<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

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
    echo json_encode([
        'error' => 'Recurso no encontrado',
        'code'  => 404
    ]);
    exit;
}

// Cargar controller
require_once $controllerPath;
?>
