<div class="dashboard-widget">
    <div class="card border-0 shadow border-left-danger">
        <div class="card-header bg-white py-3">
            <h6 class="m-0 font-weight-bold text-danger">
                <i class="fas fa-exclamation-triangle"></i> Pedidos Urgentes
            </h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-borderless" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>Pedido</th>
                            <th class="text-center">Tiempo</th>
                            <th class="text-right">Acción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($pedidos_urgentes->num_rows > 0): ?>
                            <?php while($urgente = $pedidos_urgentes->fetch_assoc()): ?>
                            <tr>
                                <td class="text-truncate" style="max-width: 120px;" title="<?php echo htmlspecialchars($urgente['id_grupo_pedido']); ?>">
                                    <?php echo htmlspecialchars($urgente['id_grupo_pedido']); ?>
                                </td>
                                <td class="text-center">
                                    <span class="badge badge-danger"><?php echo $urgente['minutos_espera']; ?> min</span>
                                </td>
                                <td class="text-right">
                                    <a href="ver_pedido_detalle.php?id_grupo=<?php echo $urgente['id_grupo_pedido']; ?>" class="btn btn-danger btn-sm">
                                        <i class="fas fa-forward"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endwhile; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="3" class="text-center text-muted">
                                    No hay pedidos urgentes
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>