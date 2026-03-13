<?php
require_once __DIR__ . '/../api/config/conexion.php';
$conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
$conn->set_charset(DB_ENCODE);
$res = $conn->query("SELECT id_producto, nombre, categoria, activo FROM productos");
$rows = [];
while($r = $res->fetch_assoc()) {
    $rows[] = $r;
}
header('Content-Type: application/json');
echo json_encode($rows);
?>