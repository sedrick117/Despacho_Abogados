<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/config/conexion.php';

$tables = ['usuarios', 'servicios', 'ventas', 'casos', 'abogados', 'clientes'];
$status = [];

foreach ($tables as $t) {
    $res = ejecutarConsulta("SHOW TABLES LIKE '{$t}'");
    $exists = ($res && $res->num_rows > 0);
    $status[$t] = $exists ? 'exists' : 'missing';
}

$connect_ok = true;
if (!$conexion || $conexion->connect_error) {
    $connect_ok = false;
}

echo json_encode([
    'db_connected' => $connect_ok,
    'tables' => $status
]);
?>
