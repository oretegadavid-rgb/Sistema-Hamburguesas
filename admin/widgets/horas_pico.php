<div class="dashboard-widget">
    <div class="card border-0 shadow">
        <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">
                <i class="fas fa-clock"></i> Horas Pico
            </h6>
            <div class="widget-actions">
                <button class="btn btn-sm btn-outline-primary" onclick="toggleChartSize('horasPicoChart')">
                    <i class="fas fa-expand"></i>
                </button>
            </div>
        </div>
        <div class="card-body">
            <div class="chart-bar">
                <canvas id="horasPicoChart" height="200"></canvas>
            </div>
        </div>
    </div>
</div>

<script>
// Gráfico de Horas Pico
document.addEventListener('DOMContentLoaded', function() {
    var ctx4 = document.getElementById('horasPicoChart').getContext('2d');
    var horasPicoChart = new Chart(ctx4, {
        type: 'bar',
        data: {
            labels: [<?php 
                $labels = [];
                $data = [];
                for($i = 0; $i < 24; $i++) {
                    $labels[] = "'" . sprintf('%02d:00', $i) . "'";
                    $found = false;
                    foreach($horas_data as $hora) {
                        if($hora['hora'] == $i) {
                            $data[] = $hora['total_pedidos'];
                            $found = true;
                            break;
                        }
                    }
                    if(!$found) $data[] = 0;
                }
                echo implode(',', $labels);
            ?>],
            datasets: [{
                label: 'Pedidos por Hora',
                backgroundColor: "rgba(28, 200, 138, 0.8)",
                borderColor: "rgba(28, 200, 138, 1)",
                data: [<?php echo implode(',', $data); ?>]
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
    window.charts.horasPicoChart = horasPicoChart;
});
</script>