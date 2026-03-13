<?php
// Database configuration constants
define("DB_ENCODE", "utf8");
define("DB_HOST",   "localhost");
define("DB_NAME",   "Despacho");
define("DB_USERNAME", "root");
define("DB_PASSWORD", "");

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