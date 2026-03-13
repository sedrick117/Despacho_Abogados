<?php
require_once __DIR__ . '/../config/conexion.php';

class CasosModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    /**
     * Obtener todos los casos
     */
    public function getAll() {
        $res = $this->conn->query("
            SELECT c.id_caso, c.id_venta, c.titulo, c.estado, c.fecha_inicio, c.ultima_actualizacion,
                   v.id_cliente, v.id_abogado,
                   uc.nombre AS cliente, ua.nombre AS abogado
            FROM casos c
            JOIN ventas v ON c.id_venta = v.id_venta
            JOIN clientes cl ON v.id_cliente = cl.id_cliente
            JOIN usuarios uc ON cl.id_cliente = uc.id_usuario
            JOIN abogados a ON v.id_abogado = a.id_abogado
            JOIN usuarios ua ON a.id_abogado = ua.id_usuario
            ORDER BY c.fecha_inicio DESC
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtener caso por ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT c.id_caso, c.id_venta, c.titulo, c.estado, c.fecha_inicio, c.ultima_actualizacion,
                   v.id_cliente, v.id_abogado,
                   uc.nombre AS cliente, ua.nombre AS abogado
            FROM casos c
            JOIN ventas v ON c.id_venta = v.id_venta
            JOIN clientes cl ON v.id_cliente = cl.id_cliente
            JOIN usuarios uc ON cl.id_cliente = uc.id_usuario
            JOIN abogados a ON v.id_abogado = a.id_abogado
            JOIN usuarios ua ON a.id_abogado = ua.id_usuario
            WHERE c.id_caso = ?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        return $data
            ? ['success'=>true, 'data'=>$data, 'code'=>200]
            : ['error'=>'Caso no encontrado', 'code'=>404];
    }

    /**
     * Obtener casos por cliente
     */
    public function getByCliente($id_cliente) {
        $stmt = $this->conn->prepare("
            SELECT c.id_caso, c.id_venta, c.titulo, c.estado, c.fecha_inicio,
                   ua.nombre AS abogado
            FROM casos c
            JOIN ventas v ON c.id_venta = v.id_venta
            JOIN abogados a ON v.id_abogado = a.id_abogado
            JOIN usuarios ua ON a.id_abogado = ua.id_usuario
            WHERE v.id_cliente = ?
            ORDER BY c.fecha_inicio DESC
        ");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Obtener casos por abogado
     */
    public function getByAbogado($id_abogado) {
        $stmt = $this->conn->prepare("
            SELECT c.id_caso, c.id_venta, c.titulo, c.estado, c.fecha_inicio,
                   uc.nombre AS cliente
            FROM casos c
            JOIN ventas v ON c.id_venta = v.id_venta
            JOIN clientes cl ON v.id_cliente = cl.id_cliente
            JOIN usuarios uc ON cl.id_cliente = uc.id_usuario
            WHERE v.id_abogado = ?
            ORDER BY c.fecha_inicio DESC
        ");
        $stmt->bind_param("i", $id_abogado);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Actualizar estado del caso
     */
    public function actualizarEstado($id_caso, $estado) {
        $estados_validos = ['registrado', 'en_revision', 'en_proceso', 'esperando_documentos', 'completado'];

        if (!in_array($estado, $estados_validos)) {
            return ['success'=>false, 'error'=>'Estado inválido', 'code'=>400];
        }

        $stmt = $this->conn->prepare("
            UPDATE casos 
            SET estado = ?
            WHERE id_caso = ?
        ");
        $stmt->bind_param("si", $estado, $id_caso);

        if ($stmt->execute()) {
            return ['success'=>true, 'message'=>'Estado actualizado correctamente', 'code'=>200];
        } else {
            return ['success'=>false, 'error'=>'Error al actualizar estado', 'code'=>500];
        }
    }

    /**
     * Obtener información de reseña de un caso
     */
    public function getResena($id_caso) {
        $stmt = $this->conn->prepare("
            SELECT r.id_reseña, r.puntuacion, r.comentario, r.fecha
            FROM reseñas r
            WHERE r.id_caso = ?
        ");
        $stmt->bind_param("i", $id_caso);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Crear reseña para un caso
     */
    public function crearResena($id_caso, $id_cliente, $id_abogado, $puntuacion, $comentario) {
        if ($puntuacion < 1 || $puntuacion > 5) {
            return ['success'=>false, 'error'=>'La puntuación debe estar entre 1 y 5', 'code'=>400];
        }

        $stmt = $this->conn->prepare("
            INSERT INTO reseñas (id_caso, id_cliente, id_abogado, puntuacion, comentario)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmt->bind_param("iiiis", $id_caso, $id_cliente, $id_abogado, $puntuacion, $comentario);

        if ($stmt->execute()) {
            return [
                'success'=>true,
                'message'=>'Reseña creada correctamente',
                'code'=>201
            ];
        } else {
            return [
                'success'=>false,
                'error'=>'Error al crear la reseña',
                'code'=>500
            ];
        }
    }

    /**
     * Obtener promedio de calificación de un abogado
     */
    public function getCalificacionAbogado($id_abogado) {
        $stmt = $this->conn->prepare("
            SELECT AVG(r.puntuacion) as promedio, COUNT(r.id_reseña) as total_resenas
            FROM reseñas r
            WHERE r.id_abogado = ?
        ");
        $stmt->bind_param("i", $id_abogado);
        $stmt->execute();
        return $stmt->get_result()->fetch_assoc();
    }

    /**
     * Cerrar conexión
     */
    public function close() {
        $this->conn->close();
    }
}
?>
