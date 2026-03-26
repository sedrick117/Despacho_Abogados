<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/CasosModel.php';

$model = new CasosModel();
$method = $_SERVER['REQUEST_METHOD'];
$data = json_decode(file_get_contents('php://input'), true);

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $res = $model->getById($_GET['id']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else if (isset($_GET['cliente'])) {
        $casos = $model->getByCliente($_GET['cliente']);
        http_response_code(200);
        echo json_encode($casos);
    } else if (isset($_GET['abogado'])) {
        $casos = $model->getByAbogado($_GET['abogado']);
        http_response_code(200);
        echo json_encode($casos);
    } else if (isset($_GET['action']) && $_GET['action'] === 'calificacion' && isset($_GET['id_abogado'])) {
        $calificacion = $model->getCalificacionAbogado($_GET['id_abogado']);
        http_response_code(200);
        echo json_encode($calificacion);
    } else {
        $casos = $model->getAll();
        http_response_code(200);
        echo json_encode($casos);
    }
} else if ($method === 'POST') {
    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'resena':
                $id_caso = $data['id_caso'] ?? null;
                $id_cliente = $data['id_cliente'] ?? null;
                $id_abogado = $data['id_abogado'] ?? null;
                $puntuacion = $data['puntuacion'] ?? null;
                $comentario = $data['comentario'] ?? '';

                if (!$id_caso || !$id_cliente || !$id_abogado || !$puntuacion) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Datos requeridos']);
                    break;
                }

                $res = $model->crearResena($id_caso, $id_cliente, $id_abogado, $puntuacion, $comentario);
                http_response_code($res['code']);
                echo json_encode($res);
                break;

            default:
                http_response_code(400);
                echo json_encode(['error' => 'Acción no válida']);
        }
    }
} else if ($method === 'PUT') {
    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    if (isset($_GET['action']) && $_GET['action'] === 'actualizar-estado') {
        $id_caso = $data['id_caso'] ?? null;
        $estado = $data['estado'] ?? null;

        if (!$id_caso || !$estado) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos requeridos']);
            exit;
        }

        $res = $model->actualizarEstado($id_caso, $estado);
        http_response_code($res['code']);
        echo json_encode($res);
    } else {
        http_response_code(405);
        echo json_encode(['error' => 'Método no permitido']);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}
?>
