<div class="dashboard-widget">
    <div class="card border-0 shadow border-left-warning">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-warning">
                <i class="fas fa-chart-line-down"></i> Productos con Menos Ventas
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Ventas</th>
                            <th class="text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($producto = $menos_vendidos->fetch_assoc()): ?>
                        <tr>
                            <td class="text-truncate" style="max-width: 100px;" title="<?php echo htmlspecialchars($producto['nombre']); ?>">
                                <?php echo htmlspecialchars($producto['nombre']); ?>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-warning"><?php echo $producto['total_vendido']; ?></span>
                            </td>
                            <td class="text-right">
                                <a href="editar_producto.php?id=<?php echo $producto['id_producto']; ?>" class="btn btn-warning btn-sm">
                                    <i class="fas fa-edit"></i>
                                </a>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>