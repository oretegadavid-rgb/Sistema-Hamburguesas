<?php 
session_start();
if (!isset($_SESSION['usuario'])) $_SESSION['usuario'] = null;
if (!isset($_SESSION['carrito'])) $_SESSION['carrito'] = [];

require 'conexion.php';

// --- INICIO LÓGICA DE RECOMENDACIONES PERSONALIZADAS ---

$recomendaciones = [];
$titulo_recomendacion = "";
$es_oferta = false;

// Función para generar un índice único que cambie cada día
function getDiaRotacion() {
    return floor(time() / (60 * 60 * 24)); // Cambia cada 24 horas
}

if (isset($_SESSION['usuario']) && $_SESSION['usuario'] !== null) {
    // USUARIO LOGUEADO - Recomendaciones personalizadas
    $nombre_usuario = $_SESSION['usuario'];
    $stmt_user = $conexion->prepare("SELECT id FROM usuarios WHERE nombre = ?");
    $stmt_user->bind_param("s", $nombre_usuario);
    $stmt_user->execute();
    $resultado_user = $stmt_user->get_result();

    if ($fila_user = $resultado_user->fetch_assoc()) {
        $id_usuario = $fila_user['id'];
        $encontro_sugerencia = false;

        // 1. Encontrar el producto más comprado por el usuario (su categoría favorita)
        $query_favorito = "
            SELECT p.categoria, COUNT(*) as total_compras
            FROM pedidos_historial ph
            JOIN productos p ON ph.id_producto = p.id_producto
            WHERE ph.id_usuario = ?
            GROUP BY p.categoria
            ORDER BY total_compras DESC
            LIMIT 1
        ";
        $stmt_fav = $conexion->prepare($query_favorito);
        $stmt_fav->bind_param("i", $id_usuario);
        $stmt_fav->execute();
        $res_fav = $stmt_fav->get_result();

        if ($fila_fav = $res_fav->fetch_assoc()) {
            $categoria_favorita = $fila_fav['categoria'];

            // 2. Buscar 3 productos SIMILARES PERO NO COMPRADOS dentro de esa categoría favorita
            $query_similares = "
                SELECT * FROM productos
                WHERE categoria = ?
                AND id_producto NOT IN (SELECT DISTINCT id_producto FROM pedidos_historial WHERE id_usuario = ?)
                ORDER BY precio DESC
                LIMIT 3
            ";
            $stmt_sim = $conexion->prepare($query_similares);
            $stmt_sim->bind_param("si", $categoria_favorita, $id_usuario);
            $stmt_sim->execute();
            $res_sim = $stmt_sim->get_result();

            if ($res_sim->num_rows > 0) {
                $titulo_recomendacion = "¡Te encantará! Vimos que te gusta la categoría de $categoria_favorita:";
                while($fila = $res_sim->fetch_assoc()){
                    $recomendaciones[] = $fila;
                }
                $encontro_sugerencia = true;
            }
        }

        // 3. RESPALDO: Si no hay nada nuevo para sugerir, muestra sus 3 favoritos de siempre
        if (!$encontro_sugerencia) {
            $query_favoritos_fallback = "
                SELECT p.* FROM pedidos_historial ph
                JOIN productos p ON ph.id_producto = p.id_producto
                WHERE ph.id_usuario = ?
                GROUP BY ph.id_producto ORDER BY SUM(ph.cantidad) DESC LIMIT 3;
            ";
            $stmt_fav_fallback = $conexion->prepare($query_favoritos_fallback);
            $stmt_fav_fallback->bind_param("i", $id_usuario);
            $stmt_fav_fallback->execute();
            $res_fav_fallback = $stmt_fav_fallback->get_result();
            
            if ($res_fav_fallback->num_rows > 0) {
                $titulo_recomendacion = "Tus platos favoritos, ¡pide de nuevo!";
                while($fila = $res_fav_fallback->fetch_assoc()){
                    $recomendaciones[] = $fila;
                }
            }
        }
    }
}

