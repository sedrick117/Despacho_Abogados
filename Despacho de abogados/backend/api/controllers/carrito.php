<?php
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/../models/CarritoModel.php';
    require_once __DIR__ . '/../config/JwtHandler.php';

    $jwt = new JwtHandler();
    $model = new CarritoModel();
    $method = $_SERVER['REQUEST_METHOD'];

    // Obtener datos POST/PUT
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

    $id_cliente = $token_result['payload']['id_usuario'];
    // opcional: renovar expiración en cada petición extendiendo token (si se devuelve al cliente)
    // (no borramos el token viejo aquí, el frontend puede pedir uno nuevo usando el mismo payload)


if ($method === 'GET') {
    // Obtener carrito del cliente
    $carritoRow = $model->getByClient($id_cliente);

    if (!$carritoRow) {
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => [
                'id_carrito' => null,
                'items' => [],
                'total' => 0
            ],
            'code' => 200
        ]);
    } else {
        $items = $model->obtenerCarrito($id_cliente);
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => [
                'id_carrito' => $carritoRow['id_carrito'],
                'id_abogado' => $carritoRow['id_abogado'],
                'items' => $items,
                'total' => $carritoRow['total']
            ],
            'code' => 200
        ]);
    }
} else if ($method === 'POST') {
    if (!isset($_GET['action'])) {
        http_response_code(400);
        echo json_encode(['error' => 'Acción requerida']);
        exit;
    }

    // POST actions: agregar, finalizar, vaciar
    $action = $_GET['action'];
    switch ($action) {
        case 'agregar':
            $id_abogado = $data['id_abogado'] ?? null;
            // se puede recibir "servicio" o "tramite" pero internamente vamos a tratarlo como producto
            $tipo = $data['tipo'] ?? 'producto';
            $id_producto = $data['id_servicio'] ?? $data['id_tramite'] ?? null;
            $precio = $data['precio'] ?? null;

            if (!$id_abogado || !$precio || ! $id_producto) {
                http_response_code(400);
                echo json_encode(['error' => 'id_abogado, precio y un identificador de producto requeridos']);
                break;
            }

            $carritoRow = $model->getByClient($id_cliente);
            if (!$carritoRow) {
                $id_carrito = $model->crearCarrito($id_cliente, $id_abogado);
                if (!$id_carrito) {
                    http_response_code(500);
                    echo json_encode(['error' => 'No se pudo crear el carrito']);
                    break;
                }
            } else {
                if ($carritoRow['id_abogado'] != $id_abogado) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Ya tienes un carrito con otro abogado. Vacíalo o finalízalo primero.']);
                    break;
                }
                $id_carrito = $carritoRow['id_carrito'];
            }

            // usamos el método genérico
            $ok = $model->agregarProducto($id_carrito, $id_producto, $precio);

            if ($ok) {
                http_response_code(201);
                echo json_encode(['success' => true, 'message' => 'Item agregado']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'Error agregando el item']);
            }
            break;

        case 'finalizar':
            $carritoRow = $model->getByClient($id_cliente);
            if (!$carritoRow) {
                http_response_code(400);
                echo json_encode(['error' => 'Carrito vacío']);
                break;
            }
            $res = $model->checkout($id_cliente);
            http_response_code($res['code']);
            echo json_encode($res);
            break;

        case 'vaciar':
            $res = $model->vaciarCarrito($id_cliente);
            if ($res) {
                http_response_code(200);
                echo json_encode(['success' => true, 'message' => 'Carrito vaciado']);
            } else {
                http_response_code(500);
                echo json_encode(['error' => 'No se pudo vaciar el carrito']);
            }
            break;

        default:
            http_response_code(400);
            echo json_encode(['error' => 'Acción no válida']);
    }
} else if ($method === 'DELETE') {
    // se espera un parámetro tipo=servicio|tramite y el id correspondiente
    // se ignora el tipo, sólo se necesita el identificador
    $carritoRow = $model->getByClient($id_cliente);
    if (!$carritoRow) {
        http_response_code(400);
        echo json_encode(['error' => 'Carrito vacío']);
        exit;
    }

    $id_producto = $_GET['id_servicio'] ?? $_GET['id_tramite'] ?? null;
    if (!$id_producto) {
        http_response_code(400);
        echo json_encode(['error' => 'id_servicio o id_tramite requerido']);
        exit;
    }
    $ok = $model->eliminarProducto($carritoRow['id_carrito'], $id_producto);

    if ($ok) {
        http_response_code(200);
        echo json_encode(['success' => true]);
    } else {
        http_response_code(500);
        echo json_encode(['error' => 'No se pudo eliminar el item']);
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
