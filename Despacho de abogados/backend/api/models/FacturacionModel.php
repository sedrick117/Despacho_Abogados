<?php
require_once __DIR__ . '/../config/conexion.php';

class FacturacionModel {
    private $conn;

    public function __construct() {
        $this->conn = Conexion::conectar();
    }

    /**
     * Obtener datos de facturación de un usuario
     */
    public function getByUsuario($id_usuario) {
        try {
            $stmt = $this->conn->prepare("
                SELECT * FROM clientes_facturacion 
                WHERE id_usuario = ?
            ");
            $stmt->execute([$id_usuario]);
            $data = $stmt->fetch(PDO::FETCH_ASSOC);

            return $data 
                ? ['success' => true, 'data' => $data, 'code' => 200]
                : ['success' => false, 'error' => 'Datos de facturación no encontrados', 'code' => 404];
        } catch (PDOException $e) {
            return ['success' => false, 'error' => 'Error en consulta: ' . $e->getMessage(), 'code' => 500];
        }
    }

    /**
     * Crear o actualizar datos de facturación
     */
    public function guardar($id_usuario, $datos) {
        try {
            // Verificar si ya existe registro
            $stmt = $this->conn->prepare("SELECT id_facturacion FROM clientes_facturacion WHERE id_usuario = ?");
            $stmt->execute([$id_usuario]);
            $existe = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existe) {
                return $this->actualizar($existe['id_facturacion'], $datos);
            } else {
                return $this->crear($id_usuario, $datos);
            }
        } catch (PDOException $e) {
            return ['success' => false, 'error' => 'Error al verificar existencia: ' . $e->getMessage(), 'code' => 500];
        }
    }

    /**
     * Crear nuevos datos de facturación
     */
    private function crear($id_usuario, $datos) {
        try {
            $stmt = $this->conn->prepare("
                INSERT INTO clientes_facturacion (
                    id_usuario, rfc, razon_social, correo, telefono,
                    calle, numero_ext, numero_int, colonia, municipio,
                    estado, pais, cp, regimen, uso_cfdi
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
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
            ]);

            return [
                'success' => true,
                'message' => 'Datos de facturación guardados exitosamente',
                'data' => ['id_facturacion' => $this->conn->lastInsertId()],
                'code' => 201
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al guardar datos de facturación: ' . $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Actualizar datos de facturación existentes
     */
    private function actualizar($id_facturacion, $datos) {
        try {
            $campos = [];
            $valores = [];

            foreach ($datos as $campo => $valor) {
                if ($campo !== 'id_usuario' && $campo !== 'id_facturacion') {
                    $campos[] = "$campo = ?";
                    $valores[] = $valor;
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
            $stmt->execute($valores);

            return [
                'success' => true,
                'message' => 'Datos de facturación actualizados exitosamente',
                'code' => 200
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al actualizar datos: ' . $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Obtener todos los registros de facturación (admin)
     */
    public function getAll() {
        try {
            $stmt = $this->conn->query("
                SELECT cf.*, u.nombre, u.email 
                FROM clientes_facturacion cf
                JOIN usuarios u ON cf.id_usuario = u.id_usuario
                ORDER BY cf.razon_social
            ");

            return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (PDOException $e) {
            error_log('Error en FacturacionModel::getAll: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Eliminar datos de facturación
     */
    public function eliminar($id_facturacion) {
        try {
            $stmt = $this->conn->prepare("DELETE FROM clientes_facturacion WHERE id_facturacion = ?");
            $stmt->execute([$id_facturacion]);

            return [
                'success' => true,
                'message' => 'Datos de facturación eliminados',
                'code' => 200
            ];
        } catch (PDOException $e) {
            return [
                'success' => false,
                'error' => 'Error al eliminar: ' . $e->getMessage(),
                'code' => 500
            ];
        }
    }

    public function close() {
        $this->conn = null;
    }
}
?>
