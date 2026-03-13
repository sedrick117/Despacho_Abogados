<?php
require_once __DIR__ . '/../config/conexion.php';

class FacturasModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    public function getAll() {
        $res = $this->conn->query("
            SELECT f.id_factura, f.fecha, f.total,
                   u.nombre AS cliente
            FROM facturas f
            JOIN usuarios u ON f.id_cliente = u.id_usuario
        ");
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT f.id_factura, f.fecha, f.total,
                   u.nombre AS cliente
            FROM facturas f
            JOIN usuarios u ON f.id_cliente = u.id_usuario
            WHERE f.id_factura=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        return $data
            ? ['success'=>true,'data'=>$data,'code'=>200]
            : ['error'=>'Factura no encontrada','code'=>404];
    }
}
