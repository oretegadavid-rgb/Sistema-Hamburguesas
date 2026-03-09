<?php
require 'auth_guard.php';

$id_producto = (int) ($_GET['id'] ?? 0);

if ($id_producto > 0) {
    $sql = "DELETE FROM productos WHERE id_producto = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("i", $id_producto);
    
    if ($stmt->execute()) {
        header("Location: gestionar_productos.php?success=Producto eliminado correctamente");
    } else {
        header("Location: gestionar_productos.php?error=Error al eliminar el producto");
    }
    exit;
} else {
    header("Location: gestionar_productos.php");
    exit;
}
?>