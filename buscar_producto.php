<?php
require 'conexion.php';

$consulta = isset($_POST['consulta']) ? $_POST['consulta'] : '';

$stmt = $conexion->prepare("SELECT id_producto, nombre, precio FROM productos WHERE nombre LIKE CONCAT('%', ?, '%')");
$stmt->bind_param("s", $consulta);
$stmt->execute();

$result = $stmt->get_result();
$productos = [];
while ($fila = $result->fetch_assoc()) {
    $productos[] = $fila;
}

header('Content-Type: application/json');
echo json_encode($productos);

