<?php
session_start();
// --- (La lógica PHP se mantiene exactamente igual) ---
$usuario_logueado = isset($_SESSION['usuario']) && $_SESSION['usuario'];
$ultimo_pedido = [];
$productos_favoritos = [];
$texto_ultimo_pedido = "";
$welcome_message = ""; // Variable para el mensaje de bienvenida

if ($usuario_logueado) {
    require 'conexion.php';
    $nombre_usuario = $_SESSION['usuario']; // Este valor debe ser el 'email' con el que el usuario inició sesión
    
    // ====================================================================
    // === CÓDIGO CRÍTICO CORREGIDO: Búsqueda de ID por EMAIL           ===
    // ====================================================================
    
    // CORRECCIÓN: Usamos 'email' en lugar de 'correo' en la consulta SQL
    $stmt_user = $conexion->prepare("SELECT id FROM usuarios WHERE email = ?");
    
    // Verificación de la preparación (para evitar el error Fatal Error)
    if ($stmt_user === false) {
        die("Error al preparar la consulta de usuario: " . $conexion->error);
    }
    
    // bind_param corregido: Se utiliza la variable $nombre_usuario (que es $_SESSION['usuario'])
    $stmt_user->bind_param("s", $nombre_usuario);
    
    // ====================================================================
    
    $stmt_user->execute();
    $resultado_user = $stmt_user->get_result();
    
    if ($fila_user = $resultado_user->fetch_assoc()) {
        $id_usuario = $fila_user['id'];
        
        // --- Lógica para obtener el último pedido ---
        $query_ultimo_grupo = "SELECT id_grupo_pedido FROM pedidos_historial WHERE id_usuario = ? ORDER BY fecha_pedido DESC LIMIT 1";
        $stmt_ultimo_grupo = $conexion->prepare($query_ultimo_grupo);
        $stmt_ultimo_grupo->bind_param("i", $id_usuario);
        $stmt_ultimo_grupo->execute();
        $res_ultimo_grupo = $stmt_ultimo_grupo->get_result();
        
        if (($fila_ultimo_grupo = $res_ultimo_grupo->fetch_assoc()) && $fila_ultimo_grupo['id_grupo_pedido']) {
            $ultimo_id_grupo = $fila_ultimo_grupo['id_grupo_pedido'];
            
            $query_ultimo_pedido = "SELECT p.id_producto, p.nombre, ph.cantidad FROM pedidos_historial ph JOIN productos p ON ph.id_producto = p.id_producto WHERE ph.id_usuario = ? AND ph.id_grupo_pedido = ?";
            $stmt_last_order = $conexion->prepare($query_ultimo_pedido);
            $stmt_last_order->bind_param("is", $id_usuario, $ultimo_id_grupo);
            $stmt_last_order->execute();
            $res_last_order = $stmt_last_order->get_result();
            while($fila_pedido = $res_last_order->fetch_assoc()){ $ultimo_pedido[] = $fila_pedido; }
            
            $nombres_pedido = array_map(function($item) { return $item['cantidad'] . " " . $item['nombre']; }, $ultimo_pedido);
            $texto_ultimo_pedido = implode(', ', $nombres_pedido);
        }
        
        // --- Lógica para productos favoritos ---
        $query_favoritos = "SELECT p.id_producto, p.nombre, p.imagen_url, p.precio FROM pedidos_historial ph JOIN productos p ON ph.id_producto = p.id_producto WHERE ph.id_usuario = ? GROUP BY ph.id_producto ORDER BY SUM(ph.cantidad) DESC LIMIT 3;";
        $stmt_favoritos = $conexion->prepare($query_favoritos);
        $stmt_favoritos->bind_param("i", $id_usuario);
        $stmt_favoritos->execute();
        $res_favoritos = $stmt_favoritos->get_result();
        while($fila_fav = $res_favoritos->fetch_assoc()){ $productos_favoritos[] = $fila_fav; }
    }
    $conexion->close();

    // --- LÓGICA DE BIENVENIDA RESTAURADA ---
    if (!empty($ultimo_pedido)) {
        $welcome_message = "¡Hola de nuevo, " . htmlspecialchars($_SESSION['usuario']) . "! ¿Quieres repetir tu último pedido de " . $texto_ultimo_pedido . "?";
    } else {
        $welcome_message = "¡Qué bueno verte de nuevo, " . htmlspecialchars($_SESSION['usuario']) . "! ¿Qué vas a pedir hoy?";
    }

} else {
    $welcome_message = "Bienvenido a K-Hamburguesas. Puedes pedirme que te muestre el menú o decirme dónde estamos.";
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Bienvenido - K-Hamburguesas</title>
<link rel="stylesheet" href="normalize.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
<style>
    /* =======================================
        ESTILOS FINALES Y CORREGIDOS
    ======================================= */
    html { height: 100%; }
    body {
        margin: 0; padding: 0; font-family: 'Poppins', sans-serif; color: #fff;
        background-image: url('Imagenes/bueno.png');
        background-size: cover; background-position: center;
        background-attachment: fixed; background-repeat: no-repeat;
        min-height: 100%;
    }
    .contenedor { background-color: transparent; }

    /* --- Encabezado y Navegación --- */
    .header { display: flex; justify-content: space-between; align-items: center; padding: 2rem 5%; }
    .logo p { font-size: 2.2rem; color: #fff; margin: 0; }
    .logo p span { font-size: 1.8rem; color: orange; }
    .navegacion { display: flex; align-items: center; list-style: none; padding: 0; margin: 0; gap: 1.2rem; }
    .navegacion li a { font-size: 1.1rem; text-decoration: none; color: #fff; position: relative; padding: 0 10px; transition: color 0.3s ease; }
    .navegacion a::after { content: ''; position: absolute; width: 0; height: 2px; bottom: -5px; left: 50%; transform: translateX(-50%); background-color: #ffb847; transition: width 0.3s ease; }
    .navegacion a:hover { color: #ffb847; }
    .navegacion a:hover::after { width: 100%; }
    .menu { display: flex; align-items: center; }
    .user-container { display: flex; align-items: center; margin-left: 1rem; cursor: pointer; position: relative; }
    .user-icon { width: 40px; height: 40px; border-radius: 50%; background: #555; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; margin-left: 1rem; }
    .user-name { margin-left: 8px; font-weight: bold; color: #fff; }
    .user-dropdown { display: none; position: absolute; top: 50px; right: 0; background: #fff; color: #000; min-width: 160px; box-shadow: 0 8px 16px rgba(0,0,0,0.2); border-radius: 8px; z-index: 20; }
    .user-dropdown a { display: block; text-decoration: none; margin: 6px 10px; padding: 10px; border-radius: 8px; text-align: center; font-weight: 600; color: #fff; background: linear-gradient(135deg, #ff7a18, #af002d); }

    /* --- Vista de Invitado Mejorada --- */
    .presentacion { display: flex; justify-content: space-around; align-items: center; margin-top: 5rem; padding: 0 5%; }
    .informacion h1 { font-size: 3.5rem; text-align: left; }
    .presentacion--imagen img {
        width: 650px; /* CORRECCIÓN: Tamaño de la cerveza aumentado */
        border-radius: 15px;
    }
    .comida { padding: 4rem 5%; text-align: center; }
    .comida--titulo {
        font-size: 2.5rem;
        margin-bottom: 4rem; /* CORRECCIÓN: Más espacio para que no se tape */
    }
    .platos { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 2rem; }
    .plato {
        background: rgba(0,0,0,0.5); border-radius: 15px; padding: 1.5rem;
        color: #fff; opacity: 0; transform: translateY(30px);
        animation: slideUpFadeIn 0.5s ease-out forwards;
    }
    .plato:nth-child(1) { animation-delay: 0.1s; }
    .plato:nth-child(2) { animation-delay: 0.2s; }
    .plato:nth-child(3) { animation-delay: 0.3s; }
    .plato:nth-child(4) { animation-delay: 0.4s; }
    .plato img {
        width: 200px; height: 150px;
        object-fit: contain; /* CORRECCIÓN: Para que la Hamburguesa XL quepa completa */
        margin-bottom: 1rem;
    }
    .plato h3 { font-size: 1.5rem; }
    .plato p { color: #ccc; }
    .plato--info { font-weight: bold; font-size: 1.2rem; color: orange; margin-top: 1rem; }

    /* --- Dashboard Personal Estético --- */
    .dashboard-personal {
        max-width: 1000px; margin: 4rem auto; padding: 2rem 3rem;
        background: rgba(0, 0, 0, 0.75); border-radius: 15px;
        text-align: center; opacity: 0; animation: slideUpFadeIn 0.6s ease-out forwards;
    }
    .dashboard-personal h1 { font-size: 2.8rem; color: orange; margin-bottom: 3rem; }
    .dashboard-personal h2 { font-size: 2rem; border-bottom: 2px solid orange; padding-bottom: 0.5rem; margin-top: 3rem; margin-bottom: 2rem; display: inline-block; }
    .dashboard-personal h2 .fas { margin-right: 10px; }
    .pedido-rapido-box { background: rgba(255, 255, 255, 0.1); padding: 2rem; border-radius: 10px; }
    .pedido-rapido-box p { font-size: 1.2rem; line-height: 1.6; }
    .btn-repetir-pedido {
        background: orange; color: #fff; border: none; padding: 1rem 2.5rem;
        font-size: 1.5rem; font-weight: bold; border-radius: 8px; cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s; margin-top: 1rem;
    }
    .btn-repetir-pedido:hover { transform: scale(1.05); box-shadow: 0 5px 15px rgba(255,165,0,0.4); }
    .favoritos-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1.5rem; }
    .favorito-card { background: rgba(255, 255, 255, 0.05); padding: 1rem; border-radius: 10px; transition: background 0.3s; }
    .favorito-card:hover { background: rgba(255, 255, 255, 0.15); }
    .favorito-card img { width: 100%; height: 160px; object-fit: cover; border-radius: 8px; }
    .favorito-card h3 { margin-top: 1rem; font-size: 1.3rem; min-height: 40px; }
    .btn-anadir-fav { background: #fff; color: #000; border: none; padding: 0.7rem 1.5rem; border-radius: 5px; cursor: pointer; font-weight: bold; width: 100%; margin-top: 1rem; }
    
    /* EL CSS DEL MICRÓFONO FUE ELIMINADO DE AQUÍ (ahora está en asistente.js) */
    
    @keyframes slideUpFadeIn {
        from { opacity: 0; transform: translateY(30px); }
        to { opacity: 1; transform: translateY(0); }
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
            <?php if($usuario_logueado): ?>
                <span class="user-name"><?= htmlspecialchars($_SESSION['usuario']); ?></span>
            <?php endif; ?>
            <div class="user-dropdown">
                <?php if($usuario_logueado): ?>
                    <a href="logout.php">Cerrar sesión</a>
                <?php else: ?>
                    <a href="login.php">Iniciar sesión</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<?php if ($usuario_logueado && (!empty($ultimo_pedido) || !empty($productos_favoritos))): ?>
    <main class="dashboard-personal">
        <h1>¡Qué bueno verte de nuevo, <?= htmlspecialchars($_SESSION['usuario']); ?>!</h1>
        <?php if (!empty($ultimo_pedido)): ?>
        <section class="pedido-rapido-box" id="pedido-rapido">
            <h2><i class="fas fa-bolt"></i> Pedido Rápido</h2>
            <p>¿Con el mismo antojo de la última vez?</p>
            <p><strong>Tu último pedido fue:</strong> <?= $texto_ultimo_pedido; ?></p>
            <button class="btn-repetir-pedido" onclick="repetirUltimoPedido()">Sí, ¡Repetir Pedido!</button>
        </section>
        <?php endif; ?>
        <?php if (!empty($productos_favoritos)): ?>
        <section class="tus-favoritos">
            <h2><i class="fas fa-star"></i> Tus Favoritos</h2>
            <div class="favoritos-grid">
                <?php foreach($productos_favoritos as $fav): ?>
                    <div class="favorito-card">
                        <img src="<?= htmlspecialchars($fav['imagen_url']); ?>" alt="<?= htmlspecialchars($fav['nombre']); ?>">
                        <h3><?= htmlspecialchars($fav['nombre']); ?></h3>
                        <p class="plato--info">$<?= number_format($fav['precio'], 2); ?></p>
                        <button class="btn-anadir-fav" onclick="anadirAlCarrito(<?= $fav['id_producto']; ?>, '<?= htmlspecialchars($fav['nombre']); ?>')">Añadir</button>
                    </div>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>
<?php else: ?>
    <aside class="presentacion">
        <div class="informacion">
            <h1>Ordena tu comida favorita</h1>
            <p>Prepárate para un festín de sabor. En K-Hamburguesas, la frescura y la calidad se encuentran en cada bocado.</p>
        </div>
        <div class="presentacion--imagen">
            <img src="Imagenes/cerveza.png" alt="Imagen presentacion">
        </div>
    </aside>
    <main class="comida">
        <h2 class="comida--titulo">Nuestros Platos Populares</h2>
        <div class="platos">
            <article class="plato">
                <img src="Imagenes/hamburguesa.png" alt="Hamburguesa">
                <h3>Hamburguesa de Carne</h3>
                <p>Jugosa carne a la parrilla, queso cheddar, lechuga, tomate y pan brioche.</p>
                <div class="plato--info">$50.00</div>
            </article>
            <article class="plato">
                <img src="Imagenes/alitas.png" alt="Alitas">
                <h3>Alitas grandes BBQ</h3>
                <p>Tiernas alitas de pollo bañadas en nuestra salsa BBQ dulce y ahumada.</p>
                <div class="plato--info">$75.00</div>
            </article>
            <article class="plato">
                <img src="Imagenes/papas-fritas.png" alt="Papas fritas">
                <h3>Papas grandes fritas</h3>
                <p>Papas recién cortadas, fritas hasta lograr una textura dorada y crujiente.</p>
                <div class="plato--info">$45.00</div>
            </article>
            <article class="plato">
                <img src="Imagenes/hamburguesa-grande.png" alt="Hamburguesa XL">
                <h3>Hamburguesa XL</h3>
                <p>Doble carne, doble queso cheddar, cebolla y pepinillos en un pan suave.</p>
                <div class="plato--info">$100.00</div>
            </article>
        </div>
    </main>
<?php endif; ?>

</div>

<script>
// --- Funciones que tus botones necesitan ---
const ultimoPedidoItems = <?= json_encode($ultimo_pedido); ?>;

function anadirAlCarrito(id, nombre) {
    fetch('menu.php', { 
        method:'POST', 
        headers:{'Content-Type':'application/x-www-form-urlencoded'}, 
        body:'id_producto='+id 
    }).then(res => res.json())
      .then(res => { 
        if(res.status === 'ok'){ 
            // Usamos la función 'speak' global del nuevo asistente
            // Verificamos que 'speak' exista antes de llamarla
            if (typeof speak === 'function') {
                speak(`Añadiendo ${nombre} al carrito.`);
            }
        } 
    }); 
}

function repetirUltimoPedido() { 
    if (ultimoPedidoItems.length === 0) return; 
    
    if (typeof speak === 'function') {
        speak("¡Entendido! Preparando tu último pedido y llevándote a la página de pago."); 
    }
    fetch('repetir_pedido.php', { 
        method: 'POST', 
        headers: {'Content-Type': 'application/json'}, 
        body: JSON.stringify(ultimoPedidoItems) 
    }).then(res => res.json())
      .then(data => { 
        if(data.status === 'ok') { 
            window.location.href = 'pago.php'; 
        } else { 
            if (typeof speak === 'function') {
                speak("Hubo un problema al repetir tu pedido.");
            }
        } 
    }); 
}

function toggleDropdown(event) { 
    event.stopPropagation(); 
    const dropdown = event.currentTarget.querySelector('.user-dropdown'); 
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block'; 
}

document.addEventListener('click', () => { 
    document.querySelectorAll('.user-dropdown').forEach(d => d.style.display = 'none'); 
});

// --- SCRIPT DE BIENVENIDA RESTAURADO (ESPECÍFICO DE ESTA PÁGINA) ---
document.addEventListener('DOMContentLoaded', () => {
    // Esperamos un poco para asegurarnos de que asistente.js haya cargado la función 'speak'
    setTimeout(() => {
        const welcomeMessage = "<?= addslashes($welcome_message); ?>";
        if (welcomeMessage && typeof speak === 'function') {
            speak(welcomeMessage);
        }
    }, 500); // 500ms de espera
});

</script>

<script src="asistente.js"></script>
</body>
</html>