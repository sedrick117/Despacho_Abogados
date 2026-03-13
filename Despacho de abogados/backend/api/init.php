<?php
/**
 * Script de Inicialización - Carga datos de ejemplo si no existen
 * URL: http://localhost/7A_Concurrente/Despacho%20de%20abogados/backend/api/init.php
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config/global.php';

$response = [
    'timestamp' => date('Y-m-d H:i:s'),
    'status' => 'initialized',
    'checks' => [],
    'actions' => []
];

try {
    // Crear conexión
    $conn = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
    
    if ($conn->connect_error) {
        throw new Exception("Conexión fallida: " . $conn->connect_error);
    }

    // 1. Verificar tabla usuarios
    $result = $conn->query("SELECT COUNT(*) as count FROM usuarios");
    $row = $result->fetch_assoc();
    $response['checks']['usuarios_count'] = $row['count'];

    // 2. Verificar tabla abogados
    $result = $conn->query("SELECT COUNT(*) as count FROM abogados");
    $row = $result->fetch_assoc();
    $response['checks']['abogados_count'] = $row['count'];

    // 3. Verificar tabla productos
    $result = $conn->query("SELECT COUNT(*) as count FROM productos");
    $row = $result->fetch_assoc();
    $response['checks']['productos_count'] = $row['count'];

    // 4. Crear admin si no existe
    $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $admin_email = 'admin@despacho.com';
    $stmt->bind_param("s", $admin_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $admin_pass = password_hash('admin123', PASSWORD_DEFAULT);
        $admin_name = 'Administrador';
        $admin_tel = '5555555555';
        $admin_rol = 'admin';
        $admin_saldo = 0;
        
        $stmt = $conn->prepare(
            "INSERT INTO usuarios (nombre, email, password, telefono, rol, saldo) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssd", $admin_name, $admin_email, $admin_pass, $admin_tel, $admin_rol, $admin_saldo);
        $stmt->execute();
        $response['actions'][] = 'Admin usuario creado: admin@despacho.com';
        $stmt->close();
    } else {
        $response['actions'][] = 'Admin usuario ya existe';
    }

    // 5. Crear abogados si no existen
    $result = $conn->query("SELECT COUNT(*) as count FROM abogados");
    $row = $result->fetch_assoc();
    
    if ($row['count'] === 0) {
        // Crear varios abogados
        $abogados_data = [
            ['Juan Pérez', 'juan@despacho.com', 'Juan123!', 'Derecho Civil', 10],
            ['María González', 'maria@despacho.com', 'Maria123!', 'Derecho Laboral', 8],
            ['Carlos López', 'carlos@despacho.com', 'Carlos123!', 'Derecho Mercantil', 12],
            ['Rosa Martínez', 'rosa@despacho.com', 'Rosa123!', 'Derecho Familiar', 6],
            ['Antonio Sánchez', 'antonio@despacho.com', 'Antonio123!', 'Derecho Penal', 15]
        ];

        foreach ($abogados_data as $abogado) {
            $nombre = $abogado[0];
            $email = $abogado[1];
            $password = password_hash($abogado[2], PASSWORD_DEFAULT);
            $telefono = '5555555555';
            $rol = 'abogado';
            $saldo = 0;
            
            // Insert usuario
            $stmt = $conn->prepare(
                "INSERT INTO usuarios (nombre, email, password, telefono, rol, saldo) VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("sssssd", $nombre, $email, $password, $telefono, $rol, $saldo);
            
            if ($stmt->execute()) {
                $id_usuario = $conn->insert_id;
                
                // Insert en abogados
                $especialidad = $abogado[3];
                $experiencia = $abogado[4];
                $disponible = 1;
                $perfil = "Abogado especializado en $especialidad";
                
                $stmt2 = $conn->prepare(
                    "INSERT INTO abogados (id_abogado, especialidad, experiencia_anos, perfil_profesional, esta_disponible) VALUES (?, ?, ?, ?, ?)"
                );
                $stmt2->bind_param("isisi", $id_usuario, $especialidad, $experiencia, $perfil, $disponible);
                $stmt2->execute();
                $stmt2->close();
                
                $response['actions'][] = "Abogado creado: $nombre ($especialidad)";
            }
            $stmt->close();
        }
    } else {
        $response['actions'][] = "Abogados ya existen ({$row['count']} encontrados)";
    }

    // 6. Crear productos si no existen
    $result = $conn->query("SELECT COUNT(*) as count FROM productos");
    $row = $result->fetch_assoc();
    
    if ($row['count'] === 0) {
        $productos_data = [
            // Servicios
            ['SRV-001', 'Consulta Legal Inicial', 'Servicios', 'Consulta de 1 hora con abogado especialista', 500.00],
            ['SRV-002', 'Asesoría Contractual', 'Servicios', 'Revisión y asesoría de contratos', 1200.00],
            ['SRV-003', 'Defensa Legal', 'Servicios', 'Defensa en procesos judiciales', 3000.00],
            ['SRV-004', 'Análisis de Documentos', 'Servicios', 'Análisis detallado de documentación legal', 800.00],
            ['SRV-005', 'Redacción de Demanda', 'Servicios', 'Preparación completa de demanda', 2000.00],
            ['SRV-006', 'Seguimiento de Caso', 'Servicios', 'Seguimiento mensual de caso activo', 600.00],
            ['SRV-007', 'Mediación y Conciliación', 'Servicios', 'Asistencia en procesos de mediación', 900.00],
            ['SRV-008', 'Constitución de Empresa', 'Servicios', 'Asesoría en constitución de negocio', 2500.00],
            // Trámites
            ['TRM-001', 'Divorcio Administrativo', 'Trámites', 'Solicitud de divorcio administrativo', 1500.00],
            ['TRM-002', 'Cambio de Nombre', 'Trámites', 'Trámite para cambio legal de nombre', 800.00],
            ['TRM-003', 'Sucesión Testamentaria', 'Trámites', 'Gestión de sucesión testamentaria', 4000.00],
            ['TRM-004', 'Adopción', 'Trámites', 'Proceso de adopción legal', 5000.00],
            ['TRM-005', 'Rectificación de Acta', 'Trámites', 'Rectificación de acta de registro civil', 700.00],
            ['TRM-006', 'Registro de Poder', 'Trámites', 'Registro de poder notarial', 600.00],
            ['TRM-007', 'Traspaso de Propiedad', 'Trámites', 'Trámite de traspaso de bienes inmuebles', 3500.00],
            ['TRM-008', 'Defensa Penal', 'Trámites', 'Defensa en materia penal', 6000.00],
        ];

        foreach ($productos_data as $producto) {
            $sku = $producto[0];
            $nombre = $producto[1];
            $categoria = $producto[2];
            $descripcion = $producto[3];
            $precio = $producto[4];
            $stock = 999; // Stock ilimitado
            $activo = 1;
            
            $stmt = $conn->prepare(
                "INSERT INTO productos (sku, nombre, categoria, descripcion, precio, stock, activo) VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssdii", $sku, $nombre, $categoria, $descripcion, $precio, $stock, $activo);
            
            if ($stmt->execute()) {
                $response['actions'][] = "Producto creado: $nombre ($precio)";
            }
            $stmt->close();
        }
    } else {
        $response['actions'][] = "Productos ya existen ({$row['count']} encontrados)";
    }

    // 7. Crear cliente de ejemplo si no existe
    $stmt = $conn->prepare("SELECT id_usuario FROM usuarios WHERE email = ?");
    $cliente_email = 'cliente@despacho.com';
    $stmt->bind_param("s", $cliente_email);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        $cliente_nombre = 'Cliente Ejemplo';
        $cliente_pass = password_hash('Cliente123!', PASSWORD_DEFAULT);
        $cliente_tel = '5555555555';
        $cliente_rol = 'cliente';
        $cliente_saldo = 10000;
        
        $stmt = $conn->prepare(
            "INSERT INTO usuarios (nombre, email, password, telefono, rol, saldo) VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param("sssssd", $cliente_nombre, $cliente_email, $cliente_pass, $cliente_tel, $cliente_rol, $cliente_saldo);
        
        if ($stmt->execute()) {
            $id_cliente = $conn->insert_id;
            
            // Insert en tabla clientes
            $direccion = 'Avenida Principal #123';
            $rfc = 'EJPL800101ABC';
            $saldo = 10000;
            
            $stmt2 = $conn->prepare(
                "INSERT INTO clientes (id_cliente, direccion, rfc, saldo) VALUES (?, ?, ?, ?)"
            );
            $stmt2->bind_param("issd", $id_cliente, $direccion, $rfc, $saldo);
            $stmt2->execute();
            $stmt2->close();
            
            $response['actions'][] = "Cliente de ejemplo creado: cliente@despacho.com";
        }
        $stmt->close();
    } else {
        $response['actions'][] = "Cliente de ejemplo ya existe";
    }

    http_response_code(200);
    echo json_encode($response);
    $conn->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => $e->getMessage(),
        'timestamp' => date('Y-m-d H:i:s')
    ]);
}
?>
