<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chart-line"></i> Estadísticas Rápidas
            </h6>
        </div>
        <div class="card-body p-0">
            <div class="row no-gutters">
                <div class="col-6 border-right">
                    <div class="p-3 text-center">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Productos</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_productos']; ?></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 text-center">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Pedidos Hoy</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pedidos_hoy']; ?></div>
                    </div>
                </div>
            </div>
            <div class="row no-gutters border-top">
                <div class="col-6 border-right">
                    <div class="p-3 text-center">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pendientes</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['pedidos_pendientes']; ?></div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 text-center">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Clientes</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats['total_clientes']; ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>