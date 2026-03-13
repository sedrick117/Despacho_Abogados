<?php
require_once __DIR__ . '/../config/conexion.php';

class ProductosModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    public function getAll() {
        $res = $this->conn->query(
            "SELECT id_producto, nombre, descripcion, precio, categoria, activo FROM productos"
        );
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getById($id) {
        $stmt = $this->conn->prepare(
            "SELECT id_producto, nombre, descripcion, precio, categoria, activo
             FROM productos WHERE id_producto = ?"
        );
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        return $data
            ? ['success' => true, 'data' => $data, 'code' => 200]
            : ['error' => 'Producto no encontrado', 'code' => 404];
    }

    public function close() {
        $this->conn->close();
    }
}
