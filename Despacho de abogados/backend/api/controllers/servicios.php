<?php
header('Content-Type: application/json; charset=utf-8');
// migramos a catálogo único de productos
//require_once __DIR__ . '/../models/ServiciosModel.php';
require_once __DIR__ . '/../models/ProductosModel.php';

// asunto: retornamos productos como si fueran servicios
$model = new ProductosModel();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $res = $model->getById($_GET['id']);
        if (isset($res['data']['id_producto'])) {
            $res['data']['id_servicio'] = $res['data']['id_producto'];
            unset($res['data']['id_producto']);
        }
        http_response_code($res['code']);
        echo json_encode($res);
    } else {
        // obtener todos y filtrar por categoría que contenga "Servicios"
        $rows = $model->getAll();
        $rows = array_filter($rows, function($r) {
            return stripos($r['categoria'] ?? '', 'Servicios') !== false;
        });

        foreach ($rows as &$row) {
            $row['id_servicio'] = $row['id_producto'];
            unset($row['id_producto']);
        }
        http_response_code(200);
        echo json_encode(array_values($rows));
    }
} else {
    http_response_code(405);
    echo json_encode(['error'=>'Método no permitido']);
}
