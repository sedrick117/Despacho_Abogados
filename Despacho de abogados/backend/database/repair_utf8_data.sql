SET NAMES utf8mb4;

ALTER DATABASE `Despacho` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `productos` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
ALTER TABLE `usuarios` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `productos` SET
  `nombre` = 'Divorcio Express',
  `categoria` = 'Servicios Civiles',
  `descripcion` = 'Trámite rápido de disolución vincular sin contestación'
WHERE `id_producto` = 1;

UPDATE `productos` SET
  `nombre` = 'Asesoría Civil',
  `categoria` = 'Servicios Civiles',
  `descripcion` = 'Consulta de 1 hora sobre temas civiles, laborales y mercantiles'
WHERE `id_producto` = 2;

UPDATE `productos` SET
  `nombre` = 'Redacción de Contratos',
  `categoria` = 'Servicios Civiles',
  `descripcion` = 'Redacción, revisión y asesoría en contratos mercantiles'
WHERE `id_producto` = 3;

UPDATE `productos` SET
  `nombre` = 'Herencia y Sucesión',
  `categoria` = 'Servicios Civiles',
  `descripcion` = 'Asesoría completa en procesos de herencia'
WHERE `id_producto` = 4;

UPDATE `productos` SET
  `nombre` = 'Mediación de Conflictos',
  `categoria` = 'Servicios Civiles',
  `descripcion` = 'Sesiones de mediación para resolver disputas'
WHERE `id_producto` = 5;

UPDATE `productos` SET
  `nombre` = 'Custodia de Menores',
  `categoria` = 'Servicios Familiares',
  `descripcion` = 'Representación legal en procesos de custodia'
WHERE `id_producto` = 6;

UPDATE `productos` SET
  `nombre` = 'Pensión Alimenticia',
  `categoria` = 'Servicios Familiares',
  `descripcion` = 'Trámite de fijación o modificación de pensión alimenticia'
WHERE `id_producto` = 7;

UPDATE `productos` SET
  `nombre` = 'Separación de Bienes',
  `categoria` = 'Servicios Familiares',
  `descripcion` = 'Asesoría y trámite de separación de bienes matrimoniales'
WHERE `id_producto` = 8;

UPDATE `productos` SET
  `nombre` = 'Demanda Laboral',
  `categoria` = 'Servicios Laborales',
  `descripcion` = 'Representación en demandas laborales ante JLCA'
WHERE `id_producto` = 9;

UPDATE `productos` SET
  `nombre` = 'Liquidación por Despido',
  `categoria` = 'Servicios Laborales',
  `descripcion` = 'Cálculo y gestión de liquidaciones laborales'
WHERE `id_producto` = 10;

UPDATE `productos` SET
  `nombre` = 'Contrato Laboral',
  `categoria` = 'Servicios Laborales',
  `descripcion` = 'Redacción y revisión de contratos laborales'
WHERE `id_producto` = 11;

UPDATE `productos` SET
  `nombre` = 'Defensa Penal',
  `categoria` = 'Servicios Penales',
  `descripcion` = 'Defensa integral en procesos penales'
WHERE `id_producto` = 12;

UPDATE `productos` SET
  `nombre` = 'Amparo Penal',
  `categoria` = 'Servicios Penales',
  `descripcion` = 'Presentación y seguimiento de juicio de amparo'
WHERE `id_producto` = 13;

UPDATE `productos` SET
  `nombre` = 'Trámite Vehicular',
  `categoria` = 'Servicios Administrativos',
  `descripcion` = 'Gestión de placas, tenencia y documentos vehiculares'
WHERE `id_producto` = 14;

UPDATE `productos` SET
  `nombre` = 'Licencia de Conducir',
  `categoria` = 'Servicios Administrativos',
  `descripcion` = 'Asesoría y gestión de licencia de conducir'
WHERE `id_producto` = 15;

UPDATE `productos` SET
  `nombre` = 'Infonavit y Afiliaciones',
  `categoria` = 'Servicios Administrativos',
  `descripcion` = 'Gestión de créditos Infonavit y afiliaciones'
WHERE `id_producto` = 16;

UPDATE `productos` SET
  `nombre` = 'Registro Civil',
  `categoria` = 'Trámites Civiles',
  `descripcion` = 'Registro de nacimiento, matrimonio, defunción'
WHERE `id_producto` = 17;

UPDATE `productos` SET
  `nombre` = 'Permiso de Construcción',
  `categoria` = 'Trámites Administrativos',
  `descripcion` = 'Gestión de permisos de obra'
WHERE `id_producto` = 18;

UPDATE `productos` SET
  `nombre` = 'Patente',
  `categoria` = 'Trámites Administrativos',
  `descripcion` = 'Solicitud de patente y propiedad intelectual'
WHERE `id_producto` = 19;

UPDATE `usuarios` SET `nombre` = 'Lic. Juan Pérez Rodríguez' WHERE `id_usuario` = 2;
UPDATE `usuarios` SET `nombre` = 'Lic. Ana María González López' WHERE `id_usuario` = 3;
UPDATE `usuarios` SET `nombre` = 'Lic. Carlos Alberto Martínez' WHERE `id_usuario` = 4;
UPDATE `usuarios` SET `nombre` = 'Lic. Patricia Sánchez Flores' WHERE `id_usuario` = 5;
UPDATE `usuarios` SET `nombre` = 'Lic. Roberto Díaz Velázquez' WHERE `id_usuario` = 6;
UPDATE `usuarios` SET `nombre` = 'María López Rodríguez' WHERE `id_usuario` = 8;
UPDATE `usuarios` SET `nombre` = 'José García Martínez' WHERE `id_usuario` = 9;
