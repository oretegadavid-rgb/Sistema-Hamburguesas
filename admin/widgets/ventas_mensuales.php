<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-calendar-alt"></i> Ventas Mensuales
            </h6>
            <div class="widget-actions">
                <button class="btn btn-sm btn-outline-primary" onclick="toggleChartSize('ventasMensualesChart')">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-area">
                <canvas id="ventasMensualesChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Gráfico de Ventas Mensuales
document.addEventListener('DOMContentLoaded', function() {
    var ctx1 = document.getElementById('ventasMensualesChart').getContext('2d');
    var ventasMensualesChart = new Chart(ctx1, {
        type: 'line',
        data: {
            labels: [<?php 
                $labels = [];
                foreach($mensual_data as $mes) {
                    $labels[] = "'" . date('M Y', strtotime($mes['mes'] . '-01')) . "'";
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                label: 'Ventas ($)',
                lineTension: 0.3,
                backgroundColor: "rgba(78, 115, 223, 0.05)",
                borderColor: "rgba(78, 115, 223, 1)",
                pointRadius: 3,
                pointBackgroundColor: "rgba(78, 115, 223, 1)",
                pointBorderColor: "rgba(78, 115, 223, 1)",
                pointHoverRadius: 3,
                pointHoverBackgroundColor: "rgba(78, 115, 223, 1)",
                pointHoverBorderColor: "rgba(78, 115, 223, 1)",
                pointHitRadius: 10,
                pointBorderWidth: 2,
                data: [<?php 
                    $data = [];
                    foreach($mensual_data as $mes) {
                        $data[] = $mes['total_ventas'];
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
                    ticks: {
                        callback: function(value) {
                            return '$' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Guardar referencia para poder actualizar
    window.charts = window.charts || {};
    window.charts.ventasMensualesChart = ventasMensualesChart;
});
</script>