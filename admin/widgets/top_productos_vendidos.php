<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-fire"></i> Top Productos Más Vendidos
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th class="text-center">Ventas</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($producto = $top_productos->fetch_assoc()): ?>
                        <tr>
                            <td class="text-truncate" style="max-width: 100px;" title="<?php echo htmlspecialchars($producto['nombre']); ?>">
                                <?php echo htmlspecialchars($producto['nombre']); ?>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-primary"><?php echo $producto['total_vendido']; ?></span>
                            </td>
                            <td class="text-right text-success font-weight-bold">
                                $<?php echo number_format($producto['total_ingresos'], 2); ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>