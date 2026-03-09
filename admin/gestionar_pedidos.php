<?php
require 'auth_guard.php';

$query = "
    SELECT 
        ph.id_grupo_pedido, 
        MAX(ph.fecha_pedido) AS fecha, 
        u.nombre AS nombre_cliente, 
        SUM(ph.cantidad) AS total_items, 
        SUM(ph.cantidad * p.precio) AS total_precio,
        pd.status as estado_pedido,
        de.municipio,
        de.colonia,
        de.telefono
    FROM 
        pedidos_historial ph
    JOIN 
        usuarios u ON ph.id_usuario = u.id
    JOIN 
        productos p ON ph.id_producto = p.id_producto
    LEFT JOIN
        pedidos pd ON ph.id_grupo_pedido = pd.id_grupo_pedido
    LEFT JOIN
        direcciones_entrega de ON pd.id_direccion = de.id_direccion
    WHERE
        ph.status = 'Pendiente'
    GROUP BY 
        ph.id_grupo_pedido
    ORDER BY 
        fecha ASC;
";
$resultado = $conexion->query($query);

// Estadísticas de pedidos
$query_stats_pedidos = "
    SELECT 
        COUNT(DISTINCT id_grupo_pedido) as total_pendientes,
        SUM(cantidad) as total_items_pendientes,
        SUM(cantidad * (SELECT precio FROM productos WHERE id_producto = ph.id_producto)) as valor_total_pendiente,
        AVG(TIMESTAMPDIFF(MINUTE, fecha_pedido, NOW())) as tiempo_espera_promedio
    FROM pedidos_historial ph
    WHERE status = 'Pendiente'
";
$stats_pedidos = $conexion->query($query_stats_pedidos)->fetch_assoc();

// Pedidos por estado hoy
$query_pedidos_hoy = "
    SELECT 
        status,
        COUNT(DISTINCT id_grupo_pedido) as cantidad
    FROM pedidos_historial 
    WHERE DATE(fecha_pedido) = CURDATE()
    GROUP BY status
";
$result_pedidos_hoy = $conexion->query($query_pedidos_hoy);
$pedidos_hoy_data = [];
while($row = $result_pedidos_hoy->fetch_assoc()) {
    $pedidos_hoy_data[] = $row;
}

require 'header.php'; 
?>

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Gestión de Pedidos</h1>
</div>

<!-- Content Row - Estadísticas -->
<div class="row">

    <!-- Pedidos Pendientes -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Pedidos Pendientes</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats_pedidos['total_pendientes']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Items Pendientes -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Items por Preparar</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats_pedidos['total_items_pendientes']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-utensils fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Valor Pendiente -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Valor Pendiente</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($stats_pedidos['valor_total_pendiente'], 2); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tiempo Espera -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Tiempo Espera Prom.</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            <?php 
                                $minutos = $stats_pedidos['tiempo_espera_promedio'] ?? 0;
                                if ($minutos < 60) {
                                    echo number_format($minutos) . ' min';
                                } else {
                                    echo number_format($minutos/60, 1) . ' h';
                                }
                            ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-stopwatch fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Content Row - Gráficos -->
