-- ============================================================================
-- MIGRACION: ACTIVAR SALDO EN TABLA CLIENTES
-- ============================================================================

-- 1. Inicializar saldo en clientes con 10000 para todos los clientes
UPDATE clientes
SET saldo = 10000
WHERE saldo = 0 OR saldo IS NULL;

-- 2. Sincronizar con usuarios si es necesario (clientes debe ser fuente de verdad)
UPDATE clientes c
JOIN usuarios u ON c.id_cliente = u.id_usuario
SET c.saldo = 10000
WHERE u.rol = 'cliente' AND c.saldo = 0;

-- 3. Verificar que todos los clientes tienen saldo
SELECT 
    c.id_cliente,
    u.nombre,
    u.email,
    c.saldo,
    u.rol
FROM clientes c
JOIN usuarios u ON c.id_cliente = u.id_usuario
ORDER BY c.id_cliente;

-- 4. Mostrar estadísticas
SELECT 
    COUNT(*) as total_clientes,
    COALESCE(SUM(saldo), 0) as saldo_total,
    AVG(saldo) as promedio_saldo,
    MIN(saldo) as minimo_saldo,
    MAX(saldo) as maximo_saldo
FROM clientes;

-- Nota: Después de ejecutar este script, todas las queries deben:
-- - LEER saldo de: clientes.saldo (en lugar de usuarios.saldo)
-- - ACTUALIZAR saldo de: clientes.saldo (en lugar de usuarios.saldo)
-- - LOGIN debe obtener saldo de: clientes.saldo
