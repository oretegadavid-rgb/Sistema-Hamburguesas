<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-user-chart"></i> Métricas de Clientes
            </h6>
        </div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-6 mb-3">
                    <div class="h4 text-primary">$<?php echo number_format($metricas_clientes['ticket_promedio'], 2); ?></div>
                    <small class="text-muted">Ticket Promedio</small>
                </div>
                <div class="col-6 mb-3">
                    <div class="h4 text-success"><?php echo $metricas_clientes['frecuencia_promedio']; ?></div>
                    <small class="text-muted">Pedidos/Cliente</small>
                </div>
                <div class="col-6">
                    <div class="h4 text-info"><?php echo $metricas_clientes['nuevos_hoy']; ?></div>
                    <small class="text-muted">Nuevos Hoy</small>
                </div>
                <div class="col-6">
                    <div class="h4 text-warning"><?php echo $metricas_clientes['recurrentes_hoy']; ?></div>
                    <small class="text-muted">Recurrentes Hoy</small>
                </div>
            </div>
        </div>
    </div>
</div>