// 4. SI ES INVITADO O NO TIENE RECOMENDACIONES: MOSTRAR OFERTAS ROTATIVAS
if (empty($recomendaciones) || !isset($_SESSION['usuario']) || $_SESSION['usuario'] === null) {
    $es_oferta = true;
    $dia_rotacion = getDiaRotacion();
    
    // Array de categorías para rotar ofertas
    $categorias_ofertas = ["Hamburguesas", "Papas", "Tortas", "Alitas", "Malteadas", "Aguas Frescas", "Refrescos", "Bebidas Alcohólicas"];
    
    // Seleccionar categorías del día basado en el índice de rotación
    $indice_categoria = $dia_rotacion % count($categorias_ofertas);
    $categoria_destacada = $categorias_ofertas[$indice_categoria];
    
    // Obtener productos destacados de diferentes categorías
    $query_ofertas_rotativas = "
        (
            -- 2 productos de la categoría destacada del día
            SELECT * FROM productos 
            WHERE categoria = ?
            ORDER BY RAND() 
            LIMIT 2
        )
        UNION ALL
        (
            -- 2 productos de categorías aleatorias (excluyendo la destacada)
            SELECT * FROM productos 
            WHERE categoria != ?
            ORDER BY RAND() 
            LIMIT 2
        )
        UNION ALL
        (
            -- 2 productos con mejores precios (ofertas reales)
            SELECT * FROM productos 
            WHERE precio <= 60 
            ORDER BY RAND() 
            LIMIT 2
        )
        ORDER BY RAND()
        LIMIT 6
    ";
    
    $stmt_ofertas = $conexion->prepare($query_ofertas_rotativas);
    $stmt_ofertas->bind_param("ss", $categoria_destacada, $categoria_destacada);
    $stmt_ofertas->execute();
    $res_ofertas = $stmt_ofertas->get_result();
    
    if($res_ofertas && $res_ofertas->num_rows > 0){
        // Títulos creativos que rotan también
        $titulos_ofertas = [
            "🔥 ¡Ofertas del Día! 🔥",
            "🌟 Especiales de Hoy 🌟", 
            "💥 Promociones Exclusivas 💥",
            "🎯 Los Más Pedidos Hoy 🎯",
            "🚀 Combos Especiales 🚀",
            "💫 Descubre Nuevos Sabores 💫"
        ];
        
        $titulo_index = $dia_rotacion % count($titulos_ofertas);
        $titulo_recomendacion = $titulos_ofertas[$titulo_index] . " - Destacado: " . $categoria_destacada;
        
        while($fila = $res_ofertas->fetch_assoc()){
            $recomendaciones[] = $fila;
        }
    } else {
        // Fallback si no hay productos: mostrar productos populares
        $query_populares = "
            SELECT p.* FROM pedidos_historial ph
            JOIN productos p ON ph.id_producto = p.id_producto
            GROUP BY ph.id_producto ORDER BY COUNT(ph.id_producto) DESC LIMIT 6;
        ";
        $res_populares = $conexion->query($query_populares);
        if($res_populares && $res_populares->num_rows > 0){
            $titulo_recomendacion = "🍔 Nuestros Platos Más Populares 🍟";
            while($fila = $res_populares->fetch_assoc()){
                $recomendaciones[] = $fila;
            }
        } else {
            // Último fallback: productos aleatorios
            $query_default = "SELECT * FROM productos ORDER BY RAND() LIMIT 6";
            $res_default = $conexion->query($query_default);
            if($res_default && $res_default->num_rows > 0){
                $titulo_recomendacion = "🌟 Especialidades de la Casa 🌟";
                while($fila = $res_default->fetch_assoc()){
                    $recomendaciones[] = $fila;
                }
            }
        }
    }
}

// Para el efecto de carrusel infinito, necesitamos duplicar el set de recomendaciones
if (!empty($recomendaciones)) {
    $recomendaciones_carrusel = array_merge($recomendaciones, $recomendaciones);
} else {
    $recomendaciones_carrusel = [];
}
// --- FIN LÓGICA DE RECOMENDACIONES PERSONALIZADAS ---

// --- MANEJO DE PETICIÓN GET PARA DETALLE DE PRODUCTO (ACTUALIZADO CON TODAS LAS OPCIONES) ---
if (isset($_GET['producto_id'])) {
    header('Content-Type: application/json');
    $id = intval($_GET['producto_id']);
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id_producto=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($fila = $resultado->fetch_assoc()) {
        $categoria = $fila['categoria'];
        // Reglas de personalización SIMULADAS
        $opciones = ['extras' => [], 'sin' => [], 'salsas' => [], 'general' => []];
        
        switch ($categoria) {
            case 'Hamburguesas':
                $opciones['extras'] = ['Extra Queso', 'Doble Carne', 'Aguacate'];
                $opciones['sin'] = ['Sin Cebolla', 'Sin Pepinillos', 'Sin Lechuga'];
                $opciones['salsas'] = ['Mostaza', 'Mayonesa', 'Kétchup', 'Salsa BBQ'];
                break;
            case 'Papas':
                $opciones['extras'] = ['Queso Cheddar', 'Chili', 'Tocino'];
                $opciones['salsas'] = ['Kétchup', 'Salsa de Queso', 'Salsa Picante'];
                $opciones['sin'] = ['Sin Sal'];
                break;
            case 'Tortas':
                $opciones['extras'] = ['Extra Aguacate', 'Queso Oaxaca'];
                $opciones['sin'] = ['Sin Cebolla', 'Sin Jitomate'];
                $opciones['salsas'] = ['Salsa Verde', 'Salsa Roja'];
                break;
            case 'Alitas':
                $opciones['extras'] = ['Aderezo Ranch Extra'];
                $opciones['salsas'] = ['Buffalo Clásica', 'Mango Habanero', 'BBQ Ahumada', 'Nivel de picante'];
                $opciones['sin'] = ['Sin Aderezo'];
                break;
            case 'Malteadas':
                $opciones['extras'] = ['Crema Batida', 'Chispas de Chocolate', 'Salsa de Caramelo'];
                $opciones['general'] = ['Doble porción de sabor'];
                break;
            case 'Aguas Frescas':
                $opciones['general'] = ['Con Hielo', 'Sin Hielo', 'Menos Azúcar'];
                break;
            case 'Refrescos':
                $opciones['general'] = ['Con Hielo', 'Sin Hielo', 'Vaso con Limón'];
                break;
            case 'Bebidas Alcohólicas':
                $opciones['general'] = ['Doble Hielo', 'Rodaja de Limón/Naranja', 'Sin Hielo'];
                break;
            default:
                $opciones = ['extras' => [], 'sin' => [], 'salsas' => [], 'general' => []];
                break;
        }
        
        $fila['opciones_personalizacion'] = json_encode($opciones);
        echo json_encode($fila);
        $conexion->close();
        exit;
    } else {
        echo json_encode(['error' => 'Producto no encontrado']);
        $conexion->close();
        exit;
    }
}
// --- MANEJO DE PETICIÓN GET PARA CATEGORÍAS (API interna) ---
if (isset($_GET['categoria'])) {
    header('Content-Type: application/json');
    $categoria = $_GET['categoria'];
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE categoria=?");
    $stmt->bind_param("s", $categoria);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $productos = [];
    while ($fila = $resultado->fetch_assoc()) { $productos[] = $fila; }
    echo json_encode($productos);
    $conexion->close();
    exit;
}

