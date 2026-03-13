<?php
require_once __DIR__ . '/../config/conexion.php';

class FacturacionModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    /**
     * Obtener datos de facturación de un usuario
     */
    public function getByUsuario($id_usuario) {
        $stmt = $this->conn->prepare("
            SELECT * FROM clientes_facturacion 
            WHERE id_usuario = ?
        ");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = $result->fetch_assoc();

        return $data 
            ? ['success' => true, 'data' => $data, 'code' => 200]
            : ['success' => false, 'error' => 'Datos de facturación no encontrados', 'code' => 404];
    }

    /**
     * Crear o actualizar datos de facturación
     */
    public function guardar($id_usuario, $datos) {
        // Verificar si ya existe registro
        $stmt = $this->conn->prepare("SELECT id_facturacion FROM clientes_facturacion WHERE id_usuario = ?");
        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();

        if ($existe) {
            return $this->actualizar($existe['id_facturacion'], $datos);
        } else {
            return $this->crear($id_usuario, $datos);
        }
    }

    /**
     * Crear nuevos datos de facturación
     */
    private function crear($id_usuario, $datos) {
        $stmt = $this->conn->prepare("
            INSERT INTO clientes_facturacion (
                id_usuario, rfc, razon_social, correo, telefono,
                calle, numero_ext, numero_int, colonia, municipio,
                estado, pais, cp, regimen, uso_cfdi
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");

        $stmt->bind_param(
            "isssssssssssss",
            $id_usuario,
            $datos['rfc'] ?? null,
            $datos['razon_social'] ?? null,
            $datos['correo'] ?? null,
            $datos['telefono'] ?? null,
            $datos['calle'] ?? null,
            $datos['numero_ext'] ?? null,
            $datos['numero_int'] ?? null,
            $datos['colonia'] ?? null,
            $datos['municipio'] ?? null,
            $datos['estado'] ?? null,
            $datos['pais'] ?? 'México',
            $datos['cp'] ?? null,
            $datos['regimen'] ?? 'Régimen General',
            $datos['uso_cfdi'] ?? 'G03'
        );

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Datos de facturación guardados exitosamente',
                'data' => ['id_facturacion' => $this->conn->insert_id],
                'code' => 201
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error al guardar datos de facturación: ' . $stmt->error,
                'code' => 500
            ];
        }
    }

    /**
     * Actualizar datos de facturación existentes
     */
    private function actualizar($id_facturacion, $datos) {
        $campos = [];
        $valores = [];
        $tipos = '';

        foreach ($datos as $campo => $valor) {
            if ($campo !== 'id_usuario') {
                $campos[] = "$campo = ?";
                $valores[] = $valor;
                $tipos .= 's';
            }
        }

        if (empty($campos)) {
            return [
                'success' => false,
                'error' => 'No hay datos para actualizar',
                'code' => 400
            ];
        }

        $query = "UPDATE clientes_facturacion SET " . implode(', ', $campos) . " WHERE id_facturacion = ?";
        $stmt = $this->conn->prepare($query);

        $valores[] = $id_facturacion;
        $tipos .= 'i';

        $stmt->bind_param($tipos, ...$valores);

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Datos de facturación actualizados exitosamente',
                'code' => 200
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error al actualizar datos: ' . $stmt->error,
                'code' => 500
            ];
        }
    }

    /**
     * Obtener todos los registros de facturación (admin)
     */
    public function getAll() {
        $result = $this->conn->query("
            SELECT cf.*, u.nombre, u.email 
            FROM clientes_facturacion cf
            JOIN usuarios u ON cf.id_usuario = u.id_usuario
            ORDER BY cf.razon_social
        ");

        return $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Eliminar datos de facturación
     */
    public function eliminar($id_facturacion) {
        $stmt = $this->conn->prepare("DELETE FROM clientes_facturacion WHERE id_facturacion = ?");
        $stmt->bind_param("i", $id_facturacion);

        if ($stmt->execute()) {
            return [
                'success' => true,
                'message' => 'Datos de facturación eliminados',
                'code' => 200
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error al eliminar',
                'code' => 500
            ];
        }
    }

    public function close() {
        $this->conn->close();
    }
}
?>
