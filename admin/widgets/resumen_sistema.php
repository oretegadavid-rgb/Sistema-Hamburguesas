<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-info-circle"></i> Resumen del Sistema
            </h6>
        </div>
        <div class="card-body">
            <div class="text-center mb-3">
            </div>
            <p class="small">¡Hola, <strong><?php echo $admin_nombre; ?></strong>!</p>
            <div class="mb-3">
                <div class="d-flex justify-content-between small">
                    <span>Productos activos:</span>
                    <strong><?php echo $stats['total_productos']; ?></strong>
                </div>
                <div class="d-flex justify-content-between small">
                    <span>Clientes registrados:</span>
                    <strong><?php echo $stats['total_clientes']; ?></strong>
                </div>
                <div class="d-flex justify-content-between small">
                    <span>Pedidos hoy:</span>
                    <strong class="text-success"><?php echo $stats['pedidos_hoy']; ?></strong>
                </div>
                <div class="d-flex justify-content-between small">
                    <span>Pendientes:</span>
                    <strong class="text-warning"><?php echo $stats['pedidos_pendientes']; ?></strong>
                </div>
            </div>
            <a href="gestionar_pedidos.php" class="btn btn-primary btn-sm btn-block">
                <i class="fas fa-arrow-right"></i> Ir a Pedidos
            </a>
        </div>
    </div>
</div>