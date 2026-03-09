<div class="dashboard-widget">
    <div class="card border-0 shadow border-left-info">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-info">
                <i class="fas fa-calendar-week"></i> Resumen de la Semana
            </h6>
        </div>
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Ventas Totales:</span>
                <strong class="text-success">$<?php echo number_format($resumen_semana['ventas_totales'], 2); ?></strong>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Pedidos Completados:</span>
                <strong class="text-primary"><?php echo $resumen_semana['pedidos_completados']; ?></strong>
            </div>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <span>Nuevos Clientes:</span>
                <strong class="text-info"><?php echo $resumen_semana['nuevos_clientes']; ?></strong>
            </div>
            <div class="d-flex justify-content-between align-items-center">
                <span>Productos Vendidos:</span>
                <strong class="text-warning"><?php echo $resumen_semana['productos_vendidos']; ?></strong>
            </div>
        </div>
    </div>
</div>