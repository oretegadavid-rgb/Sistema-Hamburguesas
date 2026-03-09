<?php
require 'auth_guard.php';

// Consulta para productos
$query = "SELECT id_producto, nombre, precio, categoria FROM productos ORDER BY categoria, nombre";
$resultado = $conexion->query($query);

// Consultas para gráficos de productos
$query_stats_productos = "
    SELECT 
        COUNT(*) as total,
        COUNT(DISTINCT categoria) as categorias,
        AVG(precio) as precio_promedio,
        MAX(precio) as precio_max,
        MIN(precio) as precio_min
    FROM productos
";
$stats_productos = $conexion->query($query_stats_productos)->fetch_assoc();

$query_productos_categoria = "
    SELECT categoria, COUNT(*) as cantidad 
    FROM productos 
    GROUP BY categoria
";
$result_categorias = $conexion->query($query_productos_categoria);
$categorias_count = [];
while($row = $result_categorias->fetch_assoc()) {
    $categorias_count[] = $row;
}

require 'header.php'; 
?>

<!-- Page Heading -->
<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Gestión de Productos</h1>
    <a href="crear_producto.php" class="d-none d-sm-inline-block btn btn-sm btn-primary shadow-sm">
        <i class="fas fa-plus fa-sm text-white-50"></i> Nuevo Producto
    </a>
</div>

<!-- Content Row - Estadísticas -->
<div class="row">

    <!-- Total Productos -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-primary shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                            Total Productos</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats_productos['total']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-boxes fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Categorías -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-success shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                            Categorías</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $stats_productos['categorias']; ?></div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-tags fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Precio Promedio -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-info shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                            Precio Promedio</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($stats_productos['precio_promedio'], 2); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-dollar-sign fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rango de Precios -->
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card border-left-warning shadow h-100 py-2">
            <div class="card-body">
                <div class="row no-gutters align-items-center">
                    <div class="col mr-2">
                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                            Rango de Precios</div>
                        <div class="h6 mb-0 font-weight-bold text-gray-800">
                            $<?php echo number_format($stats_productos['precio_min'], 2); ?> - $<?php echo number_format($stats_productos['precio_max'], 2); ?>
                        </div>
                    </div>
                    <div class="col-auto">
                        <i class="fas fa-chart-bar fa-2x text-gray-300"></i>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Content Row - Gráficos -->
<div class="row">



<!-- DataTales Example -->
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <h6 class="m-0 font-weight-bold text-primary">Lista de Productos</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nombre</th>
                        <th>Precio</th>
                        <th>Categoría</th>
                        <th>Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($producto = $resultado->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $producto['id_producto']; ?></td>
                        <td><?php echo htmlspecialchars($producto['nombre']); ?></td>
                        <td>$<?php echo number_format($producto['precio'], 2); ?></td>
                        <td>
                            <span class="badge badge-primary"><?php echo htmlspecialchars($producto['categoria']); ?></span>
                        </td>
                        <td>
                            <a href="editar_producto.php?id=<?php echo $producto['id_producto']; ?>" class="btn btn-warning btn-sm">
                                <i class="fas fa-edit"></i> Editar
                            </a>
                            <a href="eliminar_producto.php?id=<?php echo $producto['id_producto']; ?>" class="btn btn-danger btn-sm" onclick="return confirm('¿Estás seguro de que quieres eliminar este producto?');">
                                <i class="fas fa-trash"></i> Eliminar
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
        }
    });
});

// Gráfico de Productos por Categoría
var ctx1 = document.getElementById('productosCategoriaChart').getContext('2d');
var productosCategoriaChart = new Chart(ctx1, {
    type: 'pie',
    data: {
        labels: [<?php 
            $labels = [];
            foreach($categorias_count as $cat) {
                $labels[] = "'" . $cat['categoria'] . "'";
            }
            echo implode(',', $labels);
        ?>],
        datasets: [{
            data: [<?php 
                $data = [];
                foreach($categorias_count as $cat) {
                    $data[] = $cat['cantidad'];
                }
                echo implode(',', $data);
            ?>],
            backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b'],
            hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617'],
        }]
    },
    options: {
        maintainAspectRatio: false,
    }
});

// Gráfico de Precios por Categoría (simulado - necesitarías consulta específica)
var ctx2 = document.getElementById('preciosCategoriaChart').getContext('2d');
var preciosCategoriaChart = new Chart(ctx2, {
    type: 'bar',
    data: {
        labels: ['Hamburguesas', 'Papas', 'Tortas', 'Alitas'],
        datasets: [{
            label: 'Precio Promedio ($)',
            backgroundColor: 'rgba(54, 185, 204, 0.8)',
            borderColor: 'rgba(54, 185, 204, 1)',
            data: [135, 65, 135, 80] // Valores de ejemplo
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