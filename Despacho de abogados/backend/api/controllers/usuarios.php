<?php
header('Content-Type: application/json; charset=utf-8');
require_once __DIR__ . '/../models/UsuariosModel.php';
require_once __DIR__ . '/../config/JwtHandler.php';
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/../lib/DiagnosticLogger.php';

if (empty($_SERVER['REQUEST_ID'])) {
    $_SERVER['REQUEST_ID'] = $_SERVER['HTTP_X_REQUEST_ID'] ?? ('req_' . bin2hex(random_bytes(6)) . '_' . time());
}
header('X-Request-ID: ' . $_SERVER['REQUEST_ID']);

DiagnosticLogger::boot('controllers/usuarios.php');
DiagnosticLogger::logRequestStart();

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

            case 'saldo':
                $token = $jwt->getTokenFromHeader();
                if (!$token) {
                    http_response_code(401);
                    DiagnosticLogger::logHttpResult(401, 'Saldo sin token', [
                        'action' => 'saldo',
                        'suggested_solution' => 'Incluir Authorization: Bearer <token> en la solicitud.',
                        'review_files' => ['frontend/js/auth.js', 'backend/api/controllers/usuarios.php']
                    ]);
                    echo json_encode(['success' => false, 'error' => 'Token no proporcionado']);
                    break;
                }

                $verification = $jwt->verifyToken($token);
                if (!$verification['valid']) {
                    http_response_code(401);
                    DiagnosticLogger::logHttpResult(401, 'Saldo con token inválido', [
                        'action' => 'saldo',
                        'jwt_error' => $verification['error'] ?? null,
                        'suggested_solution' => 'Renovar sesión del usuario y validar expiración/revocación del token.',
                        'review_files' => ['backend/api/config/JwtHandler.php', 'frontend/js/auth.js']
                    ]);
                    echo json_encode(['success' => false, 'error' => $verification['error'] ?? 'Token inválido']);
                    break;
                }

                $idUsuario = intval($verification['payload']['id_usuario'] ?? 0);
                if ($idUsuario <= 0) {
                    http_response_code(401);
                    DiagnosticLogger::logHttpResult(401, 'Saldo sin id_usuario en token', [
                        'action' => 'saldo',
                        'suggested_solution' => 'Revisar payload JWT al generar token en login/registro.',
                        'review_files' => ['backend/api/controllers/usuarios.php', 'backend/api/config/JwtHandler.php']
                    ]);
                    echo json_encode(['success' => false, 'error' => 'Token sin id_usuario válido']);
                    break;
                }

                $userRes = $model->getById($idUsuario);
                if (!($userRes['success'] ?? false)) {
                    http_response_code($userRes['code'] ?? 404);
                    DiagnosticLogger::logHttpResult((int)($userRes['code'] ?? 404), 'Saldo usuario no encontrado', [
                        'action' => 'saldo',
                        'id_usuario' => $idUsuario,
                        'suggested_solution' => 'Verificar existencia de usuario y consistencia entre tabla usuarios y token JWT.',
                        'review_files' => ['backend/api/models/UsuariosModel.php', 'backend/api/controllers/usuarios.php']
                    ]);
                    echo json_encode(['success' => false, 'error' => $userRes['error'] ?? 'Usuario no encontrado']);
                    break;
                }

                $saldo = isset($userRes['data']['saldo']) ? floatval($userRes['data']['saldo']) : 0.0;
                http_response_code(200);
                echo json_encode(['success' => true, 'saldo' => $saldo]);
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
    if (!is_array($data)) {
        $data = [];
    }

    if (isset($_GET['action'])) {
        switch ($_GET['action']) {
            case 'login':
                $email = $data['email'] ?? null;
                $password = $data['password'] ?? null;

                if (!$email || !$password) {
                    http_response_code(400);
                    DiagnosticLogger::logHttpResult(400, 'Login con datos incompletos', [
                        'action' => 'login',
                        'email_provided' => !empty($email),
                        'password_provided' => !empty($password),
                        'suggested_solution' => 'Enviar email y contraseña desde el formulario de login.',
                        'review_files' => ['frontend/js/login.js', 'backend/api/controllers/usuarios.php']
                    ]);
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

                    registrarIntentoLogin($user_data['id_usuario'] ?? null, $email, true);
                    DiagnosticLogger::logAuthEvent('login_success', [
                        'id_usuario' => $user_data['id_usuario'] ?? null,
                        'email' => $email,
                        'rol' => $user_data['rol'] ?? null,
                        'file' => 'controllers/usuarios.php'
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
                    registrarIntentoLogin(null, $email, false);
                    DiagnosticLogger::logAuthEvent('login_failed', [
                        'email' => $email,
                        'error' => $res['error'] ?? 'Credenciales inválidas',
                        'suggested_solution' => 'Validar credenciales, estado de usuario y hash de contraseña.',
                        'review_files' => ['backend/api/models/UsuariosModel.php', 'frontend/js/login.js']
                    ]);
                    DiagnosticLogger::logHttpResult((int)$res['code'], 'Login rechazado', [
                        'action' => 'login',
                        'email' => $email,
                        'review_files' => ['backend/api/models/UsuariosModel.php', 'backend/api/controllers/usuarios.php']
                    ]);
                    http_response_code($res['code']);
                    echo json_encode($res);
                }
                break;

            case 'logout':
                $token = $jwt->getTokenFromHeader();
                if (!$token) {
                    http_response_code(400);
                    DiagnosticLogger::logHttpResult(400, 'Logout sin token', [
                        'action' => 'logout',
                        'suggested_solution' => 'Enviar token JWT activo en header Authorization.',
                        'review_files' => ['frontend/js/auth.js', 'backend/api/controllers/usuarios.php']
                    ]);
                    echo json_encode(['success' => false, 'error' => 'Token no proporcionado']);
                    break;
                }

                $revoked = $jwt->revokeToken($token, 'logout');
                DiagnosticLogger::logAuthEvent('logout', [
                    'revoked' => $revoked,
                    'action' => 'logout'
                ]);

                http_response_code(200);
                echo json_encode([
                    'success' => true,
                    'message' => 'Sesión cerrada',
                    'revoked' => $revoked
                ]);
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
                    DiagnosticLogger::logHttpResult(400, 'Registro con datos inválidos', [
                        'action' => 'registro',
                        'rol' => $rol,
                        'suggested_solution' => 'Validar nombre/email/password y rol permitido antes de enviar.',
                        'review_files' => ['frontend/js/login.js', 'backend/api/controllers/usuarios.php']
                    ]);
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
                        DiagnosticLogger::logHttpResult(500, 'Registro creado pero no recuperado', [
                            'action' => 'registro',
                            'email' => $email,
                            'suggested_solution' => 'Revisar consulta getByEmail y transacción de creación de usuario.',
                            'review_files' => ['backend/api/models/UsuariosModel.php', 'backend/api/controllers/usuarios.php']
                        ]);
                        echo json_encode(['error' => 'Error al recuperar datos del usuario creado']);
                    }
                } else {
                    DiagnosticLogger::logHttpResult((int)$res['code'], 'Registro rechazado', [
                        'action' => 'registro',
                        'email' => $email,
                        'error' => $res['error'] ?? null,
                        'review_files' => ['backend/api/models/UsuariosModel.php', 'frontend/js/login.js']
                    ]);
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

function registrarIntentoLogin($id_usuario, $email, $success) {
    global $conexion;

    static $auditTableAvailable = null;
    if ($auditTableAvailable === null) {
        $check = $conexion->query("SHOW TABLES LIKE 'auth_login_attempts'");
        $auditTableAvailable = $check && $check->num_rows > 0;
    }

    if (!$auditTableAvailable) {
        return;
    }

    $ip = $_SERVER['REMOTE_ADDR'] ?? null;
    $ua = $_SERVER['HTTP_USER_AGENT'] ?? null;
    $success_flag = $success ? 1 : 0;

    if ($id_usuario === null) {
        $stmt = $conexion->prepare(
            "INSERT INTO auth_login_attempts (id_usuario, email, ip_address, user_agent, success)
             VALUES (NULL, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            return;
        }

        $stmt->bind_param("sssi", $email, $ip, $ua, $success_flag);
        $stmt->execute();
        $stmt->close();
        return;
    }

    $id_usuario_int = intval($id_usuario);

    $stmt = $conexion->prepare(
        "INSERT INTO auth_login_attempts (id_usuario, email, ip_address, user_agent, success)
         VALUES (?, ?, ?, ?, ?)"
    );

    if (!$stmt) {
        return;
    }

    $stmt->bind_param("isssi", $id_usuario_int, $email, $ip, $ua, $success_flag);
    $stmt->execute();
    $stmt->close();
}
?>