<div class="row">

    <!-- Distribución de Pedidos Hoy -->
    <div class="col-xl-6 col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Pedidos de Hoy</h6>
            </div>
            <div class="card-body">
                <div class="chart-pie pt-4 pb-2">
                    <canvas id="pedidosHoyChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Eficiencia de Tiempos -->
    <div class="col-xl-6 col-lg-6">
        <div class="card shadow mb-4">
            <div class="card-header py-3">
                <h6 class="m-0 font-weight-bold text-primary">Tiempos de Procesamiento</h6>
            </div>
            <div class="card-body">
                <div class="chart-bar">
                    <canvas id="tiemposProcesamientoChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- DataTales Example -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Pedidos Pendientes</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID Pedido</th>
                        <th>Fecha</th>
                        <th>Cliente</th>
                        <th>Ubicación</th>
                        <th>N° Items</th>
                        <th>Monto Total</th>
                        <th>Tiempo Espera</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($pedido = $resultado->fetch_assoc()): 
                        // Calcular tiempo de espera
                        $fecha_pedido = new DateTime($pedido['fecha']);
                        $ahora = new DateTime();
                        $diferencia = $ahora->diff($fecha_pedido);
                        $minutos_espera = ($diferencia->h * 60) + $diferencia->i;
                        
                        // Información de ubicación
                        $ubicacion = "Sin dirección";
                        if (!empty($pedido['municipio']) && !empty($pedido['colonia'])) {
                            $ubicacion = $pedido['municipio'] . " - " . $pedido['colonia'];
                        }
                    ?>
                    <tr>
                        <td><?php echo $pedido['id_grupo_pedido']; ?></td>
                        <td><?php echo $pedido['fecha']; ?></td>
                        <td><?php echo htmlspecialchars($pedido['nombre_cliente']); ?></td>
                        <td>
                            <small><?php echo htmlspecialchars($ubicacion); ?></small>
                            <?php if (!empty($pedido['telefono'])): ?>
                            <br><small class="text-muted">📞 <?php echo $pedido['telefono']; ?></small>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <span class="badge badge-info"><?php echo $pedido['total_items']; ?></span>
                        </td>
                        <td class="text-success font-weight-bold">$<?php echo number_format($pedido['total_precio'], 2); ?></td>
                        <td>
                            <span class="badge <?php echo $minutos_espera > 30 ? 'badge-danger' : ($minutos_espera > 15 ? 'badge-warning' : 'badge-success'); ?>">
                                <?php echo $minutos_espera; ?> min
                            </span>
                        </td>
                        <td>
                            <a href="ver_pedido_detalle.php?id_grupo=<?php echo $pedido['id_grupo_pedido']; ?>" class="btn btn-info btn-sm">
                                <i class="fas fa-eye"></i> Ver Detalle
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Page level plugins -->
<script src="vendor/chart.js/Chart.min.js"></script>
<script src="vendor/datatables/jquery.dataTables.min.js"></script>
<script src="vendor/datatables/dataTables.bootstrap4.min.js"></script>

<!-- Page level custom scripts -->
<script>
$(document).ready(function() {
    $('#dataTable').DataTable({
        "language": {
            "url": "//cdn.datatables.net/plug-ins/1.10.20/i18n/Spanish.json"
        },
        "order": [[5, "desc"]] // Ordenar por tiempo de espera
    });
});

// Gráfico de Pedidos de Hoy
var ctx1 = document.getElementById('pedidosHoyChart').getContext('2d');
var pedidosHoyChart = new Chart(ctx1, {
    type: 'doughnut',
    data: {
        labels: ['Pendientes', 'Completados', 'En Proceso'],
        datasets: [{
            data: [<?php 
                $pendientes = 0;
                $completados = 0;
                foreach($pedidos_hoy_data as $pedido) {
                    if($pedido['status'] == 'Pendiente') $pendientes = $pedido['cantidad'];
                    if($pedido['status'] == 'Completado') $completados = $pedido['cantidad'];
                }
                echo $pendientes . ',' . $completados . ',0';
            ?>],
            backgroundColor: ['#f6c23e', '#1cc88a', '#4e73df'],
            hoverBackgroundColor: ['#dda20a', '#17a673', '#2e59d9'],
        }]
    },
    options: {
        maintainAspectRatio: false,
    }
});

// Gráfico de Tiempos de Procesamiento (ejemplo)
var ctx2 = document.getElementById('tiemposProcesamientoChart').getContext('2d');
var tiemposProcesamientoChart = new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: ['<15 min', '15-30 min', '>30 min'],
        datasets: [{
            label: 'Pedidos por Tiempo',
            backgroundColor: ['#1cc88a', '#f6c23e', '#e74a3b'],
            data: [8, 5, 2] // Valores de ejemplo
        }]
    },
    options: {
        maintainAspectRatio: false,
        scales: {
            y: {
                beginAtZero: true
            }
        }
    }
});
</script>

<?php require 'footer.php'; ?>