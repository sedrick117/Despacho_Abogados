<?php
require_once "global.php";
header('Content-Type: application/json; charset=utf-8');
$conexion = new mysqli(DB_HOST, DB_USERNAME, DB_PASSWORD, DB_NAME);
mysqli_set_charset($conexion, DB_ENCODE);
if ($conexion->connect_error) die("Fallo la conexión: " . $conexion->connect_error);

function ejecutarConsulta($sql)
{
    global $conexion;
    return $conexion->query($sql);
}
function ejecutarConsultaSimpleFila($sql)
{
    global $conexion;
    $res = $conexion->query($sql);
    return $res->fetch_assoc();
}
function ejecutarUpdate($sql)
{
    global $conexion;
    if (!$conexion->query($sql)) return "ERROR DE UPDATE: " . $conexion->error;
    return $conexion->affected_rows;
}
function limpiarCadena($str)
{
    global $conexion;
    return htmlspecialchars(trim($conexion->real_escape_string($str)));
}
