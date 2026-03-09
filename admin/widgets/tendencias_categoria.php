<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chart-line"></i> Tendencias por Categoría
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Categoría</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-right">Crecimiento</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($tendencias_categorias as $categoria): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($categoria['categoria']); ?></td>
                            <td class="text-center">
                                <span class="badge badge-primary"><?php echo $categoria['pedidos_mes_actual']; ?></span>
                            </td>
                            <td class="text-right">
                                <?php if ($categoria['crecimiento'] > 0): ?>
                                    <span class="text-success font-weight-bold">↑ <?php echo $categoria['crecimiento']; ?>%</span>
                                <?php elseif ($categoria['crecimiento'] < 0): ?>
                                    <span class="text-danger font-weight-bold">↓ <?php echo abs($categoria['crecimiento']); ?>%</span>
                                <?php else: ?>
                                    <span class="text-muted">0%</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>