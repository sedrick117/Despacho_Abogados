<?php
require_once __DIR__ . '/../config/conexion.php';

class TramitesModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    public function getAll() {
        $res = $this->conn->query("
            SELECT id_tramite, nombre, descripcion, precio, activo
            FROM tramites
        ");
        return $res->fetch_all(MYSQLI_ASSOC);
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT id_tramite, nombre, descripcion, precio, activo
            FROM tramites WHERE id_tramite=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        return $data
            ? ['success'=>true,'data'=>$data,'code'=>200]
            : ['error'=>'Trámite no encontrado','code'=>404];
    }
}
