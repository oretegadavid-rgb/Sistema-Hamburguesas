<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-star"></i> Productos Populares
            </h6>
            <div class="widget-actions">
                <button class="btn btn-sm btn-outline-primary" onclick="toggleChartSize('productosPopularesChart')">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-bar">
                <canvas id="productosPopularesChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Gráfico de Productos Populares
document.addEventListener('DOMContentLoaded', function() {
    var ctx3 = document.getElementById('productosPopularesChart').getContext('2d');
    var productosPopularesChart = new Chart(ctx3, {
        type: 'bar',
        data: {
            labels: [<?php 
                $labels = [];
                foreach($populares_data as $prod) {
                    $labels[] = "'" . substr($prod['nombre'], 0, 12) . (strlen($prod['nombre']) > 12 ? '...' : '') . "'";
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                label: 'Unidades Vendidas',
                backgroundColor: "rgba(78, 115, 223, 0.8)",
                borderColor: "rgba(78, 115, 223, 1)",
                data: [<?php 
                    $data = [];
                    foreach($populares_data as $prod) {
                        $data[] = $prod['total_vendido'];
                    }
                    echo implode(',', $data);
                ?>]
            }]
        },
        options: {
            maintainAspectRatio: false,
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true
                }
            }
        }
    });

    window.charts = window.charts || {};
    window.charts.productosPopularesChart = productosPopularesChart;
});
</script>