// --- MANEJO DE PETICIÓN POST PARA AÑADIR AL CARRITO (API interna) ---
// Este POST es solo para añadir productos SIN MODIFICACIONES
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_producto'])) {
    
    $id = intval($_POST['id_producto']);
    $encontrado = false;
    $nombreProducto = "";
    
    if (!is_array($_SESSION['carrito'])) { $_SESSION['carrito'] = []; }

    // Bucle para buscar y actualizar cantidad (solo si NO tiene modificaciones)
    // El índice 'modificaciones' garantiza que se agrupen solo los productos base sin personalizar
    foreach ($_SESSION['carrito'] as $key => &$item) { 
        if (isset($item['id_producto']) && $item['id_producto'] == $id && (!isset($item['modificaciones']) || empty($item['modificaciones'])) ) { 
            $item['cantidad'] = isset($item['cantidad']) ? intval($item['cantidad']) + 1 : 1; 
            $encontrado = true;
            break;
        }
    }
    unset($item); 
    
    // Si no se encontró, añadir nuevo item SIN modificaciones
    if (!$encontrado) {
        $stmt_nombre = $conexion->prepare("SELECT nombre FROM productos WHERE id_producto=?");
        if ($stmt_nombre) { 
            $stmt_nombre->bind_param("i",$id); 
            $stmt_nombre->execute(); 
            $res_nombre = $stmt_nombre->get_result();
            if($fila_nombre = $res_nombre->fetch_assoc()) {
                $nombreProducto = $fila_nombre['nombre'];
            } 
            $stmt_nombre->close();
        } 
        // Agregamos el producto base, asegurando que 'modificaciones' esté vacío o ausente
        $_SESSION['carrito'][] = ['id_producto' => $id, 'cantidad' => 1, 'modificaciones' => []];
    } else {
        // Obtener nombre del producto existente para la respuesta JSON
        $stmt_nombre_existente = $conexion->prepare("SELECT nombre FROM productos WHERE id_producto=?");
        if ($stmt_nombre_existente) {
            $stmt_nombre_existente->bind_param("i",$id); 
            $stmt_nombre_existente->execute(); 
            $res_nombre_existente = $stmt_nombre_existente->get_result();
            if($fila_nombre_existente = $res_nombre_existente->fetch_assoc()) $nombreProducto = $fila_nombre_existente['nombre'];
            $stmt_nombre_existente->close();
        }
    }

    session_write_close(); 

    header('Content-Type: application/json'); 
    echo json_encode(['status' => 'ok', 'nombre' => $nombreProducto]);
    $conexion->close(); 
    exit; 
}
// --- (FIN LÓGICA PHP API POST) ---

