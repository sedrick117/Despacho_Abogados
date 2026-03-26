<?php
// Database configuration constants
define("DB_ENCODE", "utf8mb4");
define("DB_HOST",   "localhost");
define("DB_NAME",   "Despacho");
define("DB_USERNAME", "root");
define("DB_PASSWORD", "");

// Auth/JWT configuration
define("JWT_SECRET_KEY", getenv('JWT_SECRET_KEY') ?: 'your-secret-key-change-this');
define("JWT_ALGORITHM", getenv('JWT_ALGORITHM') ?: 'HS256');
define("JWT_EXPIRES_IN", intval(getenv('JWT_EXPIRES_IN') ?: 604800));

$jwtPersistenceRaw = strtolower((string)(getenv('ENABLE_JWT_PERSISTENCE') ?: 'true'));
define("ENABLE_JWT_PERSISTENCE", in_array($jwtPersistenceRaw, ['1', 'true', 'yes', 'on'], true));

// Create database connection directly here to avoid circular dependency
$conexion = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
mysqli_set_charset($conexion, DB_ENCODE);
if ($conexion->connect_error) {
    die("Database connection failed: " . $conexion->connect_error);
}

// Make connection globally accessible
$GLOBALS['conn'] = $conexion;
global $conn;
$conn = $conexion;
?>