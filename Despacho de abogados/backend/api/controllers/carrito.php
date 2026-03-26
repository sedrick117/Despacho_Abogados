<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../lib/DiagnosticLogger.php';

if (empty($_SERVER['REQUEST_ID'])) {
    $_SERVER['REQUEST_ID'] = $_SERVER['HTTP_X_REQUEST_ID'] ?? ('req_' . bin2hex(random_bytes(6)) . '_' . time());
}
header('X-Request-ID: ' . $_SERVER['REQUEST_ID']);

DiagnosticLogger::boot('controllers/carrito.php');
DiagnosticLogger::logRequestStart();

try {
    require_once __DIR__ . '/../models/CarritoModel.php';
    require_once __DIR__ . '/../middleware/AuthMiddleware.php';

    $model = new CarritoModel();
    $method = $_SERVER['REQUEST_METHOD'];

    // Obtener datos POST/PUT
    $data = json_decode(file_get_contents('php://input'), true);

    $id_cliente = AuthMiddleware::requireAuthUserId();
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
        DiagnosticLogger::logHttpResult(400, 'Carrito sin acción', [
            'suggested_solution' => 'Enviar query param action=agregar|finalizar|vaciar.',
            'review_files' => ['frontend/js/cart.js', 'backend/api/controllers/carrito.php']
        ]);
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
                DiagnosticLogger::logHttpResult(400, 'Agregar al carrito con datos incompletos', [
                    'action' => 'agregar',
                    'suggested_solution' => 'Enviar id_abogado, precio e id_servicio/id_tramite.',
                    'review_files' => ['frontend/js/home.js', 'frontend/js/cart.js', 'backend/api/controllers/carrito.php']
                ]);
                echo json_encode(['error' => 'id_abogado, precio y un identificador de producto requeridos']);
                break;
            }

            $carritoRow = $model->getByClient($id_cliente);
            if (!$carritoRow) {
                $id_carrito = $model->crearCarrito($id_cliente, $id_abogado);
                if (!$id_carrito) {
                    http_response_code(500);
                    DiagnosticLogger::logHttpResult(500, 'Fallo al crear carrito', [
                        'action' => 'agregar',
                        'id_cliente' => $id_cliente,
                        'review_files' => ['backend/api/models/CarritoModel.php', 'backend/api/controllers/carrito.php']
                    ]);
                    echo json_encode(['error' => 'No se pudo crear el carrito']);
                    break;
                }
            } else {
                if ($carritoRow['id_abogado'] != $id_abogado) {
                    http_response_code(400);
                    DiagnosticLogger::logHttpResult(400, 'Conflicto de abogado en carrito', [
                        'action' => 'agregar',
                        'current_abogado' => $carritoRow['id_abogado'],
                        'requested_abogado' => $id_abogado,
                        'suggested_solution' => 'Vaciar carrito o mantener mismo abogado para todos los items.',
                        'review_files' => ['frontend/js/home.js', 'backend/api/controllers/carrito.php']
                    ]);
                    echo json_encode(['error' => 'Ya tienes un carrito con otro abogado. Vacíalo o finalízalo primero.']);
                    break;
                }
                $id_carrito = $carritoRow['id_carrito'];
            }

            // usamos el método genérico
            $ok = $model->agregarProducto($id_carrito, $id_producto, $precio);

            if ($ok) {
                http_response_code(201);
                DiagnosticLogger::logHttpResult(201, 'Item agregado al carrito', [
                    'action' => 'agregar',
                    'id_cliente' => $id_cliente,
                    'id_producto' => $id_producto
                ]);
                echo json_encode(['success' => true, 'message' => 'Item agregado']);
            } else {
                http_response_code(500);
                DiagnosticLogger::logHttpResult(500, 'Error agregando item al carrito', [
                    'action' => 'agregar',
                    'review_files' => ['backend/api/models/CarritoModel.php', 'backend/api/controllers/carrito.php']
                ]);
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
    DiagnosticLogger::logException($e, 'controllers/carrito.php', [
        'suggested_solution' => 'Revisar modelo de carrito y autenticación requerida para la acción.',
        'review_files' => ['backend/api/models/CarritoModel.php', 'backend/api/middleware/AuthMiddleware.php']
    ]);
    http_response_code(500);
    echo json_encode([
        'error' => 'Error interno del servidor',
        'message' => $e->getMessage(),
        'file' => $e->getFile(),
        'line' => $e->getLine()
    ]);
} catch (Throwable $t) {
    DiagnosticLogger::logException($t, 'controllers/carrito.php', [
        'suggested_solution' => 'Corregir error fatal en flujo de carrito y validar datos de entrada.',
        'review_files' => ['backend/api/controllers/carrito.php', 'backend/api/models/CarritoModel.php']
    ]);
    http_response_code(500);
    echo json_encode([
        'error' => 'Error fatal',
        'message' => $t->getMessage(),
        'file' => $t->getFile(),
        'line' => $t->getLine()
    ]);
}
