<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-map-marker-alt"></i> Zonas de Entrega
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Zona</th>
                            <th class="text-center">Pedidos</th>
                            <th class="text-right">%</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($zona = $zonas_data->fetch_assoc()): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($zona['municipio']); ?></td>
                            <td class="text-center">
                                <span class="badge badge-primary"><?php echo $zona['total_pedidos']; ?></span>
                            </td>
                            <td class="text-right text-success font-weight-bold">
                                <?php echo $zona['porcentaje']; ?>%
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>