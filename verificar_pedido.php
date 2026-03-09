<?php
include 'conexion.php'; // Tu conexión a la DB

// 1. Obtenemos el ID de grupo desde la URL (que viene en el QR)
$id_grupo_pedido = isset($_GET['id']) ? $_GET['id'] : '';

$pedido_items = [];
$info_usuario = null;
$total_pedido = 0;

if (!empty($id_grupo_pedido)) {
    // 2. Buscamos los artículos del pedido en el historial usando el ID de grupo
    //    Usamos JOIN para obtener también el nombre y precio del producto
    //    y los datos del usuario.
    // ¡DEBES AJUSTAR LOS NOMBRES DE TABLAS Y CAMPOS!
    
    $sql = "
        SELECT 
            ph.cantidad, 
            p.nombre AS producto_nombre, 
            p.precio AS producto_precio,
            u.nombre AS usuario_nombre,
            u.email AS usuario_email
        FROM 
            pedidos_historial AS ph
        JOIN 
            productos AS p ON ph.id_producto = p.id_producto
        JOIN
            usuarios AS u ON ph.id_usuario = u.id
        WHERE 
            ph.id_grupo_pedido = ?
    ";
    
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $id_grupo_pedido);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($resultado->num_rows > 0) {
        while ($row = $resultado->fetch_assoc()) {
            $pedido_items[] = $row;
            
            // Guardamos la info del usuario (solo se necesita una vez)
            if ($info_usuario === null) {
                $info_usuario = [
                    'nombre' => $row['usuario_nombre'],
                    'email' => $row['usuario_email']
                ];
            }
            
            // Calculamos el total
            $total_pedido += $row['producto_precio'] * $row['cantidad'];
        }
    }
    $stmt->close();
}
$conexion->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Verificación de Pedido</title>
    <style>
        body { font-family: sans-serif; padding: 20px; background-color: #f4f4f4; }
        .verificacion-box {
            max-width: 600px;
            margin: auto;
            background: #fff;
            border: 3px solid #ccc;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .header { padding: 20px; text-align: center; border-bottom: 3px solid #ccc; }
        .contenido { padding: 30px; }
        .header.valido { background-color: #28a745; color: white; }
        .header.invalido { background-color: #dc3545; color: white; }
        .item-lista { list-style: none; padding: 0; }
        .item-lista li { 
            padding: 15px; 
            border-bottom: 1px solid #eee;
            display: flex;
            justify-content: space-between;
            font-size: 1.1rem;
        }
        .item-lista li:last-child { border-bottom: none; }
        .item-lista .cantidad { font-weight: bold; margin-right: 10px; }
        .total-row {
            margin-top: 20px;
            padding-top: 20px;
            border-top: 2px solid #333;
            text-align: right;
            font-size: 1.5rem;
            font-weight: bold;
        }
    </style>
</head>
<body>

    <div class="verificacion-box">
        <?php if (!empty($pedido_items)): ?>
            
            <div class="header valido">
                <h1>✓ PEDIDO VÁLIDO</h1>
            </div>
            <div class="contenido">
                <h3>Pedido Grupo #: <?php echo htmlspecialchars($id_grupo_pedido); ?></h3>
                <p><strong>Cliente:</strong> <?php echo htmlspecialchars($info_usuario['nombre']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($info_usuario['email']); ?></p>
                
                <hr>
                
                <h3>Artículos del Pedido:</h3>
                <ul class="item-lista">
                    <?php foreach ($pedido_items as $item): ?>
                        <li>
                            <div>
                                <span class="cantidad"><?php echo $item['cantidad']; ?>x</span>
                                <?php echo htmlspecialchars($item['producto_nombre']); ?>
                            </div>
                            <span>
                                $<?php echo number_format($item['producto_precio'] * $item['cantidad'], 2); ?>
                            </span>
                        </li>
                    <?php endforeach; ?>
                </ul>
                
                <div class="total-row">
                    TOTAL: $<?php echo number_format($total_pedido, 2); ?>
                </div>

            </div>

        <?php else: ?>
            
            <div class="header invalido">
                <h1>X PEDIDO INVÁLIDO</h1>
            </div>
            <div class="contenido">
                <p>El código QR no corresponde a un pedido válido o ya fue entregado.</p>
                <p>ID Buscado: <?php echo htmlspecialchars($id_grupo_pedido); ?></p>
            </div>

        <?php endif; ?>
    </div>

</body>
</html>
