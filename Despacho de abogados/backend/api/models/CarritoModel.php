<?php
require_once __DIR__ . '/../config/conexion.php';
require_once __DIR__ . '/VentasModel.php';

class CarritoModel {
    private $db;

    public function __construct() {
        $this->db = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
        $this->db->set_charset(DB_ENCODE);
    }

    /**
     * Si el cliente no existe lo inserta para evitar errores de FK
     */
    private function ensureClienteExists($id_cliente) {
        $stmt = $this->db->prepare("SELECT id_cliente FROM clientes WHERE id_cliente = ?");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();

        if ($stmt->get_result()->num_rows === 0) {
            $nuevo = $this->db->prepare("INSERT INTO clientes (id_cliente) VALUES (?)");
            $nuevo->bind_param("i", $id_cliente);
            $nuevo->execute();
        }
    }

    /**
     * Obtiene el registro de carrito para un cliente (o false si no existe)
     */
    public function getByClient($id_cliente) {
        $stmt = $this->db->prepare("SELECT * FROM carritos WHERE id_cliente = ?");
        $stmt->bind_param("i", $id_cliente);
        $stmt->execute();
        $result = $stmt->get_result();
        return $result->fetch_assoc();
    }

    // ------------------------------------------------------------------
    // Nuevo manejo unificado de productos (antes servicios + trámites)
    // ------------------------------------------------------------------

    /**
     * Añade un producto (id_producto) al carrito con precio unitario
     */
    public function agregarProducto($id_carrito, $id_producto, $precio_unitario, $cantidad = 1) {
        $stmt = $this->db->prepare("INSERT INTO carrito_detalle_producto (id_carrito, id_producto, precio_unitario, cantidad) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iidi", $id_carrito, $id_producto, $precio_unitario, $cantidad);
        return $stmt->execute();
    }

    /**
     * Elimina un producto del carrito
     */
    public function eliminarProducto($id_carrito, $id_producto) {
        $stmt = $this->db->prepare("DELETE FROM carrito_detalle_producto WHERE id_carrito = ? AND id_producto = ?");
        $stmt->bind_param("ii", $id_carrito, $id_producto);
        return $stmt->execute();
    }

    /**
     * Crea un carrito para el cliente y devuelve su id
     * requiere además el abogado asociado
     */
    public function crearCarrito($id_cliente, $id_abogado) {
        $stmt = $this->db->prepare("INSERT INTO carritos (id_cliente, id_abogado) VALUES (?, ?)");
        $stmt->bind_param("ii", $id_cliente, $id_abogado);
        if ($stmt->execute()) {
            return $this->db->insert_id;
        }
        return false;
    }

