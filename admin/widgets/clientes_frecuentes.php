<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-users"></i> Clientes Frecuentes
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($clientes_data as $cliente): ?>
                        <tr>
                            <td class="text-truncate" style="max-width: 100px;" title="<?php echo htmlspecialchars($cliente['nombre']); ?>">
                                <?php echo htmlspecialchars($cliente['nombre']); ?>
                            </td>
                            <td class="text-center">
                                <span class="badge badge-primary"><?php echo $cliente['total_pedidos']; ?></span>
                            </td>
                            <td class="text-right text-success font-weight-bold">
                                $<?php echo number_format($cliente['total_gastado'], 2); ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>