<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-chart-pie"></i> Ventas por Categoría
            </h6>
            <div class="widget-actions">
                <button class="btn btn-sm btn-outline-primary" onclick="toggleChartSize('ventasCategoriaChart')">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-pie">
                <canvas id="ventasCategoriaChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Gráfico de Ventas por Categoría
document.addEventListener('DOMContentLoaded', function() {
    var ctx2 = document.getElementById('ventasCategoriaChart').getContext('2d');
    var ventasCategoriaChart = new Chart(ctx2, {
        type: 'doughnut',
        data: {
            labels: [<?php 
                $labels = [];
                foreach($categorias_data as $cat) {
                    $labels[] = "'" . $cat['categoria'] . "'";
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                data: [<?php 
                    $data = [];
                    foreach($categorias_data as $cat) {
                        $data[] = $cat['total'];
                    }
                    echo implode(',', $data);
                ?>],
                backgroundColor: ['#4e73df', '#1cc88a', '#36b9cc', '#f6c23e', '#e74a3b', '#858796'],
                hoverBackgroundColor: ['#2e59d9', '#17a673', '#2c9faf', '#dda20a', '#be2617', '#6c757d'],
            }]
        },
        options: {
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    window.charts = window.charts || {};
    window.charts.ventasCategoriaChart = ventasCategoriaChart;
});
</script>