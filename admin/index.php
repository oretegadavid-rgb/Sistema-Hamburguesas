<?php
require 'auth_guard.php';

// CONSULTAS BÁSICAS
$query_stats = "SELECT 
    (SELECT COUNT(*) FROM productos) as total_productos, 
    (SELECT COUNT(DISTINCT id_grupo_pedido) FROM pedidos_historial WHERE status = 'Pendiente') as pedidos_pendientes, 
    (SELECT COUNT(DISTINCT id_grupo_pedido) FROM pedidos_historial WHERE status = 'Completado' AND DATE(fecha_pedido) = CURDATE()) as pedidos_hoy, 
    (SELECT COUNT(*) FROM usuarios WHERE rol = 'cliente') as total_clientes";
$stats = $conexion->query($query_stats)->fetch_assoc();

// Consultas para gráficos
$query_categorias = "SELECT p.categoria, SUM(ph.cantidad * p.precio) as total FROM pedidos_historial ph JOIN productos p ON ph.id_producto = p.id_producto WHERE ph.status = 'Completado' GROUP BY p.categoria";
$result_categorias = $conexion->query($query_categorias);
$categorias_data = [];
while($row = $result_categorias->fetch_assoc()) { $categorias_data[] = $row; }

$query_mensual = "SELECT DATE_FORMAT(fecha_pedido, '%Y-%m') as mes, SUM(cantidad * (SELECT precio FROM productos WHERE id_producto = ph.id_producto)) as total_ventas FROM pedidos_historial ph WHERE fecha_pedido >= DATE_SUB(NOW(), INTERVAL 6 MONTH) AND status = 'Completado' GROUP BY DATE_FORMAT(fecha_pedido, '%Y-%m') ORDER BY mes";
$result_mensual = $conexion->query($query_mensual);
$mensual_data = [];
while($row = $result_mensual->fetch_assoc()) { $mensual_data[] = $row; }

$query_populares = "SELECT p.nombre, SUM(ph.cantidad) as total_vendido FROM pedidos_historial ph JOIN productos p ON ph.id_producto = p.id_producto WHERE ph.status = 'Completado' GROUP BY p.id_producto, p.nombre ORDER BY total_vendido DESC LIMIT 8";
$result_populares = $conexion->query($query_populares);
$populares_data = [];
while($row = $result_populares->fetch_assoc()) { $populares_data[] = $row; }

$query_horas = "SELECT HOUR(fecha_pedido) as hora, COUNT(*) as total_pedidos FROM pedidos_historial WHERE status = 'Completado' GROUP BY HOUR(fecha_pedido) ORDER BY hora";
$result_horas = $conexion->query($query_horas);
$horas_data = [];
while($row = $result_horas->fetch_assoc()) { $horas_data[] = $row; }

$query_clientes = "SELECT u.nombre, COUNT(DISTINCT ph.id_grupo_pedido) as total_pedidos, SUM(ph.cantidad * p.precio) as total_gastado FROM pedidos_historial ph JOIN usuarios u ON ph.id_usuario = u.id JOIN productos p ON ph.id_producto = p.id_producto WHERE ph.status = 'Completado' GROUP BY u.id, u.nombre ORDER BY total_gastado DESC LIMIT 6";
$result_clientes = $conexion->query($query_clientes);
$clientes_data = [];
while($row = $result_clientes->fetch_assoc()) { $clientes_data[] = $row; }

$admin_nombre = $_SESSION['usuario'] ?? 'Administrador';

// CARGAR CONFIGURACIÓN DE WIDGETS DESDE COOKIE
$user_widgets = null;
if (isset($_COOKIE['dashboard_widgets'])) {
    $user_widgets = json_decode($_COOKIE['dashboard_widgets'], true);
}