$categorias = ["Hamburguesas", "Papas", "Tortas", "Alitas", "Malteadas", "Aguas Frescas", "Refrescos", "Bebidas Alcohólicas"];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Menú - K-Hamburguesas</title>
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="normalize.css">
<link rel="stylesheet" href="index.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
/* --- ESTILOS AGREGADOS PARA EL MODAL DE MODIFICACIÓN (AJUSTADOS Y FIJOS) --- */
.modal-modificar {
    position:fixed;
    top:0;
    left:0;
    width:100%;
    height:100%;
    background:rgba(0,0,0,0.85);
    display:none; /* Oculto por defecto */
    align-items:center;
    justify-content:center;
    z-index:50;
}
.modal-content {
    background:#222;
    border-radius:15px;
    padding:25px; 
    max-width:550px; /* Ancho fijo */
    max-height: 80vh; /* Alto máximo fijo */
    overflow-y: auto; /* Scroll interno si el contenido es demasiado largo */
    width:90%;
    color:#fff;
    position:relative;
    text-align:center;
    box-shadow: 0 0 20px rgba(255, 179, 71, 0.5); /* Sombra de seguridad para el modal */
}
.modal-content img{
    width:100%;
    height:280px; 
    object-fit:cover;
    border-radius:10px;
    margin-bottom:10px;
}
.modal-content h3{
    margin:10px 0;
    color:#ffb347;
    font-size: 1.8rem; 
}
.modal-content p{
    font-size:1.1rem; 
    color:#eee;
    margin-bottom: 15px;
}
.modal-content .opciones{margin:10px 0;text-align:left;}
.modal-content .opciones label{
    display:block;
    margin:6px 0; 
    font-size:1.05rem; 
}
.modal-content button{
    margin-top:12px;
    padding:10px 16px;
    font-weight:700;
    border:none;
    border-radius:8px;
    cursor:pointer;
    transition:transform 0.15s ease;
}
.modal-content button:active{transform:scale(0.97);}
.btn-cerrar{background:#555;color:#fff;margin-bottom:10px;}

/* ESTILO FOSFORESCENTE PARA BOTÓN CONFIRMAR */
.modal-content .btn-confirmar {
    background: #007bff; /* Color azul para diferenciar */
    color: #ffffff;   
    font-size: 1.2rem; 
    padding: 12px 25px; 
    box-shadow: 0 0 10px #007bff, 
                0 0 20px rgba(0, 123, 255, 0.5); 
    transition: all 0.3s ease-in-out;
}
.modal-content .btn-confirmar:hover {
    background: #0056b3; 
    transform: translateY(-2px); 
    box-shadow: 0 0 15px #007bff, 
                0 0 30px #007bff, 
                0 0 45px rgba(0, 123, 255, 0.7);
}
/* --- FIN ESTILOS MODAL --- */

/* --- ESTILOS PARA OFERTAS MEJORADOS --- */
.product-card.oferta-especial {
    border: 2px solid #ff4444;
    box-shadow: 0 0 20px rgba(255, 68, 68, 0.4);
    position: relative;
    animation: glow 3s ease-in-out infinite alternate;
}

@keyframes glow {
    from {
        box-shadow: 0 0 20px rgba(255, 68, 68, 0.4);
    }
    to {
        box-shadow: 0 0 30px rgba(255, 68, 68, 0.8), 0 0 40px rgba(255, 68, 68, 0.6);
    }
}

/* Estilos para etiquetas de categoría en las tarjetas */
.etiqueta-categoria {
    position: absolute;
    top: 10px;
    left: 10px;
    background: rgba(0, 0, 0, 0.7);
    color: #ffb347;
    padding: 4px 8px;
    border-radius: 8px;
    font-size: 0.7rem;
    font-weight: bold;
    z-index: 2;
}

/* Diferentes colores para diferentes categorías */
.etiqueta-hamburguesas { background: linear-gradient(45deg, #ff6b35, #f7931e); color: white; }
.etiqueta-papas { background: linear-gradient(45deg, #8B4513, #D2691E); color: white; }
.etiqueta-tortas { background: linear-gradient(45deg, #964B00, #D2B48C); color: white; }
.etiqueta-alitas { background: linear-gradient(45deg, #8B0000, #FF4500); color: white; }
.etiqueta-malteadas { background: linear-gradient(45deg, #FF69B4, #FFB6C1); color: white; }
.etiqueta-aguas-frescas { background: linear-gradient(45deg, #00BFFF, #87CEEB); color: white; }
.etiqueta-refrescos { background: linear-gradient(45deg, #32CD32, #90EE90); color: white; }
.etiqueta-bebidas-alcohólicas { background: linear-gradient(45deg, #8A2BE2, #9370DB); color: white; }

/* Badge de oferta especial */
.badge-oferta {
    position: absolute;
    top: 10px;
    right: 10px;
    background: linear-gradient(45deg, #ff4444, #ff8800);
    color: white;
    padding: 4px 8px;
    border-radius: 12px;
    font-size: 0.7rem;
    font-weight: bold;
    z-index: 2;
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0% { transform: scale(1); }
    50% { transform: scale(1.05); }
    100% { transform: scale(1); }
}

/* Precio con descuento */
.precio-oferta {
    color: #ff4444 !important;
    font-weight: bold;
    font-size: 1.1rem !important;
}

.precio-original {
    text-decoration: line-through;
    color: #ccc !important;
    font-size: 0.9rem !important;
    margin-left: 5px;
}

/* Contador de cambio de ofertas */
.contador-ofertas {
    text-align: center;
    margin-top: 10px;
    font-size: 0.9rem;
    color: #ffb347;
    font-style: italic;
}

/* Estilo especial para el título de ofertas */
.titulo-oferta {
    background: linear-gradient(45deg, #ff4444, #ff8800);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    text-shadow: 0 0 10px rgba(255, 68, 68, 0.3);
}

/* --- (ESTILOS GENERALES SIN CAMBIOS) --- */
html, body{
    margin:0;
    padding:0;
    height: 100%;
    font-family:'Poppins',sans-serif;
    background: url('Imagenes/bueno.png') no-repeat center center fixed;
    background-size: cover;
    background-attachment: fixed; 
    color:#fff;
}
.header{
    display:flex;
    justify-content:space-between;
    align-items:center;
    padding:2rem 5%;
    position: relative;
    z-index: 10;
}
.logo p{font-size:2.2rem;color:#fff;margin:0;}
.logo p span{font-size:1.8rem;color:orange;}
.menu{display:flex;align-items:center;}
.navegacion{display:flex;align-items:center;list-style:none;padding:0;margin:0;gap:1.2rem;}
.navegacion li a{font-size:1.1rem;text-decoration:none;color:#fff;position:relative;transition:transform 0.2s ease-in-out;padding:0 10px;}
.navegacion a::after{content:'';position:absolute;width:0;height:2px;bottom:-5px;left:0;background-color:#ffb847;transition:width 0.3s ease;}
.navegacion a:hover::after{width:100%;}
.user-container{display:flex;align-items:center;margin-left:1rem;cursor:pointer;position:relative;}
.user-icon{width:40px;height:40px;border-radius:50%;background:#555;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;margin-left:1rem;}
.user-name{margin-left:8px;font-weight:bold;color:#fff;}
.user-dropdown{display:none;position:absolute;top:50px;right:0;background:#fff;color:#000;min-width:160px;box-shadow:0 8px 16px rgba(0,0,0,0.2);border-radius:8px;z-index:20;}
.user-dropdown a{display:block;text-decoration:none;margin:6px 10px;padding:10px;border-radius:8px;text-align:center;font-weight:600;color:#fff;background:linear-gradient(135deg,#ff7a18,#af002d);}
.user-dropdown a:hover{background:linear-gradient(135deg,#ffb347,#ffcc33);}
.contenedor{background: transparent;}

/* --- ESTILOS PARA EL CHAT/MENÚ --- */
.chat-box{
    width:70%;
    max-width:900px;
    margin:3rem auto;
    background: rgba(0,0,0,0.6);
    border-radius:10px;
    display:flex;
    flex-direction:column;
    padding:1rem;
    position: relative;
    z-index: 5;
    min-height: 300px;
    max-height: 70vh;
    overflow-y: auto;
}
.chat-messages{flex:1;color:#fff;}

/* ---------------------------------------------------------------------- */
/* --- ESTILOS PARA EL CARRUSEL (EFECTO TREN) EN RECOMENDACIONES --- */
/* ---------------------------------------------------------------------- */

/* 1. Definición de la animación de desplazamiento */
@keyframes slide-infinite {
    from {
        transform: translateX(0); /* Empieza en la posición original */
    }
    to {
        /* Se mueve menos del 50% para que reaparezca antes del borde */
        transform: translateX(calc(-45% - 8px)); 
    }
}

.recomendaciones-box {
    width: 100%; 
    max-width: none; 
    margin: 1rem auto; 
    background: rgba(0,0,0,0.7); 
    border-radius: 10px; 
    padding: 1.5rem 0; 
    overflow: hidden; 
}

.recomendaciones-box h2 {
    text-align: center; 
    margin: 0 0 1.5rem 0; 
    color: orange;
    font-size: 1.8rem;
}

/* Contenedor del tren (scroller) */
.scroller-inner {
    display: flex; 
    width: fit-content; 
    animation: slide-infinite 20s linear infinite; 
}

/* Pausar la animación al pasar el ratón */
.recomendaciones-box:hover .scroller-inner {
    animation-play-state: paused;
}

/* --- ESTILOS DE TARJETA --- */
.product-grid{
    display:grid;
    grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); 
    gap: 25px; 
    justify-items: center;
    margin: 10px 0;
}
.product-card{
    text-align:center;
    background: rgba(0, 0, 0, 0.4); 
    border-radius:15px; 
    width:220px; 
    transition: all 0.4s ease; 
    overflow: hidden; 
    cursor: pointer;
    box-shadow: 0 8px 16px rgba(0,0,0,0.4); 
    border: 2px solid rgba(255, 255, 255, 0.2); 
    margin: 0 8px; 
    flex-shrink: 0; 
}
.product-card img{
    width:100%; 
    height:220px; 
    object-fit:cover;
    border-radius:13px 13px 0 0; 
    transition: transform 0.4s ease; 
}
.product-info {
    max-height: 0; 
    opacity: 0;    
    padding: 0 15px; 
    box-sizing: border-box;
    transition: max-height 0.5s ease-out, opacity 0.5s ease-out, padding 0.5s ease-out; 
    background: rgba(0, 0, 0, 0.8); 
    border-radius: 0 0 13px 13px; 
}
.product-info p { margin: 6px 0; font-size: 1rem; color: #f8f8f8; }
.product-info p:first-child { font-weight: bold; color: #ffcc00; font-size: 1.2rem; margin-top: 12px; }
.product-info p:last-of-type { margin-bottom: 12px; font-weight: 700; color: #ffb347; }
.botones-accion { display: flex; justify-content: center; gap: 10px; margin-top: 10px; margin-bottom: 15px; }

/* Estilos base de los botones de acción */
.botones-accion button {
    border: none;
    border-radius: 10px; 
    padding: 12px 20px; 
    font-size: 1.05rem; 
    font-weight: bold;
    cursor: pointer;
    transition: all 0.3s ease-in-out;
}

/* --- ESTILOS BOTÓN MODIFICAR (AZUL FOSFORESCENTE) --- */
.botones-accion button.btn-modificar {
    background: #007bff; 
    color: #ffffff;   
    box-shadow: 0 0 10px #007bff, 
                0 0 20px rgba(0, 123, 255, 0.5); 
}
.botones-accion button.btn-modificar:hover {
    background: #0056b3; 
    transform: translateY(-2px); 
    box-shadow: 0 0 15px #007bff, 
                0 0 30px #007bff, 
                0 0 45px rgba(0, 123, 255, 0.7);
}

/* --- ESTILOS BOTÓN AGREGAR (+) (NARANJA FOSFORESCENTE) --- */
.botones-accion button.btn-agregar {
    background: #ffb347; 
    color: #222; 
    box-shadow: 0 0 10px #ffb347, 
                0 0 20px rgba(255, 179, 71, 0.5); 
}
.botones-accion button.btn-agregar:hover {
    background: #ff8c00; 
    transform: translateY(-2px); 
    box-shadow: 0 0 15px #ffcc00, 
                0 0 30px #ffcc00, 
                0 0 45px rgba(255, 204, 0, 0.7);
}

.botones-accion button:active { 
    transform: translateY(0); 
    box-shadow: 0 0 5px rgba(0,0,0,0.5); 
}
/* --- FIN ESTILOS BOTONES ACCIÓN --- */


.product-card:hover { transform: scale(1.06); box-shadow: 0 12px 24px rgba(0,0,0,0.6); border: 2px solid #ffcc00; }
.product-card:hover .product-info { max-height: 200px; opacity: 1; padding-top: 15px; padding-bottom: 15px; }
.product-card:hover img { transform: scale(1.1); }
/* ---------------------------------------------------------------------- */

/* ---------------------------------------------------------------------- */
/* --- ESTILOS BOTONES CATEGORÍA (MÁS SEPARACIÓN) --- */
/* ---------------------------------------------------------------------- */
button.categoria-btn{
    margin: 8px; 
    padding: 12px 22px; 
    background: #ffb347; 
    color: #222; 
    border: none;
    cursor: pointer;
    font-weight: bold;
    font-size: 1.1rem; 
    border-radius: 8px;
    transition: all 0.3s ease-in-out;
    box-shadow: 0 0 10px #ffb347, 
                0 0 20px rgba(255, 179, 71, 0.5); 
}
button.categoria-btn:hover {
    background: #ff8c00; 
    transform: translateY(-2px); 
    box-shadow: 0 0 15px #ffcc00, 
                0 0 30px #ffcc00, 
                0 0 45px rgba(255, 204, 0, 0.7);
}
.buttons-container{
    display:flex;
    flex-wrap: wrap;
    justify-content: center;
    margin-top:10px;
    gap: 15px; 
}
/* ---------------------------------------------------------------------- */

#cartMessages{margin-top:10px;}
.grid-wrapper {
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transition: max-height 0.7s ease-in-out, opacity 0.5s ease-in; 
}
.grid-wrapper.visible {
    max-height: 1200px; 
    opacity: 1;
}

</style>
</head>
<body>
<div class="contenedor">
<header class="header">
    <div class="logo"><p>K<span>- Hamburguesas</span></p></div>
    <nav class="menu">
        <ul class="navegacion">
            <li><a href="index.php">Inicio</a></li>
            <li><a href="menu.php">Menú</a></li>
            <li><a href="pedidos.php">Pedidos</a></li>
            <li><a href="ubicacion.php">Ubicación</a></li>
        </ul>
        <div class="user-container" onclick="toggleDropdown(event)">
            <div class="user-icon">👤</div>
            <?php if ($_SESSION['usuario']): ?>
                <span class="user-name"><?= htmlspecialchars($_SESSION['usuario']); ?></span>
            <?php endif; ?>
            <div class="user-dropdown">
                <?php if ($_SESSION['usuario']): ?>
                    <a href="logout.php">Cerrar sesión</a>
                <?php else: ?>
                    <a href="login.php">Iniciar sesión</a>
                    <a href="ingresar.html">Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main>
    <?php if (!empty($recomendaciones_carrusel)): ?>
    <div class="recomendaciones-box">
        <h2 class="<?php echo $es_oferta ? 'titulo-oferta' : ''; ?>">
            <?= htmlspecialchars($titulo_recomendacion) ?>
        </h2>
        
        <?php if ($es_oferta): ?>
        <div class="contador-ofertas">
            Las ofertas cambian automáticamente cada día
        </div>
        <?php endif; ?>
        
        <div class="scroller-inner">
            <?php foreach ($recomendaciones_carrusel as $prod): 
                $clase_categoria = 'etiqueta-' . strtolower(str_replace(' ', '-', $prod['categoria']));
                $es_producto_barato = $prod['precio'] <= 60;
            ?>
                <div class="product-card <?php echo $es_oferta ? 'oferta-especial' : ''; ?>">
                    <!-- Etiqueta de categoría -->
                    <div class="etiqueta-categoria <?php echo $clase_categoria; ?>">
                        <?= htmlspecialchars($prod['categoria']) ?>
                    </div>
                    
                    <!-- Badge de oferta para productos económicos -->
                    <?php if ($es_oferta && $es_producto_barato): ?>
                    <div class="badge-oferta">🔥 OFERTA</div>
                    <?php endif; ?>
                    
                    <img src="<?= htmlspecialchars($prod['imagen_url']) ?>" alt="<?= htmlspecialchars($prod['nombre']) ?>" onerror="this.src='https://placehold.co/220x220/eeeeee/333?text=K-Burger';"> 
                    <div class="product-info">
                        <p><?= htmlspecialchars($prod['nombre']) ?></p>
                        <p class="<?php echo ($es_oferta && $es_producto_barato) ? 'precio-oferta' : ''; ?>">
                            $<?= htmlspecialchars($prod['precio']) ?>
                            <?php if ($es_oferta && $es_producto_barato && $prod['precio'] < 80): ?>
                            <span class="precio-original">$<?= number_format($prod['precio'] * 1.2, 2) ?></span>
                            <?php endif; ?>
                        </p>
                        <div class="botones-accion">
                            <button class="btn-modificar" onclick="abrirModal(<?= $prod['id_producto'] ?>)">Modificar</button>
                            <button class="btn-agregar" onclick="agregarCarrito(<?= $prod['id_producto'] ?>, '<?= htmlspecialchars($prod['nombre']) ?>')">+</button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <hr style="width: 80%; max-width: 1100px; margin: 1.5rem auto; border-color: orange;">
    <?php endif; ?>

    <div class="chat-box" id="chatBoxContainer">
        <div class="chat-messages" id="chatMessages">
            </div>
        <div id="cartMessages"></div>
    </div>
</main>

<div class="modal-modificar" id="modalModificar">
    <div class="modal-content">
        <button class="btn-cerrar" onclick="cerrarModal()">Cerrar</button>
        <img id="modalImagen" src="" alt="Imagen del producto" onerror="this.src='https://placehold.co/480x280/222/ccc?text=Sin+Imagen';" style="max-width: 100%;">
        <h3 id="modalNombre"></h3>
        <p id="modalDescripcion"></p>
        <p id="modalPrecio"></p>
        <div class="opciones" id="modalOpciones">
            </div>
        <button class="btn-confirmar" data-id="" onclick="confirmarModificar()">Confirmar Modificación</button>
    </div>
</div>
<script>
// --- Funciones que tus botones necesitan ---
const categorias = <?php echo json_encode($categorias); ?>;
const chatMessages = document.getElementById('chatMessages');

function toggleDropdown(event){
    event.stopPropagation();
    const dropdown = event.currentTarget.querySelector('.user-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click',()=>{document.querySelectorAll('.user-dropdown').forEach(d=>d.style.display='none');});

// Función de carrito existente, ahora llamada desde +
function agregarCarrito(id, nombre){
    fetch('menu.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'id_producto='+id
    }).then(res=>res.json())
      .then(res=>{
        if(res.status==='ok'){
            // Mostrar mensaje de confirmación
            const cartMessages = document.getElementById('cartMessages');
            cartMessages.innerHTML = `<p style="color: #4CAF50; font-weight: bold;">${res.nombre} añadido al carrito.</p>`;
            setTimeout(() => { cartMessages.innerHTML = ''; }, 3000);
            
            // Si la función speak existe, usarla
            if (typeof speak === 'function') {
                speak(`${res.nombre} añadido al carrito.`);
            }
        }
    }).catch(error => console.error('Error al añadir al carrito:', error));
}

// --- FUNCIONES DE MODIFICAR PRODUCTO (ACTUALIZADO) ---

function crearOpcionesHTML(opciones) {
    let html = '';
    
    const createCheckboxes = (title, items, name) => {
        if (items && items.length > 0) {
            html += `<h4 style="color: #ffb347; margin-top: 15px; font-size: 1.25rem;">${title}</h4>`; /* Títulos más grandes */
            items.forEach((op, index) => {
                // Usamos name='extra', name='salsa', etc.
                html += `<label><input type="checkbox" name="${name}" value="${op}"> ${op}</label>`;
            });
        }
    };
    
    createCheckboxes('Extras Adicionales (Costo Extra)', opciones.extras, 'extra');
    createCheckboxes('Salsas y Aderezos', opciones.salsas, 'salsa');
    createCheckboxes('Remover Ingredientes', opciones.sin, 'sin');
    createCheckboxes('Opciones Generales', opciones.general, 'general');

    return html || '<p style="color:#ffb347; font-size: 1.1rem;">No hay opciones de modificación disponibles para este producto.</p>';
}

function abrirModal(id){
    fetch(`menu.php?producto_id=${id}`)
        .then(res => res.json())
        .then(data => {
            if (!data || data.error) {
                alert('No se pudieron cargar los detalles del producto.');
                console.error(data.error);
                return;
            }

            const modalImagen = document.getElementById('modalImagen');
            modalImagen.src = data.imagen_url || 'https://placehold.co/480x280/222/ccc?text=Sin+Imagen'; 
            
            document.getElementById('modalNombre').textContent = data.nombre;
            document.getElementById('modalDescripcion').textContent = data.descripcion || 'Sin descripción.';
            document.getElementById('modalPrecio').textContent = `$${parseFloat(data.precio).toFixed(2)}`;
            document.querySelector('.btn-confirmar').dataset.id = data.id_producto;

            const opcionesDiv = document.getElementById('modalOpciones');
            let opciones = {};
            try {
                opciones = JSON.parse(data.opciones_personalizacion);
            } catch (e) {
                console.error("Error al parsear opciones_personalizacion:", e);
                opciones = {};
            }
            
            opcionesDiv.innerHTML = crearOpcionesHTML(opciones);
            document.getElementById('modalModificar').style.display = 'flex';
        })
        .catch(error => {
            console.error('Error al cargar detalles del producto:', error);
            alert('Error al cargar los detalles del producto para modificación.');
        });
}


function cerrarModal(){
    document.getElementById('modalModificar').style.display = 'none';
}

function confirmarModificar(){
    const id = document.querySelector('.btn-confirmar').dataset.id;
    const nombre = document.getElementById('modalNombre').textContent;
    const opcionesSeleccionadas = [];
    
    // 1. Recoger todas las opciones seleccionadas
    document.querySelectorAll('#modalOpciones input:checked').forEach(input => {
        const tipo = input.name; 
        const valor = input.value;
        opcionesSeleccionadas.push({ tipo: tipo, valor: valor });
    });

    // 2. Enviar el producto modificado al carrito
    fetch('guardar_modificacion.php', { 
        method: 'POST',
        headers: {
            'Content-Type': 'application/json'
        },
        body: JSON.stringify({
            id_producto: id,
            nombre: nombre,
            modificaciones: opcionesSeleccionadas
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.status === 'ok') {
            let mensaje = `¡${data.nombre} modificado y añadido al carrito!`;
            let mensajeVoz = `¡${data.nombre} modificado añadido al carrito!`;
            
            if (data.modificaciones && data.modificaciones.trim() !== '') {
                mensaje = `¡${data.nombre} con ${data.modificaciones} añadido al carrito!`;
                mensajeVoz = `¡${data.nombre} con modificaciones añadido al carrito!`;
            }

            // Mostrar mensaje de confirmación en la página
            const cartMessages = document.getElementById('cartMessages');
            cartMessages.innerHTML = `<p style="color: #ffffffff; font-weight: bold;">${mensaje}</p>`;
            setTimeout(() => { cartMessages.innerHTML = ''; }, 4000);

            // Usar la función de voz
            if (typeof speak === 'function') {
                speak(mensajeVoz);
            } else {
                console.log('Función speak no disponible');
            }
            
            cerrarModal();
        } else {
            alert('Error al añadir el producto modificado: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error al guardar la modificación:', error);
        alert('Error de conexión al guardar la modificación');
    });
}


// --- FUNCIONES DE DIBUJO RESTAURADAS ---

function insertarBotonesCategorias(){
    const existingButtons = chatMessages.querySelector('.buttons-container');
    if (existingButtons) existingButtons.remove();

    const container = document.createElement('div');
    container.classList.add('buttons-container');
    
    categorias.forEach(cat=>{
        const btn = document.createElement('button');
        btn.textContent = cat;
        btn.classList.add('categoria-btn');
        btn.onclick = () => seleccionarCategoria(cat); 
        container.appendChild(btn);
    });
    
    const finalizar = document.createElement('button');
    finalizar.textContent = "Finalizar compra";
    finalizar.classList.add('categoria-btn');
    finalizar.onclick = ()=>{ window.location.href='pedidos.php'; };
    container.appendChild(finalizar);
    
    chatMessages.appendChild(container);
    
    const chatBox = document.getElementById('chatBoxContainer');
    chatBox.scrollTop = chatBox.scrollHeight;
}

function seleccionarCategoria(cat, silent = false){
    chatMessages.querySelectorAll('.grid-wrapper').forEach(gw => gw.remove());
    
    if(document.getElementById('grid-' + cat.replace(/ /g, '-'))) return;

    const chatBox = document.getElementById('chatBoxContainer');
    fetch(`menu.php?categoria=${encodeURIComponent(cat)}`)
    .then(res => {
               if (!res.ok) throw new Error(`Error HTTP ${res.status} al obtener categoría`);
               return res.json();
    })
    .then(data => {
        if (!Array.isArray(data)) throw new Error("La respuesta no es un array");
        if (data.length === 0) {
            console.warn(`No se encontraron productos para la categoría: ${cat}`);
            return;
        }

        const wrapper = document.createElement('div');
        wrapper.classList.add('grid-wrapper');
        wrapper.id = 'grid-' + cat.replace(/ /g, '-');
        const grid = document.createElement('div');
        grid.classList.add('product-grid');
        
        data.forEach((prod)=>{
            const card = document.createElement('div');
            card.classList.add('product-card');
            
            card.innerHTML = `
                <img src="${prod.imagen_url || 'https://placehold.co/220x220/eeeeee/333?text=K-Burger'}" 
                    alt="${prod.nombre || 'Producto'}" 
                    onerror="this.src='https://placehold.co/220x220/eeeeee/333?text=K-Burger';">
                <div class="product-info">
                    <p>${prod.nombre || 'Nombre no disponible'}</p>
                    <p>$${parseFloat(prod.precio || 0).toFixed(2)}</p>
                    <div class="botones-accion">
                        <button class="btn-modificar" onclick="abrirModal(${prod.id_producto})">Modificar</button>
                        <button class="btn-agregar" onclick="agregarCarrito(${prod.id_producto},'${(prod.nombre || '').replace(/'/g, "\\'")}')">
                            +
                        </button>
                    </div>
                </div>
            `;

            grid.appendChild(card);
        });
        
        wrapper.appendChild(grid);
        const buttonContainer = chatMessages.querySelector('.buttons-container');
        if (buttonContainer) {
            buttonContainer.insertAdjacentElement('afterend', wrapper);
        } else {
            chatMessages.appendChild(wrapper); 
        }
        
        setTimeout(() => {
            wrapper.classList.add('visible');
        }, 50);

        setTimeout(() => {
            chatBox.scrollTop = chatBox.scrollHeight;
        }, 600);
    })
    .catch(error => {
        console.error(`Error al cargar categoría '${cat}':`, error);
    });
}

// --- SCRIPT DE BIENVENIDA ---
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        const welcomeMessage = "Estás en la página del menú. Puedes pedírmelas por voz o hacer clic.";
        if (typeof speak === 'function') {
            speak(welcomeMessage);
        }
        insertarBotonesCategorias(); 
    }, 500);
});
</script>

<script src="asistente.js"></script>
</body>
</html>