-- ============================================================================
-- BASE DE DATOS: DESPACHO DE ABOGADOS - VERSIÓN COMPLETA Y FUNCIONAL
-- ============================================================================
-- Script: Crea todas las tablas, relaciones, triggers y procedimientos almacenados
-- Incluye: Facturación integrada, cancelación de ventas, usuario admin predefinido
-- ============================================================================

DROP DATABASE IF EXISTS Despacho;
CREATE DATABASE Despacho CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE Despacho;

-- ============================================================================
-- TABLA: usuarios
-- ============================================================================
CREATE TABLE usuarios (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telefono VARCHAR(20),
    rol ENUM('abogado', 'cliente', 'admin') NOT NULL DEFAULT 'cliente',
    saldo DECIMAL(12,2) NOT NULL DEFAULT 10000,
    fecha_creacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (email),
    INDEX (rol)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: clientes_facturacion
-- ============================================================================
CREATE TABLE clientes_facturacion (
    id_facturacion INT AUTO_INCREMENT PRIMARY KEY,
    id_usuario INT NOT NULL UNIQUE,
    rfc VARCHAR(20),
    razon_social VARCHAR(200),
    correo VARCHAR(150),
    telefono VARCHAR(30),
    calle VARCHAR(150),
    numero_ext VARCHAR(20),
    numero_int VARCHAR(20),
    colonia VARCHAR(120),
    municipio VARCHAR(120),
    estado VARCHAR(120),
    pais VARCHAR(100),
    cp VARCHAR(10),
    regimen VARCHAR(100),
    uso_cfdi VARCHAR(10),
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX (rfc),
    INDEX (razon_social)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: abogados
-- ============================================================================
CREATE TABLE abogados (
    id_abogado INT PRIMARY KEY,
    especialidad VARCHAR(100),
    experiencia_anos INT DEFAULT 0,
    perfil_profesional TEXT,
    esta_disponible BOOLEAN DEFAULT TRUE,
    FOREIGN KEY (id_abogado) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX (especialidad),
    INDEX (esta_disponible)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: clientes
-- ============================================================================
CREATE TABLE clientes (
    id_cliente INT PRIMARY KEY,
    direccion VARCHAR(100),
    rfc VARCHAR(13),
    saldo DECIMAL(12,2) DEFAULT 0,
    FOREIGN KEY (id_cliente) REFERENCES usuarios(id_usuario) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: productos (servicios y trámites unificados)
-- ============================================================================
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(60) UNIQUE,
    nombre VARCHAR(150) NOT NULL,
    categoria VARCHAR(100),
    descripcion TEXT,
    precio DECIMAL(10,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    activo BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX (categoria),
    INDEX (nombre),
    INDEX (activo)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: abogado_producto (relación abogado - producto)
-- ============================================================================
CREATE TABLE abogado_producto (
    id_abogado INT,
    id_producto INT,
    PRIMARY KEY (id_abogado, id_producto),
    FOREIGN KEY (id_abogado) REFERENCES abogados(id_abogado) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: disponibilidad_horaria
-- ============================================================================
CREATE TABLE disponibilidad_horaria (
    id_disponibilidad INT AUTO_INCREMENT PRIMARY KEY,
    id_abogado INT,
    dia_semana ENUM('Lunes','Martes','Miércoles','Jueves','Viernes','Sábado'),
    hora_inicio TIME,
    hora_fin TIME,
    FOREIGN KEY (id_abogado) REFERENCES abogados(id_abogado) ON DELETE CASCADE,
    INDEX (id_abogado)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: carritos
-- ============================================================================
CREATE TABLE carritos (
    id_carrito INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_abogado INT NOT NULL,
    total DECIMAL(10,2) DEFAULT 0.00,
    item_count INT DEFAULT 0,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE,
    FOREIGN KEY (id_abogado) REFERENCES abogados(id_abogado) ON DELETE CASCADE,
    INDEX (id_cliente),
    INDEX (id_abogado)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: carrito_detalle_producto
-- ============================================================================
CREATE TABLE carrito_detalle_producto (
    id_carrito INT,
    id_producto INT,
    precio_unitario DECIMAL(10,2),
    cantidad INT DEFAULT 1,
    PRIMARY KEY (id_carrito, id_producto),
    FOREIGN KEY (id_carrito) REFERENCES carritos(id_carrito) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: metodos_pago
-- ============================================================================
CREATE TABLE metodos_pago (
    id_metodo_pago INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: ventas (con estado para permitir cancelación)
-- ============================================================================
CREATE TABLE ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_abogado INT NOT NULL,
    id_metodo_pago INT NOT NULL,
    total DECIMAL(10,2) DEFAULT 0.00,
    pagado BOOLEAN DEFAULT FALSE,
    estatus ENUM('CREADA', 'PROCESADA', 'CANCELADA') DEFAULT 'CREADA',
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE RESTRICT,
    FOREIGN KEY (id_abogado) REFERENCES abogados(id_abogado) ON DELETE RESTRICT,
    FOREIGN KEY (id_metodo_pago) REFERENCES metodos_pago(id_metodo_pago) ON DELETE RESTRICT,
    INDEX (id_cliente),
    INDEX (id_abogado),
    INDEX (estatus),
    INDEX (fecha)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: venta_detalle_producto
-- ============================================================================
CREATE TABLE venta_detalle_producto (
    id_venta INT,
    id_producto INT,
    precio_unitario DECIMAL(10,2),
    cantidad INT DEFAULT 1,
    PRIMARY KEY (id_venta, id_producto),
    FOREIGN KEY (id_venta) REFERENCES ventas(id_venta) ON DELETE CASCADE,
    FOREIGN KEY (id_producto) REFERENCES productos(id_producto) ON DELETE RESTRICT,
    INDEX (id_venta),
    INDEX (id_producto)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: casos
-- ============================================================================
CREATE TABLE casos (
    id_caso INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT UNIQUE,
    titulo VARCHAR(200),
    estado ENUM('registrado','en_revision','en_proceso','esperando_documentos','completado') DEFAULT 'registrado',
    fecha_inicio DATE,
    ultima_actualizacion TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (id_venta) REFERENCES ventas(id_venta) ON DELETE CASCADE,
    INDEX (estado),
    INDEX (id_venta)
) ENGINE=InnoDB;

-- ============================================================================
-- TABLA: reseñas
-- ============================================================================
CREATE TABLE reseñas (
    id_reseña INT AUTO_INCREMENT PRIMARY KEY,
    id_caso INT UNIQUE,
    id_cliente INT,
    id_abogado INT,
    puntuacion INT CHECK (puntuacion BETWEEN 1 AND 5),
    comentario TEXT,
    fecha TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (id_caso) REFERENCES casos(id_caso) ON DELETE CASCADE,
    FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente) ON DELETE CASCADE,
    FOREIGN KEY (id_abogado) REFERENCES abogados(id_abogado) ON DELETE CASCADE,
    INDEX (id_cliente),
    INDEX (id_abogado),
    INDEX (puntuacion)
) ENGINE=InnoDB;

-- ============================================================================
-- TRIGGERS
-- ============================================================================

-- Trigger: Recalcular total del carrito después de insertar un producto
DELIMITER $$
CREATE TRIGGER trg_recalc_carrito_insert
AFTER INSERT ON carrito_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE carritos
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = NEW.id_carrito
    ),
    item_count = (
        SELECT COALESCE(SUM(cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = NEW.id_carrito
    )
    WHERE id_carrito = NEW.id_carrito;
END$$
DELIMITER ;

-- Trigger: Recalcular total del carrito después de actualizar
DELIMITER $$
CREATE TRIGGER trg_recalc_carrito_update
AFTER UPDATE ON carrito_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE carritos
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = NEW.id_carrito
    ),
    item_count = (
        SELECT COALESCE(SUM(cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = NEW.id_carrito
    )
    WHERE id_carrito = NEW.id_carrito;
END$$
DELIMITER ;

-- Trigger: Recalcular total del carrito después de eliminar
DELIMITER $$
CREATE TRIGGER trg_recalc_carrito_delete
AFTER DELETE ON carrito_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE carritos
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = OLD.id_carrito
    ),
    item_count = (
        SELECT COALESCE(SUM(cantidad), 0)
        FROM carrito_detalle_producto 
        WHERE id_carrito = OLD.id_carrito
    )
    WHERE id_carrito = OLD.id_carrito;
END$$
DELIMITER ;

-- Trigger: Recalcular total de venta después de insertar línea
DELIMITER $$
CREATE TRIGGER trg_recalc_venta_insert
AFTER INSERT ON venta_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE ventas
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM venta_detalle_producto 
        WHERE id_venta = NEW.id_venta
    )
    WHERE id_venta = NEW.id_venta;
END$$
DELIMITER ;

-- Trigger: Recalcular total de venta después de actualizar
DELIMITER $$
CREATE TRIGGER trg_recalc_venta_update
AFTER UPDATE ON venta_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE ventas
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM venta_detalle_producto 
        WHERE id_venta = NEW.id_venta
    )
    WHERE id_venta = NEW.id_venta;
END$$
DELIMITER ;

-- Trigger: Recalcular total de venta después de eliminar
DELIMITER $$
CREATE TRIGGER trg_recalc_venta_delete
AFTER DELETE ON venta_detalle_producto
FOR EACH ROW
BEGIN
    UPDATE ventas
    SET total = (
        SELECT COALESCE(SUM(precio_unitario * cantidad), 0)
        FROM venta_detalle_producto 
        WHERE id_venta = OLD.id_venta
    )
    WHERE id_venta = OLD.id_venta;
END$$
DELIMITER ;

-- ============================================================================
-- PROCEDIMIENTO ALMACENADO: sp_cancelar_venta (CORREGIDO)
-- Cancelar una venta y restaurar el stock de productos
-- ============================================================================
DROP PROCEDURE IF EXISTS sp_cancelar_venta$$
DELIMITER $$
CREATE PROCEDURE sp_cancelar_venta(
    IN p_venta_id INT
)
BEGIN
    DECLARE v_estatus VARCHAR(40);
    DECLARE v_error_msg VARCHAR(255);

    -- Manejador de errores
    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    -- Iniciar transacción
    START TRANSACTION;

    -- Obtener el estado actual de la venta
    SELECT estatus INTO v_estatus
    FROM ventas
    WHERE id_venta = p_venta_id
    FOR UPDATE;

    -- Validar que la venta existe
    IF v_estatus IS NULL THEN
        SET v_error_msg = 'La venta no existe.';
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_error_msg;
    END IF;

    -- Validar que no esté ya cancelada
    IF UPPER(v_estatus) = 'CANCELADA' THEN
        SET v_error_msg = 'La venta ya está cancelada.';
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = v_error_msg;
    END IF;

    -- Restaurar stock de productos (si aplica)
    -- producto simple
    UPDATE productos p
    JOIN venta_detalle_producto vd
        ON vd.id_producto = p.id_producto
    SET p.stock = p.stock + vd.cantidad
    WHERE vd.id_venta = p_venta_id;

    -- (antes se restauraba el stock de servicios/trámites en tabla separada,
    --  ahora todos los ítems se guardan en venta_detalle_producto, por lo que
    --  esta sección ya no es necesaria.)
    -- UPDATE productos p
    -- JOIN venta_detalle_servicio vs
    --     ON vs.id_servicio = p.id_producto
    -- SET p.stock = p.stock + vs.cantidad
    -- WHERE vs.id_venta = p_venta_id;

    -- Marcar venta como cancelada
    UPDATE ventas
    SET estatus = 'CANCELADA', pagado = FALSE
    WHERE id_venta = p_venta_id;

    -- Confirmar transacción
    COMMIT;
END$$
DELIMITER ;

-- ============================================================================
-- INSERT: Métodos de Pago
-- ============================================================================
INSERT INTO metodos_pago (nombre) VALUES 
('Tarjeta de Crédito'),
('Tarjeta de Débito'),
('PayPal'),
('Transferencia Bancaria'),
('Efectivo en Ventanilla');

-- ============================================================================
-- INSERT: Usuario Administrador Predefinido
-- Credenciales: admin@despacho.com / admin123 (hash bcrypt)
-- ============================================================================
INSERT INTO usuarios (nombre, email, password, telefono, rol) VALUES 
('Administrador Sistema', 'admin@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5551234567', 'admin');

-- ============================================================================
-- INSERT: Abogados (con más datos de ejemplo)
-- ============================================================================
INSERT INTO usuarios (nombre, email, password, telefono, rol) VALUES 
('Lic. Juan Pérez Rodríguez', 'juan.perez@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5551111111', 'abogado'),
('Lic. Ana María González López', 'ana.maria@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5552222222', 'abogado'),
('Lic. Carlos Alberto Martínez', 'carlos.alberto@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5553333333', 'abogado'),
('Lic. Patricia Sánchez Flores', 'patricia.sanchez@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5554444444', 'abogado'),
('Lic. Roberto Díaz Velázquez', 'roberto.diaz@despacho.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5555555555', 'abogado');

-- Insertar datos en tabla abogados
INSERT INTO abogados (id_abogado, especialidad, experiencia_anos, perfil_profesional, esta_disponible) VALUES 
(2, 'Derecho Civil', 10, 'Experto en litigio civil, contratos y resolución de conflictos comerciales.', TRUE),
(3, 'Derecho Familiar', 8, 'Especialista en mediación, divorcios y custodia de menores.', TRUE),
(4, 'Derecho Laboral', 12, 'Experto en demandas laborales y negociaciones sindicales.', TRUE),
(5, 'Derecho Penal', 15, 'Defensa criminal y asesoría en procesos penales complejos.', TRUE),
(6, 'Derecho Administrativo', 7, 'Especialista en trámites administrativos y gestión pública.', TRUE);

-- ============================================================================
-- INSERT: Clientes de prueba
-- ============================================================================
INSERT INTO usuarios (nombre, email, password, telefono, rol) VALUES 
('Carlos Cliente Test', 'carlos.cliente@gmail.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5556666666', 'cliente'),
('María López Rodríguez', 'maria.lopez@outlook.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5557777777', 'cliente'),
('José García Martínez', 'jose.garcia@hotmail.com', '$2y$10$ilXi3bTwAZBmeJfDxRssXuNXF76A35StYTZZ8uML2luYvhwQ0mwLe', '5558888888', 'cliente');

-- Insertar datos en tabla clientes
INSERT INTO clientes (id_cliente, direccion, rfc) VALUES 
(7, 'Av. Paseo de la Reforma 505, CDMX', 'XAXX010101000'),
(8, 'Calle Juárez 123, Mexicali', 'XAXX020202000'),
(9, 'Boulevard López Mateos 890, Guadalajara', 'XAXX030303000');

-- Insertar datos de facturación para clientes
INSERT INTO clientes_facturacion (id_usuario, rfc, razon_social, correo, telefono, calle, numero_ext, numero_int, colonia, municipio, estado, pais, cp, regimen, uso_cfdi) VALUES 
(7, 'XAXX010101000', 'Carlos Cliente Test', 'carlos.cliente@gmail.com', '5556666666', 'Av. Paseo de la Reforma', '505', '', 'Cuauhtémoc', 'Cuauhtémoc', 'CDMX', 'México', '06500', 'Régimen General', 'G03'),
(8, 'XAXX020202000', 'María López Rodríguez', 'maria.lopez@outlook.com', '5557777777', 'Calle Juárez', '123', '', 'Centro', 'Mexicali', 'Baja California', 'México', '21000', 'Régimen General', 'G03'),
(9, 'XAXX030303000', 'José García Martínez', 'jose.garcia@hotmail.com', '5558888888', 'Boulevard López Mateos', '890', '', 'Chapultepec', 'Guadalajara', 'Jalisco', 'México', '44100', 'Régimen General', 'G03');

-- ============================================================================
-- INSERT: Productos (Servicios y Trámites Unificados)
-- ============================================================================
INSERT INTO productos (sku, nombre, categoria, descripcion, precio, stock, activo) VALUES 
-- Servicios de Derecho Civil
('SRV-001', 'Divorcio Express', 'Servicios Civiles', 'Trámite rápido de disolución vincular sin contestación', 5000.00, 100, TRUE),
('SRV-002', 'Asesoría Civil', 'Servicios Civiles', 'Consulta de 1 hora sobre temas civiles, laborales y mercantiles', 800.00, 100, TRUE),
('SRV-003', 'Redacción de Contratos', 'Servicios Civiles', 'Redacción, revisión y asesoría en contratos mercantiles', 2500.00, 50, TRUE),
('SRV-004', 'Herencia y Sucesión', 'Servicios Civiles', 'Asesoría completa en procesos de herencia', 6000.00, 30, TRUE),
('SRV-005', 'Mediación de Conflictos', 'Servicios Civiles', 'Sesiones de mediación para resolver disputas', 1500.00, 50, TRUE),

-- Servicios de Derecho Familiar
('SRV-006', 'Custodia de Menores', 'Servicios Familiares', 'Representación legal en procesos de custodia', 4500.00, 40, TRUE),
('SRV-007', 'Pensión Alimenticia', 'Servicios Familiares', 'Trámite de fijación o modificación de pensión alimenticia', 3500.00, 45, TRUE),
('SRV-008', 'Separación de Bienes', 'Servicios Familiares', 'Asesoría y trámite de separación de bienes matrimoniales', 3000.00, 35, TRUE),

-- Servicios de Derecho Laboral
('SRV-009', 'Demanda Laboral', 'Servicios Laborales', 'Representación en demandas laborales ante JLCA', 5500.00, 25, TRUE),
('SRV-010', 'Liquidación por Despido', 'Servicios Laborales', 'Cálculo y gestión de liquidaciones laborales', 2000.00, 60, TRUE),
('SRV-011', 'Contrato Laboral', 'Servicios Laborales', 'Redacción y revisión de contratos laborales', 1200.00, 70, TRUE),

-- Servicios de Derecho Penal
('SRV-012', 'Defensa Penal', 'Servicios Penales', 'Defensa integral en procesos penales', 8000.00, 20, TRUE),
('SRV-013', 'Amparo Penal', 'Servicios Penales', 'Presentación y seguimiento de juicio de amparo', 6500.00, 15, TRUE),

-- Servicios de Derecho Administrativo
('SRV-014', 'Trámite Vehicular', 'Servicios Administrativos', 'Gestión de placas, tenencia y documentos vehiculares', 1200.00, 80, TRUE),
('SRV-015', 'Licencia de Conducir', 'Servicios Administrativos', 'Asesoría y gestión de licencia de conducir', 500.00, 100, TRUE),
('SRV-016', 'Infonavit y Afiliaciones', 'Servicios Administrativos', 'Gestión de créditos Infonavit y afiliaciones', 2000.00, 40, TRUE),

-- Trámites de ejemplo
('TRM-001', 'Registro Civil', 'Trámites Civiles', 'Registro de nacimiento, matrimonio, defunción', 800.00, 100, TRUE),
('TRM-002', 'Permiso de Construcción', 'Trámites Administrativos', 'Gestión de permisos de obra', 1200.00, 50, TRUE),
('TRM-003', 'Patente', 'Trámites Administrativos', 'Solicitud de patente y propiedad intelectual', 2000.00, 30, TRUE);

-- ============================================================================
-- INSERT: Relaciones Abogado-Producto
-- ============================================================================
INSERT INTO abogado_producto (id_abogado, id_producto) VALUES 
-- Juan Pérez (Derecho Civil)
(2, 1), (2, 2), (2, 3), (2, 4), (2, 5),
-- Ana María (Derecho Familiar)
(3, 6), (3, 7), (3, 8), (3, 2),
-- Carlos Alberto (Derecho Laboral)
(4, 9), (4, 10), (4, 11),
-- Patricia Sánchez (Derecho Penal)
(5, 12), (5, 13),
-- Roberto Díaz (Derecho Administrativo)
(6, 14), (6, 15), (6, 16),
-- Trámites asignados a abogados
(2, 17), (3, 18), (4, 19);

-- ============================================================================
-- INSERT: Disponibilidad Horaria
-- ============================================================================
INSERT INTO disponibilidad_horaria (id_abogado, dia_semana, hora_inicio, hora_fin) VALUES 
-- Juan Pérez
(2, 'Lunes', '08:00:00', '17:00:00'),
(2, 'Martes', '08:00:00', '17:00:00'),
(2, 'Miércoles', '08:00:00', '17:00:00'),
(2, 'Jueves', '08:00:00', '17:00:00'),
(2, 'Viernes', '08:00:00', '15:00:00'),

-- Ana María
(3, 'Lunes', '09:00:00', '18:00:00'),
(3, 'Martes', '09:00:00', '18:00:00'),
(3, 'Miércoles', '09:00:00', '18:00:00'),
(3, 'Jueves', '09:00:00', '18:00:00'),
(3, 'Viernes', '09:00:00', '16:00:00'),
(3, 'Sábado', '10:00:00', '14:00:00'),

-- Carlos Alberto
(4, 'Martes', '08:00:00', '17:00:00'),
(4, 'Miércoles', '08:00:00', '17:00:00'),
(4, 'Jueves', '08:00:00', '17:00:00'),
(4, 'Viernes', '08:00:00', '15:00:00'),

-- Patricia Sánchez
(5, 'Lunes', '10:00:00', '19:00:00'),
(5, 'Martes', '10:00:00', '19:00:00'),
(5, 'Miércoles', '10:00:00', '19:00:00'),

-- Roberto Díaz
(6, 'Lunes', '08:00:00', '17:00:00'),
(6, 'Miércoles', '08:00:00', '17:00:00'),
(6, 'Viernes', '08:00:00', '17:00:00');

-- ============================================================================
-- INSERT: Ejemplo de Venta
-- ============================================================================
INSERT INTO ventas (id_cliente, id_abogado, id_metodo_pago, total, pagado, estatus, fecha) VALUES 
(7, 2, 1, 5000.00, FALSE, 'CREADA', NOW());

INSERT INTO venta_detalle_producto (id_venta, id_producto, precio_unitario, cantidad) VALUES 
(1, 1, 5000.00, 1);

-- ============================================================================
-- INSERT: Caso de ejemplo
-- ============================================================================
INSERT INTO casos (id_venta, titulo, estado, fecha_inicio) VALUES 
(1, 'Divorcio - Caso Cliente Test', 'registrado', CURDATE());

-- ============================================================================
-- FIN DEL SCRIPT
-- ============================================================================
