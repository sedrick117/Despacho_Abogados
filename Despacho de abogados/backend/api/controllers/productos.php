<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/ProductosModel.php';

$model = new ProductosModel();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['id'])) {
        $res = $model->getById($_GET['id']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else {
        http_response_code(200);
        echo json_encode($model->getAll());
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
