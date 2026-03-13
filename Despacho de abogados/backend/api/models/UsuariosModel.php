<?php
require_once __DIR__ . '/../config/conexion.php';

class UsuariosModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    /**
     * Obtener todos los usuarios
     */
    public function getAll() {
        $res = $this->conn->query("
            SELECT id_usuario, nombre, email, telefono, rol, fecha_creacion
            FROM usuarios
            WHERE rol != 'admin'
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtener usuario por ID
     */
    public function getById($id) {
        // Traemos siempre el saldo real desde la tabla clientes (COALESCE a 0)
        $stmt = $this->conn->prepare("
            SELECT u.id_usuario, u.nombre, u.email, u.telefono, u.rol,
                   IF(u.rol = 'cliente', COALESCE(c.saldo, 0), 0) as saldo,
                   u.fecha_creacion
            FROM usuarios u
            LEFT JOIN clientes c ON u.id_usuario = c.id_cliente
            WHERE u.id_usuario = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        if ($data && $data['rol'] === 'cliente') {
            // sincronizar columna usuarios.saldo para mantener consistencia
            $this->syncSaldoWithClientes($id);
            // refrescar el valor obtenido ya que pudo haberse actualizado
            $data['saldo'] = $this->getSaldo($id);
        }

        return $data
            ? ['success'=>true,'data'=>$data,'code'=>200]
            : ['error'=>'Usuario no encontrado','code'=>404];
    }

    /**
     * Obtener usuario por email
     */
    public function getByEmail($email) {
        $stmt = $this->conn->prepare("
            SELECT u.id_usuario, u.nombre, u.email, u.telefono, u.rol, 
                   IF(u.rol = 'cliente', COALESCE(c.saldo, 0), 0) as saldo,
                   u.fecha_creacion, u.password
            FROM usuarios u
            LEFT JOIN clientes c ON u.id_usuario = c.id_cliente
            WHERE u.email = ?
        ");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();
        if ($data && $data['rol'] === 'cliente') {
            $this->syncSaldoWithClientes($data['id_usuario']);
            $data['saldo'] = $this->getSaldo($data['id_usuario']);
        }
        return $data;
    }

    /**
     * Crear nuevo usuario
     */

    /**
     * Recupera el saldo actual de la tabla clientes (0 si no existe)
     */
    public function getSaldo($id_cliente) {
        $stmt = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ?");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        return $row ? floatval($row['saldo']) : 0.0;
    }

    /**
     * Sincroniza la columna usuarios.saldo con el valor real de clientes.saldo
     * (se usa tras modificaciones en ventas, etc.)
     */
    public function syncSaldoWithClientes($id_cliente) {
        $saldo = $this->getSaldo($id_cliente);
        $stmt = $this->conn->prepare("UPDATE usuarios SET saldo = ? WHERE id_usuario = ?");
        $stmt->bind_param("di", $saldo, $id_cliente);
        $stmt->execute();
        $stmt->close();
        return $saldo;
    }
    public function create($nombre, $email, $password, $telefono, $rol, $saldo = 0) {
        // Validar nombre
        $name_validation = $this->validateName($nombre);
        if (!$name_validation['valid']) {
            return ['success'=>false, 'error'=>$name_validation['error'], 'code'=>400];
        }

        // Validar email
        $email_validation = $this->validateEmail($email);
        if (!$email_validation['valid']) {
            return ['success'=>false, 'error'=>$email_validation['error'], 'code'=>400];
        }

        // Validar contraseña
        $password_validation = $this->validatePassword($password);
        if (!$password_validation['valid']) {
            return ['success'=>false, 'error'=>$password_validation['error'], 'code'=>400];
        }

        // Validar teléfono si no está vacío
        if (!empty($telefono)) {
            $phone_validation = $this->validatePhone($telefono);
            if (!$phone_validation['valid']) {
                return ['success'=>false, 'error'=>$phone_validation['error'], 'code'=>400];
            }
        }

        // Verificar si el email ya existe
        $Usuario_existe = $this->getByEmail($email);
        if ($Usuario_existe) {
            return ['success'=>false, 'error'=>'El email ya está registrado', 'code'=>400];
        }

        // Hash de contraseña
        $password_hash = password_hash($password, PASSWORD_DEFAULT);

        $saldo_base = is_numeric($saldo) ? floatval($saldo) : 0.0;
        $stmt = $this->conn->prepare("
            INSERT INTO usuarios (nombre, email, password, telefono, rol, saldo)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("sssssd", $nombre, $email, $password_hash, $telefono, $rol, $saldo_base);

        if ($stmt->execute()) {
            $usuario_id = $this->conn->insert_id;

            // Si es abogado, crear registro en tabla abogados
            if ($rol === 'abogado') {
                $stmt2 = $this->conn->prepare("
                    INSERT INTO abogados (id_abogado, especialidad, experiencia_anos, esta_disponible)
                    VALUES (?, 'General', 0, TRUE)
                ");
                $stmt2->bind_param("i", $usuario_id);
                $stmt2->execute();
            }
            // Si es cliente, crear registro en tabla clientes CON SALDO personalizado
            else if ($rol === 'cliente') {
                $stmt2 = $this->conn->prepare("
                    INSERT INTO clientes (id_cliente, saldo)
                    VALUES (?, ?)
                ");
                $stmt2->bind_param("id", $usuario_id, $saldo_base);
                $stmt2->execute();
                error_log("[UsuariosModel] Cliente creado con ID: $usuario_id, saldo inicial: $saldo_base");
            }

            return [
                'success'=>true,
                'message'=>'Usuario registrado correctamente',
                'data'=>['id_usuario'=>$usuario_id],
                'code'=>201
            ];
        } else {
            return ['success'=>false, 'error'=>'Error al registrar usuario', 'code'=>500];
        }
    }

    /**
     * Verificar contraseña
     */
    public function verifyPassword($email, $password) {
        $usuario = $this->getByEmail($email);
        
        if (!$usuario) {
            return ['success'=>false, 'error'=>'Usuario no encontrado', 'code'=>404];
        }

        if (password_verify($password, $usuario['password'])) {
            // Retornar datos sin la contraseña
            unset($usuario['password']);
            return ['success'=>true, 'data'=>$usuario, 'code'=>200];
        } else {
            return ['success'=>false, 'error'=>'Contraseña incorrecta', 'code'=>401];
        }
    }

    /**
     * Actualizar usuario
     */
    public function update($id, $nombre, $email, $telefono) {
        $stmt = $this->conn->prepare("
            UPDATE usuarios 
            SET nombre=?, email=?, telefono=?
            WHERE id_usuario=?
        ");
        $stmt->bind_param("sssi", $nombre, $email, $telefono, $id);

        if ($stmt->execute()) {
            return ['success'=>true, 'message'=>'Usuario actualizado', 'code'=>200];
        } else {
            return ['success'=>false, 'error'=>'Error al actualizar usuario', 'code'=>500];
        }
    }

    /**
     * Cambiar contraseña
     */
    public function changePassword($id, $old_password, $new_password) {
        $stmt = $this->conn->prepare("SELECT password FROM usuarios WHERE id_usuario=?");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        if (!$result || !password_verify($old_password, $result['password'])) {
            return ['success'=>false, 'error'=>'Contraseña actual incorrecta', 'code'=>401];
        }

        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $stmt2 = $this->conn->prepare("UPDATE usuarios SET password=? WHERE id_usuario=?");
        $stmt2->bind_param("si", $new_password_hash, $id);

        if ($stmt2->execute()) {
            return ['success'=>true, 'message'=>'Contraseña actualizada', 'code'=>200];
        } else {
            return ['success'=>false, 'error'=>'Error al cambiar contraseña', 'code'=>500];
        }
    }

    /**
     * Obtener abogados disponibles
     */
    public function getAbogados() {
        $res = $this->conn->query("
            SELECT u.id_usuario, u.nombre, u.email, u.telefono,
                   a.especialidad, a.experiencia_anos, a.perfil_profesional
            FROM usuarios u
            JOIN abogados a ON u.id_usuario = a.id_abogado
            WHERE u.rol = 'abogado' AND a.esta_disponible = TRUE
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtener clientes
     */
    public function getClientes() {
        // devolvemos el saldo real de la tabla clientes para cada cliente
        $res = $this->conn->query("
            SELECT u.id_usuario, u.nombre, u.email, u.telefono,
                   c.direccion, c.rfc,
                   COALESCE(c.saldo, 0) AS saldo
            FROM usuarios u
            JOIN clientes c ON u.id_usuario = c.id_cliente
            WHERE u.rol = 'cliente'
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Validar formato de email
     */
    public function validateEmail($email) {
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['valid' => false, 'error' => 'Email no válido'];
        }
        return ['valid' => true];
    }

    /**
     * Validar complejidad de contraseña
     * Requiere: min 8 caracteres, mayúscula, número, símbolo
     */
    public function validatePassword($password) {
        if (strlen($password) < 8) {
            return ['valid' => false, 'error' => 'Contraseña debe tener al menos 8 caracteres'];
        }

        if (!preg_match('/[A-Z]/', $password)) {
            return ['valid' => false, 'error' => 'Contraseña debe contener mayúsculas'];
        }

        if (!preg_match('/[a-z]/', $password)) {
            return ['valid' => false, 'error' => 'Contraseña debe contener minúsculas'];
        }

        if (!preg_match('/[0-9]/', $password)) {
            return ['valid' => false, 'error' => 'Contraseña debe contener números'];
        }

        if (!preg_match('/[!@#$%^&*()_+\-\=\[\]{};:\'",.<>?\\/]/', $password)) {
            return ['valid' => false, 'error' => 'Contraseña debe contener un símbolo especial (!@#$%^&*)'];
        }

        return ['valid' => true];
    }

    /**
     * Validar formato de teléfono
     */
    public function validatePhone($phone) {
        // Acepta formatos: 10-10 dígitos, con guiones o espacios opcionales
        if (!preg_match('/^[\d\s\-\+\(\)]{10,15}$/', $phone)) {
            return ['valid' => false, 'error' => 'Teléfono no válido'];
        }

        // Verificar que al menos tenga 10 dígitos
        $digits = preg_replace('/[^\d]/', '', $phone);
        if (strlen($digits) < 10) {
            return ['valid' => false, 'error' => 'Teléfono debe tener al menos 10 dígitos'];
        }

        return ['valid' => true];
    }

    /**
     * Validar formato de RFC
     * RFC mexicano: 13 o 18 caracteres
     */
    public function validateRFC($rfc) {
        $rfc = strtoupper(trim($rfc));

        // RFC válido: 13 caracteres (básico) o 18 caracteres (con homoclave)
        if (!preg_match('/^[A-ZÑ&]{3,4}\d{6}[A-V0-9]{3}[0-9]{0,3}$/', $rfc)) {
            return ['valid' => false, 'error' => 'RFC no válido'];
        }

        return ['valid' => true];
    }

    /**
     * Validar nombre (no vacío, solo letras y espacios)
     */
    public function validateName($name) {
        $name = trim($name);

        if (empty($name)) {
            return ['valid' => false, 'error' => 'El nombre no puede estar vacío'];
        }

        if (strlen($name) < 3) {
            return ['valid' => false, 'error' => 'El nombre debe tener al menos 3 caracteres'];
        }

        if (strlen($name) > 100) {
            return ['valid' => false, 'error' => 'El nombre no puede exceder 100 caracteres'];
        }

        return ['valid' => true];
    }

    /**
     * Cerrar conexión
     */
    public function close() {
        $this->conn->close();
    }
}
