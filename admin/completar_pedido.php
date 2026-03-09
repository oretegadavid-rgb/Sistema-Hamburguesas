<?php
require 'auth_guard.php';

$id_grupo_pedido = trim($_GET['id_grupo'] ?? '');

if (!empty($id_grupo_pedido)) {
    // Iniciar transacción para asegurar consistencia
    $conexion->begin_transaction();
    
    try {
        // Actualizar pedidos_historial
        $sql1 = "UPDATE pedidos_historial SET status = 'Completado' WHERE id_grupo_pedido = ?";
        $stmt1 = $conexion->prepare($sql1);
        $stmt1->bind_param("s", $id_grupo_pedido);
        $stmt1->execute();
        
        // Actualizar tabla pedidos (si existe)
        $sql2 = "UPDATE pedidos SET status = 'entregado' WHERE id_grupo_pedido = ?";
        $stmt2 = $conexion->prepare($sql2);
        $stmt2->bind_param("s", $id_grupo_pedido);
        $stmt2->execute();
        
        $conexion->commit();
        header("Location: gestionar_pedidos.php?success=Pedido marcado como completado");
        
    } catch (Exception $e) {
        $conexion->rollback();
        header("Location: gestionar_pedidos.php?error=Error al completar el pedido: " . $e->getMessage());
    }
    exit;
} else {
    header("Location: gestionar_pedidos.php");
    exit;
}
?>