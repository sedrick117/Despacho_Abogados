<?php
require_once __DIR__ . '/../config/conexion.php';

class FacturasModel {
    private $conn;
    private $clienteIdCol;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
        $this->clienteIdCol = 'id_facturacion';
        $res = $this->conn->query("SHOW COLUMNS FROM clientes_facturacion LIKE 'id_facturacion'");
        if (!$res || $res->num_rows === 0) {
            $this->clienteIdCol = 'id';
        }
    }

    public function getAll() {
        $res = $this->conn->query("
            SELECT f.id_factura, f.id_venta, f.folio, f.uuid, f.total, f.estado, f.fecha_emision,
                   cf.razon_social AS cliente
            FROM facturas f
                 LEFT JOIN clientes_facturacion cf ON f.id_cliente_facturacion = cf.{$this->clienteIdCol}
            ORDER BY f.id_factura DESC
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    public function getById($id) {
        $stmt = $this->conn->prepare("
             SELECT f.id_factura, f.id_venta, f.folio, f.uuid, f.total, f.subtotal, f.impuestos,
                 f.estado, f.xml_path, f.pdf_path, f.fecha_emision,
                 cf.razon_social AS cliente, cf.rfc
            FROM facturas f
                 LEFT JOIN clientes_facturacion cf ON f.id_cliente_facturacion = cf.{$this->clienteIdCol}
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
