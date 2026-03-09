<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-tachometer-alt"></i> Métricas de Productividad
            </h6>
        </div>
        <div class="card-body">
            <div class="row text-center">
                <div class="col-6 mb-3">
                    <div class="h4 text-success"><?php echo $metricas['pedidos_por_hora']; ?></div>
                    <small class="text-muted">Pedidos/Hora</small>
                </div>
                <div class="col-6 mb-3">
                    <div class="h4 text-primary"><?php echo $metricas['items_por_pedido']; ?></div>
                    <small class="text-muted">Items/Pedido</small>
                </div>
                <div class="col-6">
                    <div class="h4 text-info">$<?php echo number_format($metricas['valor_promedio_pedido'], 2); ?></div>
                    <small class="text-muted">Ticket Promedio</small>
                </div>
                <div class="col-6">
                    <div class="h4 text-warning"><?php echo $metricas['eficiencia']; ?>%</div>
                    <small class="text-muted">Eficiencia</small>
                </div>
            </div>
        </div>
    </div>
</div>