    /**
     * Devuelve los items (servicios y trámites) dentro del carrito
     */
    public function obtenerCarrito($id_cliente) {
        $carrito = $this->getByClient($id_cliente);
        if (!$carrito) {
            return [];
        }
        $id_carrito = $carrito['id_carrito'];

        // solo usamos la tabla nueva de detalles de producto
        $stmt = $this->db->prepare("
            SELECT
                'producto' AS tipo,
                cp.cantidad,
                p.id_producto AS id_item,
                p.nombre,
                cp.precio_unitario AS precio_unitario
            FROM carrito_detalle_producto cp
            JOIN productos p ON cp.id_producto = p.id_producto
            WHERE cp.id_carrito = ?
        ");
        $stmt->bind_param("i", $id_carrito);
        if ($stmt->execute()) {
            return $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        }

        return [];
    }

    /**
     * Vacía un carrito completo (detalles y registro)
     */
    public function vaciarCarrito($id_cliente) {
        $carrito = $this->getByClient($id_cliente);
        if (!$carrito) {
            return false;
        }
        $id_carrito = $carrito['id_carrito'];

        // eliminar únicamente los productos del carrito
        $stmt = $this->db->prepare("DELETE FROM carrito_detalle_producto WHERE id_carrito = ?");
        $stmt->bind_param("i", $id_carrito);
        $stmt->execute();

        $stmt = $this->db->prepare("DELETE FROM carritos WHERE id_carrito = ?");
        $stmt->bind_param("i", $id_carrito);
        $stmt->execute();

        return true;
    }

    /**
     * Elimina un servicio del carrito
     */
    public function eliminarServicio($id_carrito, $id_servicio) {
        $stmt = $this->db->prepare("DELETE FROM carrito_detalle_servicio WHERE id_carrito = ? AND id_servicio = ?");
        $stmt->bind_param("ii", $id_carrito, $id_servicio);
        return $stmt->execute();
    }

    /**
     * Elimina un trámite del carrito
     */
    public function eliminarTramite($id_carrito, $id_tramite) {
        $stmt = $this->db->prepare("DELETE FROM carrito_detalle_tramite WHERE id_carrito = ? AND id_tramite = ?");
        $stmt->bind_param("ii", $id_carrito, $id_tramite);
        return $stmt->execute();
    }

    /**
     * Añade un servicio al carrito con precio unitario
     */
    public function agregarServicio($id_carrito, $id_servicio, $precio_unitario, $cantidad = 1) {
        $stmt = $this->db->prepare("INSERT INTO carrito_detalle_servicio (id_carrito, id_servicio, precio_unitario, cantidad) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iidi", $id_carrito, $id_servicio, $precio_unitario, $cantidad);
        return $stmt->execute();
    }

    /**
     * Añade un trámite al carrito con precio unitario
     */
    public function agregarTramite($id_carrito, $id_tramite, $precio_unitario, $cantidad = 1) {
        $stmt = $this->db->prepare("INSERT INTO carrito_detalle_tramite (id_carrito, id_tramite, precio_unitario, cantidad) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iidi", $id_carrito, $id_tramite, $precio_unitario, $cantidad);
        return $stmt->execute();
    }

    /**
     * Convierte el carrito en una venta y lo borra
     */
    public function checkout($id_cliente) {
        error_log("[CarritoModel] checkout INICIO para cliente: $id_cliente");
        
        // primero obtenemos los items
        $items = $this->obtenerCarrito($id_cliente);
        if (empty($items)) {
            error_log("[CarritoModel] Carrito vacío para cliente: $id_cliente");
            return ['success' => false, 'error' => 'Carrito vacío', 'code' => 400];
        }

        // calcular total basado en precio_unitario y cantidad
        $total = 0;
        $servicios = []; // preparar array de servicios para VentasModel
        foreach ($items as $item) {
            $price = $item['precio_unitario'] ?? 0;
            $qty = $item['cantidad'] ?? 1;
            $total += $price * $qty;
            
            // Preparar item para VentasModel
            $servicios[] = [
                'id_producto' => $item['id_item'],
                'precio' => $price,
                'cantidad' => $qty
            ];
        }

        error_log("[CarritoModel] Total a procesar: $total, items: " . count($servicios));

        $this->ensureClienteExists($id_cliente);

        try {
            // Usar VentasModel para crear venta (incluye validación y descuento de saldo)
            $ventasModel = new VentasModel();
            
            // Obtener id_abogado del carrito
            $carritoInfo = $this->getByClient($id_cliente);
            $id_abogado = $carritoInfo ? $carritoInfo['id_abogado'] : null;
            $id_carrito = $carritoInfo ? $carritoInfo['id_carrito'] : null;
            
            error_log("[CarritoModel] Carrito info: abogado=$id_abogado, carrito=$id_carrito");
            
            if (!$id_abogado) {
                error_log("[CarritoModel] Error: No hay abogado asignado");
                return ['success' => false, 'error' => 'No hay abogado asignado al carrito', 'code' => 400];
            }
            
            // Crear venta a través de VentasModel (que valida y descuenta saldo)
            error_log("[CarritoModel] Llamando VentasModel->create()");
            $res = $ventasModel->create($id_cliente, $id_abogado, 1, $servicios);
            
            error_log("[CarritoModel] Respuesta VentasModel: " . json_encode($res));
            
            if (!$res['success']) {
                error_log("[CarritoModel] VentasModel error: " . $res['error']);
                return $res; // Error de validación o saldo insuficiente
            }
            
            $id_venta = $res['data']['id_venta'] ?? null;
            error_log("[CarritoModel] Venta creada con ID: $id_venta");
            
            // Limpiar carrito dentro de transacción manual si es necesario
            if (!$this->vaciarCarrito($id_cliente)) {
                throw new Exception('Error al vaciar carrito');
            }

            error_log("[CarritoModel] Carrito vaciado");

            // obtener nombre del abogado
            $stmtAbogado = $this->db->prepare("SELECT u.nombre FROM usuarios u WHERE u.id_usuario = ?");
            $stmtAbogado->bind_param("i", $id_abogado);
            $stmtAbogado->execute();
            $abogadoRow = $stmtAbogado->get_result()->fetch_assoc();
            $nombre_abogado = $abogadoRow ? $abogadoRow['nombre'] : 'Abogado Asignado';

            error_log("[CarritoModel] Abogado: $nombre_abogado");

            // obtener la venta recién creada para verificar fecha
            $stmtVenta = $this->db->prepare("SELECT fecha FROM ventas WHERE id_venta = ?");
            $stmtVenta->bind_param("i", $id_venta);
            $stmtVenta->execute();
            $ventaRow = $stmtVenta->get_result()->fetch_assoc();
            $fecha_venta = $ventaRow ? $ventaRow['fecha'] : date('Y-m-d H:i:s');

            // Obtener saldo actualizado del usuario (de tabla clientes)
            error_log("[CarritoModel] Obteniendo saldo actualizado para cliente: $id_cliente");
            $stmtSaldo = $this->db->prepare("SELECT saldo FROM clientes WHERE id_cliente = ?");
            if (!$stmtSaldo) {
                throw new Exception("Error preparando statement saldo: " . $this->db->error);
            }
            $stmtSaldo->bind_param("i", $id_cliente);
            if (!$stmtSaldo->execute()) {
                throw new Exception("Error ejecutando query saldo: " . $this->db->error);
            }
            $saldoRow = $stmtSaldo->get_result()->fetch_assoc();
            $saldo_actualizado = $saldoRow ? floatval($saldoRow['saldo']) : 0.0;
            
            error_log("[CarritoModel] Saldo actualizado: $saldo_actualizado para cliente: $id_cliente");

            // también sincronizar la columna usuarios.saldo por si acaso
            $stmtSync = $this->db->prepare("UPDATE usuarios u JOIN clientes c ON u.id_usuario = c.id_cliente SET u.saldo = c.saldo WHERE c.id_cliente = ?");
            $stmtSync->bind_param("i", $id_cliente);
            $stmtSync->execute();
            $stmtSync->close();

            $response = [
                'success' => true,
                'message' => 'Venta creada correctamente',
                'data' => [
                    'id_venta' => $id_venta,
                    'id_carrito' => $id_carrito,
                    'id_cliente' => $id_cliente,
                    'total' => $total,
                    'abogado' => $nombre_abogado,
                    'fecha' => $fecha_venta,
                    'saldo_actualizado' => $saldo_actualizado
                ],
                'code' => 201
            ];
            
            error_log("[CarritoModel] checkout OK. Response: " . json_encode($response));
            return $response;
        } catch (Exception $e) {
            error_log("[CarritoModel] checkout ERROR: " . $e->getMessage());
            return ['success' => false, 'error' => 'Error: ' . $e->getMessage(), 'code' => 500];
        }
    }

    /**
     * Cierra la conexión a la base de datos
     */
    public function close() {
        $this->db->close();
    }
}
?>
