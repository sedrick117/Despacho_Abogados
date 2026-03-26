<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../config/conexion.php';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        // Obtener un trámite específico
        $stmt = $conexion->prepare(
            "SELECT id_producto, nombre, descripcion, precio, categoria, activo FROM productos WHERE id_producto = ? AND categoria LIKE '%ramite%'"
        );
        $stmt->bind_param("i", $_GET['id']);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        
        if ($data) {
            // renombrar para no romper el frontend que espera id_tramite
            $data['id_tramite'] = $data['id_producto'];
            unset($data['id_producto']);
            http_response_code(200);
            echo json_encode($data);
        } else {
            http_response_code(404);
            echo json_encode(['error' => 'Trámite no encontrado']);
        }
    } else {
        // Obtener todos los trámites (productos cuya categoría contenga "tramite")
        $query = "SELECT id_producto, nombre, descripcion, precio, categoria, activo FROM productos 
                 WHERE categoria LIKE '%r%mite%' ORDER BY nombre";
        $result = $conexion->query($query);
        
        if (!$result) {
            http_response_code(500);
            echo json_encode(['error' => 'Error en query: ' . $conexion->error]);
            exit;
        }
        
        $rows = $result->fetch_all(MYSQLI_ASSOC) ?: [];
        
        // cada producto recibido se convierte a formato trámite
        foreach ($rows as &$row) {
            $row['id_tramite'] = $row['id_producto'];
            unset($row['id_producto']);
        }
        
        http_response_code(200);
        echo json_encode($rows);
    }
} else {
    http_response_code(405);
    echo json_encode(['error'=>'Método no permitido']);
}
