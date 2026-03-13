<?php
require_once __DIR__ . '/../config/conexion.php';

class VentasModel {
    private $conn;

    public function __construct() {
        $this->conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->conn->set_charset(DB_ENCODE);
    }

    /**
     * Obtener todas las ventas
     */
    public function getAll() {
        $res = $this->conn->query("
            SELECT v.id_venta, v.id_cliente, v.id_abogado, v.total, v.pagado, v.fecha,
                   uc.nombre AS cliente, ua.nombre AS abogado
            FROM ventas v
            JOIN clientes c ON v.id_cliente = c.id_cliente
            JOIN usuarios uc ON c.id_cliente = uc.id_usuario
            JOIN abogados a ON v.id_abogado = a.id_abogado
            JOIN usuarios ua ON a.id_abogado = ua.id_usuario
            ORDER BY v.fecha DESC
        ");
        return $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    }

    /**
     * Obtener venta por ID
     */
    public function getById($id) {
        $stmt = $this->conn->prepare("
            SELECT v.id_venta, v.id_cliente, v.id_abogado, v.total, v.pagado, v.fecha,
                   uc.nombre AS cliente, ua.nombre AS abogado
            FROM ventas v
            JOIN clientes c ON v.id_cliente = c.id_cliente
            JOIN usuarios uc ON c.id_cliente = uc.id_usuario
            JOIN abogados a ON v.id_abogado = a.id_abogado
            JOIN usuarios ua ON a.id_abogado = ua.id_usuario
            WHERE v.id_venta=?
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $data = $stmt->get_result()->fetch_assoc();

        return $data
            ? ['success'=>true, 'data'=>$data, 'code'=>200]
            : ['error'=>'Venta no encontrada', 'code'=>404];
    }

    /**
     * Obtener ventas por cliente
     */
    public function getByCliente($id_cliente) {
        $stmt = $this->conn->prepare("
            SELECT v.id_venta, v.id_cliente, v.id_abogado, v.total, v.pagado, v.estatus, v.fecha,
                   u.nombre AS abogado
            FROM ventas v
            LEFT JOIN usuarios u ON v.id_abogado = u.id_usuario
            WHERE v.id_cliente=? AND v.estatus <> 'CANCELADA'
            ORDER BY v.fecha DESC
        ");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        // debug log para identificar si la consulta regresa filas
        error_log("[VentasModel] getByCliente($id_cliente) regresó " . count($results) . " filas");
        return $results;
    }

    /**
     * Obtener ventas por abogado
     */
    public function getByAbogado($id_abogado) {
        $stmt = $this->conn->prepare("
            SELECT v.id_venta, v.id_cliente, v.total, v.pagado, v.fecha,
                   uc.nombre AS cliente
            FROM ventas v
            JOIN clientes c ON v.id_cliente = c.id_cliente
            JOIN usuarios uc ON c.id_cliente = uc.id_usuario
            WHERE v.id_abogado=?
            ORDER BY v.fecha DESC
        ");
        $stmt->bind_param("i", $id_abogado);
        $stmt->execute();
        return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    }

    /**
     * Crear nueva venta - CON VALIDACIÓN Y DESCUENTO DE SALDO
     */
    public function create($id_cliente, $id_abogado, $id_metodo_pago, $servicios = []) {
        $this->conn->begin_transaction();

        try {
            // Calcular total de items (servicios/trámites/productos) (considera cantidad)
            $total = 0;
            foreach ($servicios as $servicio) {
                $qty = $servicio['cantidad'] ?? 1;
                $total += ($servicio['precio'] ?? 0) * $qty;
            }

            // VERIFICAR SALDO CON LOCK (FOR UPDATE) - Evita condiciones de carrera
            $stmtCheck = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ? FOR UPDATE");
            $stmtCheck->bind_param("i", $id_cliente);
            $stmtCheck->execute();
            $row = $stmtCheck->get_result()->fetch_assoc();
            
            if (!$row) {
                throw new Exception("Cliente no encontrado");
            }
            
            $saldo_actual = (float) $row['saldo'];
            if ($saldo_actual < $total) {
                throw new Exception("Saldo insuficiente. Saldo actual: $" . number_format($saldo_actual, 2) . ", Required: $" . number_format($total, 2));
            }

            // DESCONTAR SALDO DE TABLA CLIENTES
            $stmtUpdateSaldo = $this->conn->prepare("UPDATE clientes SET saldo = saldo - ? WHERE id_cliente = ?");
            $stmtUpdateSaldo->bind_param("di", $total, $id_cliente);
            $stmtUpdateSaldo->execute();

            // sincronizar columna usuarios.saldo
            $stmtSync = $this->conn->prepare("UPDATE usuarios u JOIN clientes c ON u.id_usuario = c.id_cliente SET u.saldo = c.saldo WHERE c.id_cliente = ?");
            $stmtSync->bind_param("i", $id_cliente);
            $stmtSync->execute();
            $stmtSync->close();

            // Insertar venta
            $stmt = $this->conn->prepare("
                INSERT INTO ventas (id_cliente, id_abogado, id_metodo_pago, total, pagado)
                VALUES (?, ?, ?, ?, FALSE)
            ");
            $stmt->bind_param("iiid", $id_cliente, $id_abogado, $id_metodo_pago, $total);
            $stmt->execute();

            $venta_id = $this->conn->insert_id;

            // Insertar detalles en tabla genérica de producto (servicio/trámite tratados como producto)
            $stmtProd = $this->conn->prepare("INSERT INTO venta_detalle_producto (id_venta, id_producto, precio_unitario, cantidad) VALUES (?, ?, ?, ?)");
            if (!$stmtProd) {
                throw new Exception('Error preparando statement detalle: ' . $this->conn->error);
            }

            foreach ($servicios as $servicio) {
                $qty = $servicio['cantidad'] ?? 1;
                // determinar id del producto (servicio/trámite se envían como id_producto)
                $prodId = $servicio['id_producto'] ?? null;
                if (!$prodId && isset($servicio['id_servicio'])) {
                    $prodId = $servicio['id_servicio'];
                }
                if (!$prodId) {
                    continue; // nada que insertar
                }
                if (!$stmtProd->bind_param("iidi", $venta_id, $prodId, $servicio['precio'], $qty)) {
                    throw new Exception('Error bind_param detalle: ' . $this->conn->error);
                }
                if (!$stmtProd->execute()) {
                    throw new Exception('Error al insertar detalle de venta: ' . $this->conn->error);
                }

                // Verificar y reducir stock si tenemos id de producto (servicio o producto genérico)
                if ($prodId !== null) {
                    // bloquear fila para evitar condiciones de carrera
                    $stmtCheck = $this->conn->prepare(
                        "SELECT stock FROM productos WHERE id_producto = ? FOR UPDATE"
                    );
                    $stmtCheck->bind_param("i", $prodId);
                    $stmtCheck->execute();
                    $row = $stmtCheck->get_result()->fetch_assoc();
                    $available = $row['stock'] ?? 0;

                    if ($available < $qty) {
                        throw new Exception("Stock insuficiente para el producto ID {$prodId}");
                    }

                    $stmtStock = $this->conn->prepare(
                        "UPDATE productos SET stock = stock - ? WHERE id_producto = ?"
                    );
                    $stmtStock->bind_param("ii", $qty, $prodId);
                    $stmtStock->execute();
                }
            }

            $this->conn->commit();

            // Obtener saldo actualizado DESPUÉS de la transacción (de tabla clientes)
            $stmtFinalSaldo = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ?");
            $stmtFinalSaldo->bind_param("i", $id_cliente);
            $stmtFinalSaldo->execute();
            $resultFinal = $stmtFinalSaldo->get_result();
            $rowFinal = $resultFinal->fetch_assoc();
            $stmtFinalSaldo->close();
            
            $saldo_actualizado = $rowFinal ? (float) $rowFinal['saldo'] : (float)$saldo_actual - $total;

            error_log("[VentasModel] create OK: venta=$venta_id, cliente=$id_cliente, total=$total, saldo_final=$saldo_actualizado");

            return [
                'success' => true,
                'message' => 'Venta creada correctamente',
                'data' => [
                    'id_venta' => $venta_id,
                    'id_cliente' => $id_cliente,
                    'saldo_actualizado' => $saldo_actualizado
                ],
                'code' => 201
            ];
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("[VentasModel] create ERROR: " . $e->getMessage());
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Procesar pago de venta
     */
    public function procesarPago($id_venta) {
        // Actualizar estado de pago
        $stmt = $this->conn->prepare("
            UPDATE ventas 
            SET pagado = TRUE 
            WHERE id_venta = ?
        ");
        $stmt->bind_param("i", $id_venta);

        if ($stmt->execute()) {
            // El trigger automáticamente creará un caso cuando pagado = TRUE
            return [
                'success' => true,
                'message' => 'Pago procesado correctamente',
                'code' => 200
            ];
        } else {
            return [
                'success' => false,
                'error' => 'Error al procesar el pago',
                'code' => 500
            ];
        }
    }

    /**
     * Cancelar venta: restaura stock, actualiza estatus Y REGRESA SALDO
     */
    public function cancelarVenta($id_venta) {
        try {
            // 1. Obtener datos de la venta PRIMERO (sin transacción)
            $stmtCheck = $this->conn->prepare("SELECT estatus, id_cliente, total FROM ventas WHERE id_venta = ?");
            $stmtCheck->bind_param("i", $id_venta);
            $stmtCheck->execute();
            $resultCheck = $stmtCheck->get_result();
            $row = $resultCheck->fetch_assoc();
            $stmtCheck->close();
            
            if (!$row) {
                return ['success' => false, 'error' => 'Venta no encontrada', 'code' => 404];
            }
            if (strtoupper($row['estatus']) === 'CANCELADA') {
                // Si ya está cancelada, tratamos la operación como idempotente:
                // devolvemos éxito y el saldo actual del cliente en lugar de un error
                $id_cliente = $row['id_cliente'];
                $stmtSaldoExist = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ?");
                $stmtSaldoExist->bind_param("i", $id_cliente);
                $stmtSaldoExist->execute();
                $resSaldoExist = $stmtSaldoExist->get_result();
                $rowSaldoExist = $resSaldoExist->fetch_assoc();
                $stmtSaldoExist->close();

                $saldo_actualizado = $rowSaldoExist ? (float) $rowSaldoExist['saldo'] : 0;

                return [
                    'success' => true,
                    'message' => 'Venta ya estaba cancelada',
                    'data' => ['id_cliente' => $id_cliente, 'saldo_actualizado' => $saldo_actualizado],
                    'code' => 200
                ];
            }

            $id_cliente = $row['id_cliente'];
            $total = (float) $row['total'];

            // 2. Iniciar transacción DESPUÉS de tener todos los datos
            $this->conn->begin_transaction();

            try {
                // Bloquear la fila del cliente para evitar condiciones de carrera
                $stmtLock = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ? FOR UPDATE");
                $stmtLock->bind_param("i", $id_cliente);
                if (!$stmtLock->execute()) throw new Exception('DB error (lock cliente): ' . $stmtLock->error);
                $stmtLock->close();

                // 3. Regresar saldo A TABLA CLIENTES
                $stmtSaldo = $this->conn->prepare("UPDATE clientes SET saldo = saldo + ? WHERE id_cliente = ?");
                $stmtSaldo->bind_param("di", $total, $id_cliente);
                if (!$stmtSaldo->execute()) {
                    $err = $stmtSaldo->error ?: $this->conn->error;
                    $stmtSaldo->close();
                    throw new Exception('DB error (update saldo): ' . $err);
                }
                $stmtSaldo->close();

                // sincronizar usuarios.saldo
                $stmtSync2 = $this->conn->prepare("UPDATE usuarios u JOIN clientes c ON u.id_usuario = c.id_cliente SET u.saldo = c.saldo WHERE c.id_cliente = ?");
                $stmtSync2->bind_param("i", $id_cliente);
                if (!$stmtSync2->execute()) {
                    $err = $stmtSync2->error ?: $this->conn->error;
                    $stmtSync2->close();
                    throw new Exception('DB error (sync usuarios.saldo): ' . $err);
                }
                $stmtSync2->close();

                // 4. Restaurar stock (si no hay detalles, la operación no fallará pero no afectará filas)
                $stmtStock = $this->conn->prepare("UPDATE productos p JOIN venta_detalle_producto vd ON vd.id_producto = p.id_producto SET p.stock = p.stock + vd.cantidad WHERE vd.id_venta = ?");
                $stmtStock->bind_param("i", $id_venta);
                if (!$stmtStock->execute()) {
                    $err = $stmtStock->error ?: $this->conn->error;
                    $stmtStock->close();
                    throw new Exception('DB error (restaurar stock): ' . $err);
                }
                $stmtStock->close();

                // 5. Marcar venta como cancelada
                $stmtVenta = $this->conn->prepare("UPDATE ventas SET estatus = 'CANCELADA', pagado = FALSE WHERE id_venta = ?");
                $stmtVenta->bind_param("i", $id_venta);
                if (!$stmtVenta->execute()) {
                    $err = $stmtVenta->error ?: $this->conn->error;
                    $stmtVenta->close();
                    throw new Exception('DB error (marcar venta): ' . $err);
                }
                $stmtVenta->close();

                $this->conn->commit();

                // 6. Obtener saldo actualizado DESPUÉS de la transacción (de tabla clientes)
                $stmtFinal = $this->conn->prepare("SELECT saldo FROM clientes WHERE id_cliente = ?");
                $stmtFinal->bind_param("i", $id_cliente);
                $stmtFinal->execute();
                $resultFinal = $stmtFinal->get_result();
                $rowFinal = $resultFinal->fetch_assoc();
                $stmtFinal->close();

                $saldo_actualizado = $rowFinal ? (float) $rowFinal['saldo'] : 0;

                error_log("[VentasModel] cancelarVenta OK: venta=$id_venta, cliente=$id_cliente, saldo_final=$saldo_actualizado");

                return [
                    'success' => true,
                    'message' => 'Venta cancelada correctamente.',
                    'data' => ['saldo_actualizado' => $saldo_actualizado, 'id_cliente' => $id_cliente],
                    'code' => 200
                ];
            } catch (Exception $e) {
                $this->conn->rollback();
                error_log("[VentasModel] cancelarVenta ROLLBACK: " . $e->getMessage());
                throw $e;
            }
        } catch (Exception $e) {
            error_log("[VentasModel] cancelarVenta ERROR: " . $e->getMessage());
            return ['success' => false, 'error' => $e->getMessage(), 'code' => 500];
        }
    }

    /**
     * Obtener estadísticas de ventas
     */
    public function getEstadisticas($id_abogado = null) {
        $query = "SELECT COUNT(*) as total_ventas, SUM(total) as ingreso_total 
                  FROM ventas WHERE pagado = TRUE";

        if ($id_abogado) {
            $query .= " AND id_abogado = " . intval($id_abogado);
        }

        $result = $this->conn->query($query);
        return $result->fetch_assoc();
    }

    /**
     * Cerrar conexión
     */
    public function close() {
        $this->conn->close();
    }
}
?>
