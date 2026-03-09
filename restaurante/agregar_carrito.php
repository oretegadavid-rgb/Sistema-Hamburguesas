<?php
session_start();

// Verificar que el usuario haya iniciado sesión
if (!isset($_SESSION['usuario'])) {
    echo "<script>alert('Debes iniciar sesión para agregar productos.'); window.location.href='productos.php';</script>";
    exit;
}

// Recibir id_producto y cantidad
$id_producto = $_POST['id_producto'] ?? null;
$cantidad = $_POST['cantidad'] ?? 1;
$cantidad = max(1, (int)$cantidad); // mínimo 1

if (!$id_producto) {
    echo "<script>alert('Producto no válido.'); window.location.href='productos.php';</script>";
    exit;
}

// Inicializar carrito
if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Revisar si el producto ya está
$existe = false;
foreach ($_SESSION['carrito'] as &$item) {
    if (isset($item['id_producto']) && $item['id_producto'] == $id_producto) {
        $item['cantidad'] += $cantidad;
        $existe = true;
        break;
    }
}
unset($item);

if (!$existe) {
    $_SESSION['carrito'][] = [
        'id_producto' => (int)$id_producto,
        'cantidad' => $cantidad
    ];
}

echo "<script>alert('Producto agregado al carrito.'); window.location.href='productos.php';</script>";
