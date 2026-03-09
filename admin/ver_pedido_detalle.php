<?php
require 'auth_guard.php';

$id_grupo_pedido = trim($_GET['id_grupo'] ?? '');
if (empty($id_grupo_pedido)) {
    header("Location: gestionar_pedidos.php");
    exit;
}

$sql_items = "
    SELECT 
        p.nombre AS nombre_producto, 
        ph.cantidad, 
        p.precio AS precio_unitario,
        (ph.cantidad * p.precio) AS subtotal
    FROM 
        pedidos_historial ph
    JOIN 
        productos p ON ph.id_producto = p.id_producto
    WHERE 
        ph.id_grupo_pedido = ?;
";
$stmt_items = $conexion->prepare($sql_items);
$stmt_items->bind_param("s", $id_grupo_pedido);
$stmt_items->execute();
$resultado_items = $stmt_items->get_result();

$sql_info = "
    SELECT 
        u.nombre AS nombre_cliente,
        u.email AS email_cliente,
        MAX(ph.fecha_pedido) as fecha_pedido,
        de.estado,
        de.municipio,
        de.colonia,
        de.calle,
        de.numero_exterior,
        de.numero_interior,
        de.codigo_postal,
        de.telefono,
        de.referencias,
        pd.nombre_titular,
        pd.total as monto_total
    FROM 
        pedidos_historial ph
    JOIN 
        usuarios u ON ph.id_usuario = u.id
    LEFT JOIN
        pedidos pd ON ph.id_grupo_pedido = pd.id_grupo_pedido
    LEFT JOIN
        direcciones_entrega de ON pd.id_direccion = de.id_direccion
    WHERE 
        ph.id_grupo_pedido = ?
    GROUP BY
        u.nombre, u.email, de.estado, de.municipio, de.colonia, de.calle, 
        de.numero_exterior, de.numero_interior, de.codigo_postal, de.telefono, 
        de.referencias, pd.nombre_titular, pd.total;
";
$stmt_info = $conexion->prepare($sql_info);
$stmt_info->bind_param("s", $id_grupo_pedido);
$stmt_info->execute();
$info_pedido = $stmt_info->get_result()->fetch_assoc();

$gran_total = 0;

require 'header.php'; 
?>

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Detalle del Pedido #<?php echo $id_grupo_pedido; ?></h1>
    <a href="gestionar_pedidos.php" class="d-none d-sm-inline-block btn btn-sm btn-secondary shadow-sm">
        <i class="fas fa-arrow-left fa-sm text-white-50"></i> Volver
    </a>
</div>

<div class="row">
    <div class="col-lg-8">
        <!-- Información del Cliente -->
        <?php if ($info_pedido): ?>
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Información del Cliente</h6>
            </div>
            <div class="card-body">
                <p><strong>Cliente:</strong> <?php echo htmlspecialchars($info_pedido['nombre_cliente']); ?></p>
                <p><strong>Email:</strong> <?php echo htmlspecialchars($info_pedido['email_cliente']); ?></p>
                <p><strong>Fecha:</strong> <?php echo $info_pedido['fecha_pedido']; ?></p>
            </div>
        </div>
        <?php endif; ?>

        <!-- Información de Entrega -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">📦 Dirección de Entrega</h6>
            </div>
            <div class="card-body">
                <?php if (!empty($info_pedido['calle'])): ?>
                    <p><strong>Dirección:</strong> 
                        <?php echo htmlspecialchars($info_pedido['calle']); ?> 
                        #<?php echo htmlspecialchars($info_pedido['numero_exterior']); ?>
                        <?php if (!empty($info_pedido['numero_interior'])): ?>
                            Int. <?php echo htmlspecialchars($info_pedido['numero_interior']); ?>
                        <?php endif; ?>
                    </p>
                    <p><strong>Colonia:</strong> <?php echo htmlspecialchars($info_pedido['colonia']); ?></p>
                    <p><strong>Municipio:</strong> <?php echo htmlspecialchars($info_pedido['municipio']); ?></p>
                    <p><strong>Estado:</strong> <?php echo htmlspecialchars($info_pedido['estado']); ?></p>
                    <p><strong>C.P.:</strong> <?php echo htmlspecialchars($info_pedido['codigo_postal']); ?></p>
                    <p><strong>Teléfono:</strong> <?php echo htmlspecialchars($info_pedido['telefono']); ?></p>
                    <?php if (!empty($info_pedido['referencias'])): ?>
                        <p><strong>Referencias:</strong> <?php echo htmlspecialchars($info_pedido['referencias']); ?></p>
                    <?php endif; ?>
                    <?php if (!empty($info_pedido['nombre_titular'])): ?>
                        <p><strong>Titular del pago:</strong> <?php echo htmlspecialchars($info_pedido['nombre_titular']); ?></p>
                    <?php endif; ?>
                <?php else: ?>
                    <p class="text-muted">No se registró dirección de entrega (posible recoger en local)</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Detalle del Pedido -->
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Detalle del Pedido</h6>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead>
                            <tr>
                                <th>Producto</th>
                                <th>Precio Unitario</th>
                                <th>Cantidad</th>
                                <th>Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php while($item = $resultado_items->fetch_assoc()): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($item['nombre_producto']); ?></td>
                                <td>$<?php echo number_format($item['precio_unitario'], 2); ?></td>
                                <td><?php echo $item['cantidad']; ?></td>
                                <td>$<?php echo number_format($item['subtotal'], 2); ?></td>
                            </tr>
                            <?php $gran_total += $item['subtotal']; ?>
                            <?php endwhile; ?>
                            
                            <tr class="table-success">
                                <th colspan="3" class="text-right">GRAN TOTAL:</th>
                                <th>$<?php echo number_format($gran_total, 2); ?></th>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <a href="completar_pedido.php?id_grupo=<?php echo $id_grupo_pedido; ?>" class="btn btn-success" onclick="return confirm('¿Confirmar que este pedido fue entregado?');">
                    <i class="fas fa-check"></i> Marcar como Entregado
                </a>
            </div>
        </div>
    </div>
</div>

<?php require 'footer.php'; ?>