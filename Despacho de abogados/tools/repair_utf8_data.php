<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = new mysqli('localhost', 'root', '', 'Despacho');
$conn->set_charset('utf8mb4');

$conn->query("ALTER DATABASE `Despacho` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->query("ALTER TABLE `productos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$conn->query("ALTER TABLE `usuarios` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");

$productUpdates = [
    1 => ['Divorcio Express', 'Servicios Civiles', 'Trámite rápido de disolución vincular sin contestación'],
    2 => ['Asesoría Civil', 'Servicios Civiles', 'Consulta de 1 hora sobre temas civiles, laborales y mercantiles'],
    3 => ['Redacción de Contratos', 'Servicios Civiles', 'Redacción, revisión y asesoría en contratos mercantiles'],
    4 => ['Herencia y Sucesión', 'Servicios Civiles', 'Asesoría completa en procesos de herencia'],
    5 => ['Mediación de Conflictos', 'Servicios Civiles', 'Sesiones de mediación para resolver disputas'],
    6 => ['Custodia de Menores', 'Servicios Familiares', 'Representación legal en procesos de custodia'],
    7 => ['Pensión Alimenticia', 'Servicios Familiares', 'Trámite de fijación o modificación de pensión alimenticia'],
    8 => ['Separación de Bienes', 'Servicios Familiares', 'Asesoría y trámite de separación de bienes matrimoniales'],
    9 => ['Demanda Laboral', 'Servicios Laborales', 'Representación en demandas laborales ante JLCA'],
    10 => ['Liquidación por Despido', 'Servicios Laborales', 'Cálculo y gestión de liquidaciones laborales'],
    11 => ['Contrato Laboral', 'Servicios Laborales', 'Redacción y revisión de contratos laborales'],
    12 => ['Defensa Penal', 'Servicios Penales', 'Defensa integral en procesos penales'],
    13 => ['Amparo Penal', 'Servicios Penales', 'Presentación y seguimiento de juicio de amparo'],
    14 => ['Trámite Vehicular', 'Servicios Administrativos', 'Gestión de placas, tenencia y documentos vehiculares'],
    15 => ['Licencia de Conducir', 'Servicios Administrativos', 'Asesoría y gestión de licencia de conducir'],
    16 => ['Infonavit y Afiliaciones', 'Servicios Administrativos', 'Gestión de créditos Infonavit y afiliaciones'],
    17 => ['Registro Civil', 'Trámites Civiles', 'Registro de nacimiento, matrimonio, defunción'],
    18 => ['Permiso de Construcción', 'Trámites Administrativos', 'Gestión de permisos de obra'],
    19 => ['Patente', 'Trámites Administrativos', 'Solicitud de patente y propiedad intelectual'],
];

$userUpdates = [
    2 => 'Lic. Juan Pérez Rodríguez',
    3 => 'Lic. Ana María González López',
    4 => 'Lic. Carlos Alberto Martínez',
    5 => 'Lic. Patricia Sánchez Flores',
    6 => 'Lic. Roberto Díaz Velázquez',
    8 => 'María López Rodríguez',
    9 => 'José García Martínez',
];

$productStmt = $conn->prepare("UPDATE productos SET nombre = ?, categoria = ?, descripcion = ? WHERE id_producto = ?");
foreach ($productUpdates as $id => [$nombre, $categoria, $descripcion]) {
    $productStmt->bind_param('sssi', $nombre, $categoria, $descripcion, $id);
    $productStmt->execute();
}
$productStmt->close();

$userStmt = $conn->prepare("UPDATE usuarios SET nombre = ? WHERE id_usuario = ?");
foreach ($userUpdates as $id => $nombre) {
    $userStmt->bind_param('si', $nombre, $id);
    $userStmt->execute();
}
$userStmt->close();

echo "UTF-8 data repair completed successfully.\n";
