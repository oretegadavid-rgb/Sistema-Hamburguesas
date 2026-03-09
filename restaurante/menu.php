<?php 
session_start();
if (!isset($_SESSION['usuario'])) $_SESSION['usuario'] = null;
if (!isset($_SESSION['carrito'])) $_SESSION['carrito'] = [];

require 'conexion.php';

// --- INICIO LÓGICA DE RECOMENDACIONES PERSONALIZADAS ---

$recomendaciones = [];
$titulo_recomendacion = "Nuestros platos más populares"; // Título por defecto

if (isset($_SESSION['usuario'])) {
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

// 4. RESPALDO FINAL: Si es invitado o usuario sin compras, muestra los 3 más populares del sitio
if (empty($recomendaciones)) {
    $query_populares = "
        SELECT p.* FROM pedidos_historial ph
        JOIN productos p ON ph.id_producto = p.id_producto
        GROUP BY ph.id_producto ORDER BY COUNT(ph.id_producto) DESC LIMIT 3;
    ";
    $res_populares = $conexion->query($query_populares);
    if($res_populares && $res_populares->num_rows > 0){
        while($fila = $res_populares->fetch_assoc()){
            $recomendaciones[] = $fila;
        }
    }
    // Si no hay historial de compras en TODO el sitio, cargamos las 3 primeras del menú (por defecto)
    if (empty($recomendaciones)) {
         $query_default = "SELECT * FROM productos LIMIT 3";
         $res_default = $conexion->query($query_default);
         if($res_default && $res_default->num_rows > 0){
            while($fila = $res_default->fetch_assoc()){
                $recomendaciones[] = $fila;
            }
         }
    }
}

// --- FIN LÓGICA DE RECOMENDACIONES PERSONALIZADAS ---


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
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_producto'])) {
    
    $id = intval($_POST['id_producto']);
    $encontrado = false;
    $nombreProducto = "";
    
    if (!is_array($_SESSION['carrito'])) { $_SESSION['carrito'] = []; }

    // Bucle para buscar y actualizar cantidad
    foreach ($_SESSION['carrito'] as $key => &$item) { 
        if (isset($item['id_producto']) && $item['id_producto'] == $id) { 
            $item['cantidad'] = isset($item['cantidad']) ? intval($item['cantidad']) + 1 : 1; 
            $encontrado = true;
            break;
        }
    }
    unset($item); 
    
    // Si no se encontró, añadir nuevo item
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
        $_SESSION['carrito'][] = ['id_producto' => $id, 'cantidad' => 1];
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
.message{margin:0.5rem 0;padding:0.8rem 1rem;border-radius:8px;max-width:80%;word-wrap: break-word;}
.message.bot{background: rgba(255,165,0,0.2);align-self:flex-start;}
.message.user{background: rgba(255,255,255,0.2);align-self:flex-end; text-align: right;}
.product-grid{display:grid;grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));gap: 10px;justify-items: center;margin: 10px 0;}
.product-card{text-align:center;background: rgba(0,0,0,0.4);padding:10px;border-radius:10px;width:140px;}
.product-card img{width:120px;height:120px;object-fit:cover;border-radius:8px;}
.product-card p{min-height:40px;}
.product-card button{margin-top:5px;padding:5px 10px;background:orange;border:none;cursor:pointer;font-weight:bold;border-radius:5px;}
button.categoria-btn{margin:5px;padding:8px 15px;background:orange;border:none;cursor:pointer;font-weight:bold;border-radius:5px;}
.buttons-container{display:flex;flex-wrap: wrap;justify-content: center;margin-top:5px;}
#cartMessages{margin-top:10px;}

.grid-wrapper {
    max-height: 0;
    opacity: 0;
    overflow: hidden;
    transition: max-height 0.6s ease-in-out, opacity 0.4s ease-in;
}
.grid-wrapper.visible {
    max-height: 1000px; /* Aumentado para dar espacio */
    opacity: 1;
}
/* Estilos para Recomendaciones */
.recomendaciones-box {
    width: 70%; 
    max-width: 900px; 
    margin: 1rem auto; 
    background: rgba(0,0,0,0.7); 
    border-radius: 10px; 
    padding: 1rem;
}
.recomendaciones-box h2 {
    text-align: center; 
    margin-bottom: 1.5rem; 
    color: orange;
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
                    <a href="registro.html">Iniciar sesión</a>
                    <a href="ingresar.html">Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main>
    <?php if (!empty($recomendaciones)): ?>
    <div class="recomendaciones-box">
        <h2><?= htmlspecialchars($titulo_recomendacion) ?></h2>
        <div class="product-grid">
            <?php foreach ($recomendaciones as $prod): ?>
                <div class="product-card" style="opacity: 1;">
                    <img src="<?= htmlspecialchars($prod['imagen_url']) ?>" alt="<?= htmlspecialchars($prod['nombre']) ?>" onerror="this.src='https://placehold.co/120x120/eeeeee/333?text=K-Burger';">
                    <p><?= htmlspecialchars($prod['nombre']) ?></p>
                    <p>$<?= htmlspecialchars($prod['precio']) ?></p>
                    <button id="btn-agregar-producto-<?= $prod['id_producto'] ?>" onclick="agregarCarrito(<?= $prod['id_producto'] ?>, '<?= htmlspecialchars($prod['nombre']) ?>')">Añadir</button>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <hr style="width: 70%; margin: 1rem auto; border-color: orange;">
    <?php endif; ?>

    <div class="chat-box" id="chatBoxContainer">
        <div class="chat-messages" id="chatMessages">
            <!-- Los botones de categoría y productos se insertarán aquí -->
        </div>
        <div id="cartMessages"></div>
    </div>
</main>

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

function agregarCarrito(id, nombre){
    fetch('menu.php', {
        method:'POST',
        headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'id_producto='+id
    }).then(res=>res.json())
      .then(res=>{
        if(res.status==='ok'){
            if (typeof speak === 'function') {
                speak(`"${res.nombre}" añadido al carrito.`);
            }
        }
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
            card.style.opacity = 1; 
            card.innerHTML = `
                <img src="${prod.imagen_url || 'https://placehold.co/120x120/eeeeee/333?text=K-Burger'}" 
                     alt="${prod.nombre || 'Producto'}" 
                     onerror="this.src='https://placehold.co/120x120/eeeeee/333?text=K-Burger';">
                <p>${prod.nombre || 'Nombre no disponible'}</p>
                <p>$${parseFloat(prod.precio || 0).toFixed(2)}</p>
                <button id="btn-agregar-producto-${prod.id_producto}" 
                        onclick="agregarCarrito(${prod.id_producto},'${(prod.nombre || '').replace(/'/g, "\\'")}')"> 
                        Añadir 
                </button>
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

// --- SCRIPT DE BIENVENIDA (ACTUALIZADO) ---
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

<!-- === INICIO ASISTENTE DE VOZ GLOBAL === -->
<script src="asistente.js"></script>
<!-- === FIN ASISTENTE DE VOZ GLOBAL === -->

</body>
</html>
