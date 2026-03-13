<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../models/FacturacionModel.php';

$model = new FacturacionModel();
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true);

if ($method === 'GET') {
    if (isset($_GET['usuario'])) {
        $res = $model->getByUsuario($_GET['usuario']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else {
        // Obtener todos (solo admin)
        $datos = $model->getAll();
        http_response_code(200);
        echo json_encode(['success' => true, 'data' => $datos]);
    }
} else if ($method === 'POST') {
    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    $id_usuario = $data['id_usuario'] ?? null;

    if (!$id_usuario) {
        http_response_code(400);
        echo json_encode(['error' => 'ID de usuario requerido']);
        exit;
    }

    $res = $model->guardar($id_usuario, $data);
    http_response_code($res['code']);
    echo json_encode($res);
} else if ($method === 'DELETE') {
    if (isset($_GET['id'])) {
        $res = $model->eliminar($_GET['id']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else {
        http_response_code(400);
        echo json_encode(['error' => 'ID requerido']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
?>
