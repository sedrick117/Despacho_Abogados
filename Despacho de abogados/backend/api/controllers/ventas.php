<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../models/VentasModel.php';
    require_once __DIR__ . '/../config/JwtHandler.php';

    $jwt = new JwtHandler();
    $model = new VentasModel();
    $method = $_SERVER['REQUEST_METHOD'];
    $data = json_decode(file_get_contents('php://input'), true);

    // Verificar autenticación JWT
    $token = $jwt->getTokenFromHeader();
    if (!$token) {
        http_response_code(401);
        echo json_encode(['error' => 'Token no proporcionado']);
        exit;
    }

    $token_result = $jwt->verifyToken($token);
    if (!$token_result['valid']) {
        http_response_code(401);
        echo json_encode(['error' => 'Token inválido o expirado']);
        exit;
    }

    $id_usuario = $token_result['payload']['id_usuario'];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $res = $model->getById($_GET['id']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else if (isset($_GET['cliente'])) {
        $ventas = $model->getByCliente($_GET['cliente']);
        http_response_code(200);
        // siempre devolvemos el array y el contador para facilitar la depuración
        echo json_encode(['ventas' => $ventas, 'count' => count($ventas)]);
    } else if (isset($_GET['abogado'])) {
        $ventas = $model->getByAbogado($_GET['abogado']);
        http_response_code(200);
        echo json_encode($ventas);
    } else if (isset($_GET['action']) && $_GET['action'] === 'estadisticas') {
        $id_abogado = $_GET['id_abogado'] ?? null;
        $stats = $model->getEstadisticas($id_abogado);
        http_response_code(200);
        echo json_encode($stats);
    } else {
        $ventas = $model->getAll();
        http_response_code(200);
        echo json_encode($ventas);
    }
} else if ($method === 'POST') {
    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'crear':
                $id_cliente = $data['id_cliente'] ?? null;
                $id_abogado = $data['id_abogado'] ?? null;
                $id_metodo_pago = $data['id_metodo_pago'] ?? 1;
                $servicios = $data['servicios'] ?? [];

                // convertir cualquier id_servicio / id_tramite en id_producto para el modelo
                foreach ($servicios as &$s) {
                    if (isset($s['id_servicio'])) {
                        $s['id_producto'] = $s['id_servicio'];
                        unset($s['id_servicio']);
                    }
                    if (isset($s['id_tramite'])) {
                        $s['id_producto'] = $s['id_tramite'];
                        unset($s['id_tramite']);
                    }
                }
                unset($s);

                if (!$id_cliente || !$id_abogado || empty($servicios)) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Datos requeridos']);
                    break;
                }

                $res = $model->create($id_cliente, $id_abogado, $id_metodo_pago, $servicios);
                http_response_code($res['code']);
                
                // Si la venta se creó exitosamente, obtener el saldo actualizado
                if ($res['success']) {
                    require_once __DIR__ . '/../models/UsuariosModel.php';
                    $usuariosModel = new UsuariosModel();
                    $usuarioActualizado = $usuariosModel->getById($id_cliente);
                    if ($usuarioActualizado['success']) {
                        $res['data']['saldo_actualizado'] = $usuarioActualizado['data']['saldo'] ?? null;
                    }
                }
                
                echo json_encode($res);
                break;

            case 'pagar':
                $id_venta = $data['id_venta'] ?? null;

                if (!$id_venta) {
                    http_response_code(400);
                    echo json_encode(['error' => 'ID de venta requerido']);
                    break;
                }

                $res = $model->procesarPago($id_venta);
                http_response_code($res['code']);
                echo json_encode($res);
                break;

            case 'cancelar':
                $id_venta = $data['id_venta'] ?? null;

                if (!$id_venta) {
                    http_response_code(400);
                    echo json_encode(['error' => 'ID de venta requerido']);
                    break;
                }

                $res = $model->cancelarVenta($id_venta);
                http_response_code($res['code']);
                
                // Si la cancelación fue exitosa, obtener el id_cliente y su saldo actualizado
                if ($res['success'] && isset($data['id_cliente'])) {
                    require_once __DIR__ . '/../models/UsuariosModel.php';
                    $usuariosModel = new UsuariosModel();
                    $usuarioActualizado = $usuariosModel->getById($data['id_cliente']);
                    if ($usuarioActualizado['success']) {
                        $res['data']['saldo_actualizado'] = $usuarioActualizado['data']['saldo'] ?? null;
                    }
                }
                
                echo json_encode($res);
                break;

            default:
                http_response_code(400);
                echo json_encode(['error' => 'Acción no válida']);
        }
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Método no permitido']);
}

$model->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
} catch (Throwable $t) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Error fatal',
        'message' => $t->getMessage(),
        'file' => $t->getFile(),
        'line' => $t->getLine()
    ]);
}
?>
