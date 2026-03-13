<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../models/UsuariosModel.php';
require_once __DIR__ . '/../config/JwtHandler.php';

$model = new UsuariosModel();
$jwt = new JwtHandler();
$method = $_SERVER['REQUEST_METHOD'];

// Obtener datos POST
$data = json_decode(file_get_contents('php://input'), true);

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $res = $model->getById($_GET['id']);
        http_response_code($res['code']);
        echo json_encode($res);
    } else if (isset($_GET['action'])) {
        // Acciones especiales
        switch ($_GET['action']) {
            case 'abogados':
                $abogados = $model->getAbogados();
                http_response_code(200);
                echo json_encode($abogados);
                break;

            case 'clientes':
                $clientes = $model->getClientes();
                http_response_code(200);
                echo json_encode($clientes);
                break;

            default:
                http_response_code(400);
                echo json_encode(['error' => 'Acción no válida']);
        }
    } else {
        $usuarios = $model->getAll();
        http_response_code(200);
        echo json_encode($usuarios);
    }
} else if ($method === 'POST') {
    if (!$data) {
        http_response_code(400);
        echo json_encode(['error' => 'Datos inválidos']);
        exit;
    }

    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'login':
                $email = $data['email'] ?? null;
                $password = $data['password'] ?? null;

                if (!$email || !$password) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Email y contraseña requeridos']);
                    break;
                }

                $res = $model->verifyPassword($email, $password);
                if ($res['success']) {
                    // Generar JWT
                    $user_data = $res['data'];
                    $token = $jwt->generateToken([
                        'id_usuario' => $user_data['id_usuario'],
                        'email' => $user_data['email'],
                        'nombre' => $user_data['nombre'],
                        'rol' => $user_data['rol'],
                        'saldo' => $user_data['saldo'] ?? null
                    ]);

                    http_response_code(200);
                    echo json_encode([
                        'success' => true,
                        'message' => 'Login exitoso',
                        'data' => [
                            'token' => $token,
                            'user' => $user_data
                        ],
                        'code' => 200
                    ]);
                } else {
                    http_response_code($res['code']);
                    echo json_encode($res);
                }
                break;

            case 'registro':
                $nombre = $data['nombre'] ?? null;
                $email = $data['email'] ?? null;
                $password = $data['password'] ?? null;
                $telefono = $data['telefono'] ?? '';
                $rol = $data['rol'] ?? 'cliente';
                $saldo = isset($data['saldo']) ? floatval($data['saldo']) : 0.0;

                if (!$nombre || !$email || !$password || !in_array($rol, ['cliente', 'abogado'])) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Datos inválidos']);
                    break;
                }

                $res = $model->create($nombre, $email, $password, $telefono, $rol, $saldo);

                if ($res['success']) {
                    // Obtener el usuario creado para generar JWT
                    $usuario = $model->getByEmail($email);
                    if ($usuario) {
                        $token = $jwt->generateToken([
                            'id_usuario' => $usuario['id_usuario'],
                            'email' => $usuario['email'],
                            'nombre' => $usuario['nombre'],
                            'rol' => $usuario['rol'],
                            'saldo' => $usuario['saldo']
                        ]);

                        http_response_code($res['code']);
                        echo json_encode([
                            'success' => true,
                            'message' => $res['message'],
                            'data' => [
                                'token' => $token,
                                'user' => [
                                    'id_usuario' => $usuario['id_usuario'],
                                    'email' => $usuario['email'],
                                    'nombre' => $usuario['nombre'],
                                    'rol' => $usuario['rol'],
                                    'saldo' => $usuario['saldo']
                                ]
                            ],
                            'code' => $res['code']
                        ]);
                    } else {
                        http_response_code(500);
                        echo json_encode(['error' => 'Error al recuperar datos del usuario creado']);
                    }
                } else {
                    http_response_code($res['code']);
                    echo json_encode($res);
                }
                break;

            case 'cambiar-password':
                $id = $data['id'] ?? null;
                $old_password = $data['old_password'] ?? null;
                $new_password = $data['new_password'] ?? null;

                if (!$id || !$old_password || !$new_password) {
                    http_response_code(400);
                    echo json_encode(['error' => 'Datos requeridos']);
                    break;
                }

                $res = $model->changePassword($id, $old_password, $new_password);
                http_response_code($res['code']);
                echo json_encode($res);
                break;

            default:
                http_response_code(400);
                echo json_encode(['error' => 'Acción no válida']);
        }
    } else {
        // Crear usuario (POST sin action específica)
        $nombre = $data['nombre'] ?? null;
        $email = $data['email'] ?? null;
        $password = $data['password'] ?? null;
        $telefono = $data['telefono'] ?? '';
        $rol = $data['rol'] ?? 'cliente';

        if (!$nombre || !$email || !$password) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos inválidos']);
            exit;
        }

        $res = $model->create($nombre, $email, $password, $telefono, $rol);
        http_response_code($res['code']);
        echo json_encode($res);
    }
} else if ($method === 'PUT') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (isset($_GET['action']) && $_GET['action'] === 'actualizar') {
        $id = $data['id'] ?? null;
        $nombre = $data['nombre'] ?? null;
        $email = $data['email'] ?? null;
        $telefono = $data['telefono'] ?? '';

        if (!$id || !$nombre || !$email) {
            http_response_code(400);
            echo json_encode(['error' => 'Datos inválidos']);
            exit;
        }

        $res = $model->update($id, $nombre, $email, $telefono);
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