// Función para verificar si un widget debe mostrarse
function shouldShowWidget($widget_id, $user_widgets) {
    if (!$user_widgets) return true; // Mostrar todos por defecto
    
    foreach ($user_widgets as $column => $widgets) {
        if (in_array($widget_id, $widgets)) {
            return true;
        }
    }
    return false;
}

require 'header.php'; 
?>

<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
        <div>
            <button class="btn btn-primary shadow-sm" id="editDashboardBtn">
                <i class="fas fa-cog fa-sm text-white-50"></i> Personalizar Dashboard
            </button>
            <button class="btn btn-success shadow-sm" onclick="generateProfessionalPDF()">
                <i class="fas fa-download fa-sm text-white-50"></i> Generar Reporte PDF
            </button>
            <a href="gestionar_pedidos.php" class="btn btn-info shadow-sm">
                <i class="fas fa-list fa-sm text-white-50"></i> Ver Pedidos
            </a>
            <a href="gestionar_productos.php" class="btn btn-warning shadow-sm">
                <i class="fas fa-boxes fa-sm text-white-50"></i> Gestionar Productos
            </a>
        </div>
    </div>

    <!-- Modal para Personalizar Widgets -->
    <div class="modal fade" id="widgetsModal" tabindex="-1" role="dialog" aria-labelledby="widgetsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="widgetsModalLabel">Personalizar Dashboard</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6>Widgets Disponibles</h6>
                            <div id="availableWidgets" class="widgets-container">
                                <div class="widget-item" data-widget="stats_cards">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Tarjetas de Estadísticas
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="ventas_mensuales">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Ventas Mensuales
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="ventas_categoria">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Ventas por Categoría
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="productos_populares">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Productos Populares
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="horas_pico">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Horas Pico
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="clientes_frecuentes">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Clientes Frecuentes
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                                <div class="widget-item" data-widget="resumen_sistema">
                                    <i class="fas fa-grip-vertical handle"></i>
                                    Resumen del Sistema
                                    <span class="badge badge-info float-right">+ Añadir</span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <h6>Mi Dashboard</h6>
                            <div class="row">
                                <div class="col-md-4">
                                    <h6 class="small">Columna 1</h6>
                                    <div class="widget-column" data-col="col1" style="min-height: 200px; border: 2px dashed #ddd; padding: 10px;">
                                        <?php
                                        // Cargar widgets guardados para col1
                                        if ($user_widgets && isset($user_widgets['col1'])) {
                                            foreach ($user_widgets['col1'] as $widget) {
                                                echo '<div class="widget-item" data-widget="' . $widget . '">
                                                    <i class="fas fa-grip-vertical handle"></i>
                                                    ' . getWidgetName($widget) . '
                                                    <span class="badge badge-danger float-right remove-widget">×</span>
                                                </div>';
                                            }
                                        } else {
                                            // Configuración por defecto
                                            echo '<div class="widget-item" data-widget="stats_cards">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Tarjetas de Estadísticas
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>
                                            <div class="widget-item" data-widget="ventas_mensuales">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Ventas Mensuales
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h6 class="small">Columna 2</h6>
                                    <div class="widget-column" data-col="col2" style="min-height: 200px; border: 2px dashed #ddd; padding: 10px;">
                                        <?php
                                        if ($user_widgets && isset($user_widgets['col2'])) {
                                            foreach ($user_widgets['col2'] as $widget) {
                                                echo '<div class="widget-item" data-widget="' . $widget . '">
                                                    <i class="fas fa-grip-vertical handle"></i>
                                                    ' . getWidgetName($widget) . '
                                                    <span class="badge badge-danger float-right remove-widget">×</span>
                                                </div>';
                                            }
                                        } else {
                                            echo '<div class="widget-item" data-widget="ventas_categoria">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Ventas por Categoría
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>
                                            <div class="widget-item" data-widget="productos_populares">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Productos Populares
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>';
                                        }
                                        ?>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <h6 class="small">Columna 3</h6>
                                    <div class="widget-column" data-col="col3" style="min-height: 200px; border: 2px dashed #ddd; padding: 10px;">
                                        <?php
                                        if ($user_widgets && isset($user_widgets['col3'])) {
                                            foreach ($user_widgets['col3'] as $widget) {
                                                echo '<div class="widget-item" data-widget="' . $widget . '">
                                                    <i class="fas fa-grip-vertical handle"></i>
                                                    ' . getWidgetName($widget) . '
                                                    <span class="badge badge-danger float-right remove-widget">×</span>
                                                </div>';
                                            }
                                        } else {
                                            echo '<div class="widget-item" data-widget="horas_pico">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Horas Pico
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>
                                            <div class="widget-item" data-widget="clientes_frecuentes">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Clientes Frecuentes
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>
                                            <div class="widget-item" data-widget="resumen_sistema">
                                                <i class="fas fa-grip-vertical handle"></i>
                                                Resumen del Sistema
                                                <span class="badge badge-danger float-right remove-widget">×</span>
                                            </div>';
                                        }
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                    <button type="button" class="btn btn-primary" id="saveWidgets">Guardar Configuración</button>
                    <button type="button" class="btn btn-warning" id="resetWidgets">Restablecer por Defecto</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Row -->
    <div class="row">
        
        <!-- Columna 1 -->
        <div class="col-xl-4 col-lg-6">
            <?php if (shouldShowWidget('stats_cards', $user_widgets)): ?>
            <div id="widget-stats_cards">
                <?php include "widgets/stats_cards.php"; ?>
            </div>
            <?php endif; ?>
            
            <?php if (shouldShowWidget('ventas_mensuales', $user_widgets)): ?>
            <div id="widget-ventas_mensuales">
                <?php include "widgets/ventas_mensuales.php"; ?>
            </div>
            <?php endif; ?>
            
            <?php if (shouldShowWidget('resumen_sistema', $user_widgets)): ?>
            <div id="widget-resumen_sistema">
                <?php include "widgets/resumen_sistema.php"; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Columna 2 -->
        <div class="col-xl-4 col-lg-6">
            <?php if (shouldShowWidget('ventas_categoria', $user_widgets)): ?>
            <div id="widget-ventas_categoria">
                <?php include "widgets/ventas_categoria.php"; ?>
            </div>
            <?php endif; ?>
            
            <?php if (shouldShowWidget('productos_populares', $user_widgets)): ?>
            <div id="widget-productos_populares">
                <?php include "widgets/productos_populares.php"; ?>
            </div>
            <?php endif; ?>
            
            <?php if (shouldShowWidget('clientes_frecuentes', $user_widgets)): ?>
            <div id="widget-clientes_frecuentes">
                <?php include "widgets/clientes_frecuentes.php"; ?>
            </div>
            <?php endif; ?>
        </div>

        <!-- Columna 3 -->
        <div class="col-xl-4 col-lg-12">
            <?php if (shouldShowWidget('horas_pico', $user_widgets)): ?>
            <div id="widget-horas_pico">
                <?php include "widgets/horas_pico.php"; ?>
            </div>
            <?php endif; ?>
        </div>

    </div>

</div>

<!-- Page level plugins -->
<script src="vendor/chart.js/Chart.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>

<style>
.widget-item {
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 5px;
    padding: 10px;
    margin-bottom: 10px;
    cursor: move;
    transition: all 0.3s ease;
}
.widget-item:hover {
    background: #e9ecef;
    border-color: #007bff;
}
.widget-item .handle {
    margin-right: 8px;
    color: #6c757d;
}
.widget-column {
    transition: all 0.3s ease;
}
.widget-column.sortable-ghost {
    background: #f8f9fa;
    border-color: #007bff;
}
.dashboard-widget {
    margin-bottom: 20px;
    position: relative;
}
.widget-actions {
    position: absolute;
    top: 10px;
    right: 10px;
    opacity: 0.7;
    transition: opacity 0.3s ease;
}
.dashboard-widget:hover .widget-actions {
    opacity: 1;
}
.card.fullscreen {
    position: fixed !important;
    top: 50px !important;
    left: 50px !important;
    width: calc(100% - 100px) !important;
    height: calc(100% - 100px) !important;
    z-index: 9999 !important;
    box-shadow: 0 0 50px rgba(0,0,0,0.5) !important;
}

/* Estilos para la ventana de impresión PDF */
@media print {
    body * {
        visibility: hidden;
    }
    .print-section, .print-section * {
        visibility: visible;
    }
    .print-section {
        position: absolute;
        left: 0;
        top: 0;
        width: 100%;
    }
    .no-print {
        display: none !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
}
</style>

<script>
// Función auxiliar para obtener nombres de widgets
function getWidgetName(widgetId) {
    const names = {
        'stats_cards': 'Tarjetas de Estadísticas',
        'ventas_mensuales': 'Ventas Mensuales',
        'ventas_categoria': 'Ventas por Categoría',
        'productos_populares': 'Productos Populares',
        'horas_pico': 'Horas Pico',
        'clientes_frecuentes': 'Clientes Frecuentes',
        'resumen_sistema': 'Resumen del Sistema'
    };
    return names[widgetId] || widgetId;
}

// Sistema de Widgets Interactivo
document.addEventListener('DOMContentLoaded', function() {
    
    // Abrir modal de personalización
    document.getElementById('editDashboardBtn').addEventListener('click', function() {
        $('#widgetsModal').modal('show');
        initializeSortable();
    });

    // Inicializar Sortable para drag & drop
    function initializeSortable() {
        // Widgets disponibles
        const availableWidgets = document.getElementById('availableWidgets');
        if (availableWidgets) {
            new Sortable(availableWidgets, {
                group: {
                    name: 'widgets',
                    pull: 'clone',
                    put: false
                },
                sort: false,
                animation: 150
            });
        }

        // Columnas del dashboard
        document.querySelectorAll('.widget-column').forEach(function(column) {
            new Sortable(column, {
                group: 'widgets',
                animation: 150,
                onAdd: function(evt) {
                    updateWidgetBadges();
                }
            });
        });
    }

    // Actualizar badges de widgets
    function updateWidgetBadges() {
        document.querySelectorAll('.widget-item').forEach(function(widget) {
            const badge = widget.querySelector('.badge');
            if (!badge) return;
            
            if (widget.closest('.widget-column')) {
                badge.className = 'badge badge-danger float-right remove-widget';
                badge.textContent = '×';
                badge.onclick = function() { 
                    if(confirm('¿Eliminar este widget del dashboard?')) {
                        widget.remove(); 
                    }
                };
            } else {
                badge.className = 'badge badge-info float-right';
                badge.textContent = '+ Añadir';
                badge.onclick = null;
            }
        });
    }

    // Guardar configuración
    document.getElementById('saveWidgets').addEventListener('click', function() {
        const userWidgets = {
            col1: [],
            col2: [],
            col3: []
        };

        document.querySelectorAll('.widget-column').forEach(function(column) {
            const colName = column.getAttribute('data-col');
            column.querySelectorAll('.widget-item').forEach(function(widget) {
                userWidgets[colName].push(widget.getAttribute('data-widget'));
            });
        });

        // Guardar en cookie
        const expires = new Date();
        expires.setFullYear(expires.getFullYear() + 1);
        document.cookie = `dashboard_widgets=${JSON.stringify(userWidgets)}; path=/; expires=${expires.toUTCString()}`;
        
        $('#widgetsModal').modal('hide');
        location.reload();
    });

    // Restablecer configuración por defecto
    document.getElementById('resetWidgets').addEventListener('click', function() {
        if(confirm('¿Restablecer configuración por defecto?')) {
            document.cookie = "dashboard_widgets=; path=/; expires=Thu, 01 Jan 1970 00:00:00 GMT";
            location.reload();
        }
    });

    // Inicializar badges
    updateWidgetBadges();

});

// GENERAR PDF PROFESIONAL - MEJORADO
function generateProfessionalPDF() {
    const btn = event?.target || document.querySelector('button[onclick*="generateProfessionalPDF"]');
    const originalText = btn.innerHTML;
    
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generando PDF...';
    btn.disabled = true;

    // Crear ventana de impresión
    const printWindow = window.open('', '_blank');
    const fecha = new Date().toLocaleDateString('es-MX');
    
    printWindow.document.write(`
        <!DOCTYPE html>
        <html lang="es">
        <head>
            <meta charset="UTF-8">
            <title>Reporte Dashboard - ${fecha}</title>
            <style>
                body { 
                    font-family: Arial, sans-serif; 
                    margin: 20px; 
                    color: #333;
                }
                .header { 
                    text-align: center; 
                    border-bottom: 3px solid #4e73df; 
                    padding-bottom: 20px; 
                    margin-bottom: 30px;
                }
                .header h1 { 
                    color: #4e73df; 
                    margin: 0; 
                }
                .header .subtitle { 
                    color: #666; 
                    font-size: 16px; 
                }
                .section { 
                    margin-bottom: 30px; 
                    page-break-inside: avoid;
                }
                .section-title { 
                    background: #f8f9fa; 
                    padding: 10px; 
                    border-left: 4px solid #4e73df; 
                    margin-bottom: 15px;
                    font-weight: bold;
                }
                .stats-grid { 
                    display: grid; 
                    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); 
                    gap: 15px; 
                    margin-bottom: 20px;
                }
                .stat-card { 
                    border: 1px solid #ddd; 
                    padding: 15px; 
                    text-align: center; 
                    border-radius: 5px;
                    background: #f9f9f9;
                }
                .stat-value { 
                    font-size: 24px; 
                    font-weight: bold; 
                    color: #4e73df; 
                }
                .stat-label { 
                    font-size: 14px; 
                    color: #666; 
                }
                table { 
                    width: 100%; 
                    border-collapse: collapse; 
                    margin-bottom: 20px;
                }
                th, td { 
                    border: 1px solid #ddd; 
                    padding: 10px; 
                    text-align: left; 
                }
                th { 
                    background: #4e73df; 
                    color: white; 
                }
                tr:nth-child(even) { 
                    background: #f9f9f9; 
                }
                .footer { 
                    text-align: center; 
                    margin-top: 50px; 
                    color: #666; 
                    font-size: 12px;
                    border-top: 1px solid #ddd;
                    padding-top: 20px;
                }
                @media print {
                    body { margin: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>🍔 K-Hamburguesas - Reporte Dashboard</h1>
                <div class="subtitle">Generado el ${fecha}</div>
            </div>

            <div class="section">
                <div class="section-title">📊 Estadísticas Generales</div>
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-value">${<?php echo $stats['total_productos']; ?>}</div>
                        <div class="stat-label">Productos Totales</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">${<?php echo $stats['pedidos_pendientes']; ?>}</div>
                        <div class="stat-label">Pedidos Pendientes</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">${<?php echo $stats['pedidos_hoy']; ?>}</div>
                        <div class="stat-label">Pedidos Hoy</div>
                    </div>
                    <div class="stat-card">
                        <div class="stat-value">${<?php echo $stats['total_clientes']; ?>}</div>
                        <div class="stat-label">Clientes Totales</div>
                    </div>
                </div>
            </div>

            <div class="section">
                <div class="section-title">📈 Ventas Mensuales (Últimos 6 meses)</div>
                <table>
                    <thead>
                        <tr>
                            <th>Mes</th>
                            <th>Total Ventas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($mensual_data as $mes): ?>
                        <tr>
                            <td><?= date('M Y', strtotime($mes['mes'] . '-01')) ?></td>
                            <td>$<?= number_format($mes['total_ventas'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-title">📦 Ventas por Categoría</div>
                <table>
                    <thead>
                        <tr>
                            <th>Categoría</th>
                            <th>Total Ventas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($categorias_data as $cat): ?>
                        <tr>
                            <td><?= htmlspecialchars($cat['categoria']) ?></td>
                            <td>$<?= number_format($cat['total'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-title">🔥 Productos Más Populares</div>
                <table>
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Unidades Vendidas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($populares_data as $prod): ?>
                        <tr>
                            <td><?= htmlspecialchars($prod['nombre']) ?></td>
                            <td><?= $prod['total_vendido'] ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="section">
                <div class="section-title">👥 Clientes Frecuentes</div>
                <table>
                    <thead>
                        <tr>
                            <th>Cliente</th>
                            <th>Total Pedidos</th>
                            <th>Total Gastado</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($clientes_data as $cliente): ?>
                        <tr>
                            <td><?= htmlspecialchars($cliente['nombre']) ?></td>
                            <td><?= $cliente['total_pedidos'] ?></td>
                            <td>$<?= number_format($cliente['total_gastado'], 2) ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="footer">
                <p>Reporte generado automáticamente por el Sistema K-Hamburguesas</p>
                <p>© <?= date('Y') ?> K-Hamburguesas - Todos los derechos reservados</p>
            </div>

            <div class="no-print" style="text-align: center; margin-top: 30px;">
                <button onclick="window.print()" style="padding: 10px 20px; background: #4e73df; color: white; border: none; border-radius: 5px; cursor: pointer;">
                    🖨 Imprimir Reporte
                </button>
                <button onclick="window.close()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 5px; cursor: pointer; margin-left: 10px;">
                    Cerrar Ventana
                </button>
            </div>
        </body>
        </html>
    `);

    printWindow.document.close();
    
    btn.innerHTML = originalText;
    btn.disabled = false;
    
    // Enfocar la ventana de impresión
    setTimeout(() => {
        printWindow.focus();
    }, 500);
}

// Función para ampliar gráficos
function toggleChartSize(chartId) {
    const chart = window.charts ? window.charts[chartId] : null;
    const canvas = document.getElementById(chartId);
    if (!canvas) return;
    
    const card = canvas.closest('.card');
    
    if (card.classList.contains('fullscreen')) {
        card.classList.remove('fullscreen');
        card.style.position = '';
        card.style.zIndex = '';
        card.style.width = '';
        card.style.height = '';
    } else {
        card.classList.add('fullscreen');
        card.style.position = 'fixed';
        card.style.zIndex = '9999';
        card.style.width = '90%';
        card.style.height = '90%';
        card.style.top = '5%';
        card.style.left = '5%';
    }
    
    if (chart) {
        setTimeout(() => chart.resize(), 100);
    }
}

// Inicializar gráficos cuando se cargue la página
document.addEventListener('DOMContentLoaded', function() {
    // ... (el resto del código de gráficos permanece igual)
    // Gráfico de Ventas Mensuales
    var ctx = document.getElementById('ventasMensualesChart');
    if (ctx) {
        window.charts = window.charts || {};
        window.charts.ventasMensualesChart = new Chart(ctx, {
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
    }

    // ... (otros gráficos permanecen igual)
});
</script>

<?php 
// Función auxiliar PHP para nombres de widgets
function getWidgetName($widgetId) {
    $names = [
        'stats_cards' => 'Tarjetas de Estadísticas',
        'ventas_mensuales' => 'Ventas Mensuales',
        'ventas_categoria' => 'Ventas por Categoría',
        'productos_populares' => 'Productos Populares',
        'horas_pico' => 'Horas Pico',
        'clientes_frecuentes' => 'Clientes Frecuentes',
        'resumen_sistema' => 'Resumen del Sistema'
    ];
    return $names[$widgetId] ?? $widgetId;
}

require 'footer.php'; 
?>