<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(['status' => 'error', 'message' => 'Usuario no autenticado']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true);

if (empty($data)) {
    echo json_encode(['status' => 'error', 'message' => 'No se recibieron datos del pedido']);
    exit;
}

$_SESSION['carrito'] = [];

foreach ($data as $item) {
    if (isset($item['id_producto']) && isset($item['cantidad'])) {
        $_SESSION['carrito'][] = [
            'id_producto' => intval($item['id_producto']),
            'cantidad' => intval($item['cantidad'])
        ];
    }
}

echo json_encode(['status' => 'ok']);
?>