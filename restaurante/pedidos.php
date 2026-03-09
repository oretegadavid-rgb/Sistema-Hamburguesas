<?php 
session_start(); // 1. INICIO DE SESIÓN

// Bandera para verificar si el usuario ha iniciado sesión
$usuario_logueado = isset($_SESSION['usuario']) && !empty($_SESSION['usuario']);


// Inicializar usuario y carrito
if (!$usuario_logueado) {
    $_SESSION['usuario'] = null;
}
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = []; 
}

// Conexión a base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurante";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Error de conexión DB en pedidos.php: " . $conn->connect_error);
    die("Hubo un problema al cargar los datos. Intenta más tarde."); 
}

// OBTENER REFERENCIAS PARA BIND_PARAM (SOLUCIÓN AL FATAL ERROR)
function refValues($arr){
    if (strnatcmp(phpversion(),'5.3') >= 0) // Versiones 5.3+
    {
        $refs = array();
        foreach($arr as $key => $value)
            $refs[$key] = &$arr[$key];
        return $refs;
    }
    return $arr;
}


// Obtener productos del carrito (Lógica optimizada y segura)
$productos = [];
$subtotal_calculado = 0; 

if (!empty($_SESSION['carrito']) && is_array($_SESSION['carrito'])) { 
    $ids_cantidades = []; // Almacenará [id_producto => cantidad]
    
    // 1. Validar y agrupar IDs/Cantidades de la sesión
    foreach ($_SESSION['carrito'] as $item) {
        if (isset($item['id_producto'], $item['cantidad']) && is_numeric($item['id_producto']) && is_numeric($item['cantidad'])) {
             $id_prod = intval($item['id_producto']);
             $cantidad = intval($item['cantidad']);
             if ($cantidad > 0) {
                // Acumular cantidad si el ID se repite 
                $ids_cantidades[$id_prod] = ($ids_cantidades[$id_prod] ?? 0) + $cantidad; 
             }
        }
    }

    // 2. Consultar a la DB solo los IDs válidos
    if (!empty($ids_cantidades)) {
        $ids_a_consultar = array_keys($ids_cantidades);
        $placeholders = implode(',', array_fill(0, count($ids_a_consultar), '?'));
        $types = str_repeat('i', count($ids_a_consultar));
        
        $sql = "SELECT * FROM productos WHERE id_producto IN ($placeholders)";
        $stmt = $conn->prepare($sql);

        if ($stmt) { 
            // === CORRECCIÓN FINAL: Usamos refValues para evitar el error fatal y vincular correctamente ===
            $params = array_merge([$types], $ids_a_consultar);
            call_user_func_array([$stmt, 'bind_param'], refValues($params));
            
            $stmt->execute();
            $resultado = $stmt->get_result();
            
            if ($resultado && $resultado->num_rows > 0) {
                $productos_db = [];
                 while($row = $resultado->fetch_assoc()) {
                     $productos_db[$row['id_producto']] = $row; 
                 }
                 $stmt->close(); 

                 // 3. Construir array final $productos combinando DB y cantidades de sesión
                 foreach($ids_cantidades as $id => $cantidad) {
                     if (isset($productos_db[$id])) { 
                          $producto_final = $productos_db[$id];
                          $producto_final['cantidad'] = $cantidad; 
                          $productos[] = $producto_final;
                          $subtotal_calculado += floatval($producto_final['precio'] ?? 0) * $cantidad; 
                     }
                 }
            } else {
                 if ($stmt) $stmt->close(); 
            }
        } 
    }
}
$conn->close(); 
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <!-- ... (tu <head> sigue igual) ... -->
<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pedidos - K-Hamburguesas</title>
<link rel="stylesheet" href="normalize.css">
<link rel="stylesheet" href="index.css">
<link rel="preconnect" href="[https://fonts.googleapis.com](https://fonts.googleapis.com)">
<link rel="preconnect" href="[https://fonts.gstatic.com](https://fonts.gstatic.com)" crossorigin>
<link href="[https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap](https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap)" rel="stylesheet">
<link rel="stylesheet" href="[https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css](https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css)">

<style>
/* --- (ESTILOS SIN CAMBIOS) --- */
html, body { height: 100%; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
body { background-image: url('Imagenes/bueno.png'); background-size: cover; background-position: center; background-attachment: fixed; background-repeat: no-repeat; }
.contenedor { background-color: transparent; }
.logo p { font-size: 2.2rem; color: #fff; margin: 0; }
.logo p span { font-size: 1.8rem; color: orange; }
.hamburguesa img { filter: drop-shadow(0 0 15px rgba(255, 165, 0, 0.7)); transition: transform 0.3s ease; }
.hamburguesa img:hover { transform: scale(1.1); }
header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 3rem; }
.menu { display: flex; align-items: center; gap: 2rem; }
.navegacion { display: flex; gap: 2rem; margin: 0; padding: 0; list-style: none; }
.navegacion a { font-size: 1.1rem; text-decoration: none; color: #fff; transition: transform 0.2s ease-in-out; position: relative; }
.navegacion a::after { content: ''; position: absolute; width: 0; height: 2px; bottom: -5px; left: 0; background-color: #ffb847; transition: width 0.3s ease; }
.navegacion a:hover::after { width: 100%; }
.user-container { position: relative; display: flex; align-items: center; margin-left: 1rem; cursor: pointer; }
.user-icon { width: 40px; height: 40px; border-radius: 50%; background: #555; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; }
.user-name { margin-left: 8px; font-weight: bold; color: #fff; }
.user-dropdown { display: none; position: absolute; top: 50px; right: -5px; background-color: #fff; color: #000; min-width: 160px; box-shadow: 0 8px 16px rgba(0,0,0,0.2); border-radius: 8px; z-index: 1; }
.user-dropdown a { display: block; text-decoration: none; margin: 6px 10px; padding: 10px; border-radius: 8px; text-align: center; font-weight: 600; color: #fff; background: linear-gradient(135deg, #ff7a18, #af002d); transition: transform 0.2s, background 0.3s; }
.user-dropdown a:hover { transform: scale(1.05); background: linear-gradient(135deg, #ffb347, #ffcc33); }

/* Secciones pedidos */
.pedidos-titulo { text-align: center; font-size: 3.5rem; color: #fff; margin-top: 5rem; margin-bottom: 3rem; }
.pedidos-contenedor { display: flex; flex-direction: column; gap: 2rem; max-width: 900px; margin: 0 auto; padding: 2rem; }
.seccion-pedido { background-color: #fff; border-radius: 15px; box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2); padding: 2rem; }
.seccion-pedido h2 { font-size: 2rem; color: #ffb847; text-align: center; margin-bottom: 1.5rem; border-bottom: 2px solid #ffb847; padding-bottom: 0.5rem; }
.pedidos-lista { display: flex; flex-direction: column; gap: 1.5rem; }
.pedido-item { display: flex; align-items: center; gap: 2rem; padding: 1rem; border-bottom: 1px solid #eee; position: relative; }
.pedido-item:last-child { border-bottom: none; }
.pedido-item img { width: 100px; height: 100px; border-radius: 10px; object-fit: cover; }
.item-info { flex: 1; } 
.item-info h3 { margin: 0; font-size: 1.5rem; color: #333; }
.item-info p { margin: 0.5rem 0; font-size: 1.1rem; color: #666; }
/* NUEVO: Descripción del producto */
.item-info .descripcion-producto { 
    font-size: 0.9rem; 
    color: #888; 
    margin-top: 0.3rem; 
    max-height: 3.6em; /* Limita a ~3 líneas */
    overflow: hidden;
    line-height: 1.2em;
} 
.item-cantidad { display: flex; align-items: center; gap: 1rem; }
.item-cantidad button { background-color: #ffb847; border: none; color: #fff; font-size: 1.2rem; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-weight: bold; }
.item-cantidad button:hover { background-color: #ff9900; }
.item-cantidad span { font-size: 1.2rem; font-weight: bold; }
/* REMOVED: .btn-eliminar CSS is no longer needed */

.resumen-total { text-align: right; margin-top: 1rem; font-size: 1.8rem; color: #333; font-weight: bold; }

.campo-form { display: flex; flex-direction: column; margin-bottom: 1rem; }
.campo-form label { font-weight: 600; margin-bottom: 0.3rem; color: #333; }
.campo-form input { padding: 0.7rem; border-radius: 5px; border: 1px solid #ccc; font-size: 1rem; }
/* NUEVO: Estilo para datalist */
.campo-form datalist {
    background-color: #fff;
    border: 1px solid #ccc;
    border-radius: 5px;
    box-shadow: 0 2px 5px rgba(0,0,0,0.1);
}

.btn-continuar { background-color: #ffb847; color: #fff; padding: 1.2rem 3rem; border: none; border-radius: 8px; font-size: 1.5rem; cursor: pointer; margin: 2rem auto 0 auto; display: block; text-align: center; text-decoration: none; }
.btn-continuar:hover { background: #ff9900; }

/* NUEVO: Estilos para el botón de voz */
.btn-voz {
    background-color: #f0ad4e; /* Naranja más suave */
    color: white;
    border: none;
    border-radius: 5px;
    padding: 5px 10px;
    font-size: 0.9rem;
    cursor: pointer;
    margin-top: 5px;
    transition: background-color 0.2s;
}
.btn-voz:hover {
    background-color: #ec971f;
}

</style>
</head>
<body>
<div class="contenedor">
<header>
    <!-- FIX: Asegurar que los enlaces de navegación funcionen correctamente -->
    <div class="logo"><p>K<span>- Hamburguesas</span></p></div>
    <div class="hamburguesa"><img src="Imagenes/menu.png" alt="Menu hamburguesa"></div>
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
                    <!-- FIX: Asegurar que la redirección al login/registro funcione -->
                    <a href="registro.html">Iniciar sesión</a>
                    <a href="ingresar.html">Registrarse</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
</header>

<main class="pedidos">
<h1 class="pedidos-titulo">Mi Pedido</h1>
<div class="pedidos-contenedor">

<div class="seccion-pedido">
<h2>Productos Seleccionados</h2>
<div class="pedidos-lista">
<?php if (empty($productos)): ?>
    <p class="mensaje-carrito-vacio" style="text-align: center; color: #666;">Tu carrito está vacío. ¡Ve al <a href="menu.php" style="color: orange;">menú</a> para añadir algo!</p>
<?php else: ?>
    <?php foreach ($productos as $prod): ?>
    <div class="pedido-item" data-id="<?= $prod['id_producto'] ?>" data-precio="<?= $prod['precio'] ?? 0 ?>">
        <!-- REMOVED: Botón de la papelera -->
        <img src="<?= htmlspecialchars($prod['imagen_url'] ?? '[https://placehold.co/100x100/eeeeee/333?text=K-Burger](https://placehold.co/100x100/eeeeee/333?text=K-Burger)') ?>" 
             alt="<?= htmlspecialchars($prod['nombre'] ?? 'Producto') ?>" 
             onerror="this.src='[https://placehold.co/100x100/eeeeee/333?text=K-Burger](https://placehold.co/100x100/eeeeee/333?text=K-Burger)';">
        <div class="item-info">
            <h3><?= htmlspecialchars($prod['nombre'] ?? 'Producto Desconocido') ?></h3>
            <p>$<?= number_format($prod['precio'] ?? 0, 2) ?></p> 
            <?php if (!empty($prod['descripcion'])): ?>
                <p class="descripcion-producto" id="desc-producto-<?= $prod['id_producto']; ?>">
                    <?= htmlspecialchars($prod['descripcion']); ?>
                </p>
                <!-- FIX: Corregir el ID del botón de lectura -->
                <button class="btn-voz" onclick="leerDescripcion('desc-producto-<?= $prod['id_producto']; ?>')">
                     Leer
                </button>
            <?php endif; ?>
        </div>
        <div class="item-cantidad">
            <!-- BOTÓN - : Gestiona la reducción y la eliminación total -->
            <button type="button" class="btn-cantidad-menos" title="Quitar uno">-</button>
            <span class="cantidad"><?= $prod['cantidad'] ?></span>
            <button type="button" class="btn-cantidad-mas" title="Añadir uno">+</button>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<!-- El subtotal ahora SIEMPRE se muestra -->
<p class="resumen-total">Subtotal: $<span id="subtotal"><?= number_format($subtotal_calculado, 2) ?></span></p>
</div>

<div class="seccion-pedido">
<h2>Datos de Entrega</h2>
<form class="formulario-domicilio">
    <!-- FUSIONAMOS TODOS LOS CAMPOS DE DIRECCIÓN EN UNO -->
    <div class="campo-form">
        <label for="direccion-completa">Buscar Dirección</label>
        <input type="text" id="direccion-completa" list="sugerencias-direccion" placeholder="Escribe tu Estado, Ciudad, Colonia o Calle." required>
    </div>
    <!-- Sugerencias para Dirección Completa -->
    <datalist id="sugerencias-direccion"></datalist> 
    
    <!-- CAMPOS OCULTOS PARA ALMACENAR LA DIRECCIÓN SELECCIONADA -->
    <input type="hidden" id="calle">
    <input type="hidden" id="colonia">
    <input type="hidden" id="codigo-postal">
    <input type="hidden" id="ciudad">

    <!-- VALIDACIÓN DE TELÉFONO DE 10 DÍGITOS -->
    <div class="campo-form"><label for="telefono">Teléfono (Solo 10 dígitos)</label><input type="text" id="telefono" required maxlength="10" pattern="\d{10}"></div>

    <button type="button" class="btn-continuar" onclick="irAPago()">Pagar</button>
</form>
</div>

</div>
</main>
</div>

<script>
// --- DICIONARIO DE CÓDIGOS POSTALES (Simulación de API) ---
// Estructura: CP -> Ciudad -> Colonias -> Calles
const diccionarioCP = {
    // ESTADO DE MÉXICO (EJEMPLOS AMPLIADOS)
    "50000": { estado: "Edo. México", ciudad: "Toluca", colonias: { "Centro": ["Av. Benito Juárez 100", "Calle de Independencia 50"], "Barrio de la Merced": ["Calle Misión 23", "Privada El Sol 4"] } },
    "52100": { estado: "Edo. México", ciudad: "Metepec", colonias: { "San Salvador": ["Av. Tecnológico 800", "Calle Cedro 12"], "Infonavit San Francisco": ["Blvd. Metropolitano", "Calle Las Torres 5"] } },
    "50900": { estado: "Edo. México", ciudad: "Almoloya de Juárez", colonias: { "San Juan": ["Calle 1 Casa 5", "Calle 2 Lote 10"], "Centro": ["Calle Fray Juan de San Miguel", "Av. 16 de Septiembre 4"] } },
    
    // CDMX (EJEMPLOS AMPLIADOS)
    "06000": { estado: "CDMX", ciudad: "Ciudad de México", colonias: { "Centro Histórico": ["Av. 5 de Mayo", "Calle Madero"], "Doctores": ["Av. Cuauhtémoc 300", "Calle Dr. Vértiz 12"] } },
    "11500": { estado: "CDMX", ciudad: "Ciudad de México", colonias: { "Polanco": ["Av. Masaryk 290", "Calle Campos Elíseos"], "Anzures": ["Calle Kepler 20", "Av. Ejército Nacional"] } },

    // JALISCO (EJEMPLOS AMPLIADOS)
    "44100": { estado: "Jalisco", ciudad: "Guadalajara", colonias: { "Americana": ["Av. Vallarta 100", "Calle Libertad 50"], "Centro": ["Hidalgo 30", "Av. Juárez"] } },

    // NUEVO LEÓN (EJEMPLOS AMPLIADOS)
    "64000": { estado: "Nuevo León", ciudad: "Monterrey", colonias: { "Centro": ["Av. Juárez", "Calle Washington"], "Obispado": ["Calle Miguel Hidalgo 100", "Av. Constitución 500"] } },

    // VERACRUZ (EJEMPLOS AMPLIADOS)
    "91000": { estado: "Veracruz", ciudad: "Xalapa", colonias: { "Centro": ["Calle Enríquez", "Av. Murillo Vidal"], "Obrero Campesina": ["Av. Américas 50", "Calle Morelos"] } },

    // QUERÉTARO
    "76000": { estado: "Querétaro", ciudad: "Querétaro", colonias: { "Centro Histórico": ["Av. Universidad 5", "Calle 5 de Mayo"], "Carretas": ["Paseo Central 10", "Av. Plateros"] } },
};


// --- Lógica de botones y subtotal (LIMPIA y CORRECTA) ---
function toggleDropdown(event) {
    event.stopPropagation();
    const dropdown = event.currentTarget.querySelector('.user-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}
document.addEventListener('click', () => {
    document.querySelectorAll('.user-dropdown').forEach(d => d.style.display = 'none');
});

function actualizarSubtotal() {
    let subtotal = 0;
    document.querySelectorAll('.pedido-item').forEach(item => {
        const precio = parseFloat(item.dataset.precio);
        const cantidad = parseInt(item.querySelector('.cantidad').textContent);
        if (!isNaN(precio) && !isNaN(cantidad)) {
             subtotal += precio * cantidad;
        }
    });
    const subtotalSpan = document.getElementById('subtotal');
     if (subtotalSpan) {
        subtotalSpan.textContent = subtotal.toFixed(2);
     }
}

// Esta función SOLO actualiza la PANTALLA y llama a guardar el estado
function actualizarCarritoYEstadoVisual() {
    actualizarSubtotal(); // Actualiza el subtotal visualmente
    enviarCarritoFinalAlServidor(); // Envía el estado actual al servidor
    console.log("Estado visual y sesión actualizados."); 

    // Comprobar si el carrito visual está vacío después de eliminar/modificar
    const itemsVisibles = document.querySelectorAll('.pedido-item').length;
    const lista = document.querySelector('.pedidos-lista');
    const mensajeVacioExistente = lista.querySelector('.mensaje-carrito-vacio'); 

    if (itemsVisibles === 0 && !mensajeVacioExistente) {
        lista.innerHTML = '<p class="mensaje-carrito-vacio" style="text-align: center; color: #666;">Tu carrito está vacío. ¡Ve al <a href="menu.php" style="color: orange;">menú</a> para añadir algo!</p>';
    } else if (itemsVisibles > 0 && mensajeVacioExistente) {
        mensajeVacioExistente.remove();
    }
}

// *** LÓGICA DE VALIDACIÓN Y NAVEGACIÓN ***
function validarFormularioYNavegar() {
    const direccionCompleta = document.getElementById('direccion-completa').value.trim();
    const telefonoCompleto = document.getElementById('telefono').value.trim();

    // Campos ocultos, pero se rellenan con la selección de dirección
    const calle = document.getElementById('calle').value.trim();
    const colonia = document.getElementById('colonia').value.trim();
    const cp = document.getElementById('codigo-postal').value.trim();
    
    // Bandera de PHP para verificar sesión (necesario para el login)
    const usuarioLogueado = <?= $usuario_logueado ? 'true' : 'false' ?>;

    // 1. Verificar que no haya productos
    if (document.querySelectorAll('.pedido-item').length === 0) {
        if (typeof speak === 'function') speak("Tu pedido está vacío. Por favor, añade algo antes de pagar.");
        return;
    }

    // 2. Verificar LOGIN (Nueva Validación)
    if (!usuarioLogueado) {
        if (typeof speak === 'function') speak("Por favor, inicia sesión para poder continuar con el pago.");
        // Redirigir al inicio de sesión (asumimos que registro.html es la página de login)
        setTimeout(() => {
            window.location.href = 'registro.html'; 
        }, 1000);
        return;
    }
    
    // 3. Verificar Dirección Completa (Asumimos que si se llenó, es porque seleccionó de la lista o dictó correctamente)
    if (!calle || !colonia || !cp || !telefonoCompleto) {
        if (typeof speak === 'function') speak("Debes seleccionar una dirección válida de la lista de sugerencias y llenar el teléfono. Por favor, revisa la búsqueda.");
        return;
    }

    // 4. Validación de Teléfono (Solo 10 dígitos)
    const telefonoPattern = /^\d{10}$/; 
    if (!telefonoPattern.test(telefonoCompleto)) {
        if (typeof speak === 'function') speak("El número de teléfono debe tener exactamente diez dígitos. Por favor, corrígelo.");
        return;
    }

    // 5. Si todo es válido, proceder al pago
    enviarCarritoFinalAlServidor(); 
    if (typeof speak === 'function') speak("Validación exitosa. Te llevamos a la página de pago.");

    setTimeout(() => {
        window.location.href = "pago.php"; 
    }, 1000); 
}
// Renombramos la función onclick en el botón
window.irAPago = validarFormularioYNavegar; 


// Esta función SÍ envía el estado final a PHP via actualizar_carrito.php
function enviarCarritoFinalAlServidor() {
     let carrito = [];
    document.querySelectorAll('.pedido-item').forEach(item => {
        const id = parseInt(item.dataset.id);
        const cantidad = parseInt(item.querySelector('.cantidad').textContent);
         if (!isNaN(id) && !isNaN(cantidad) && cantidad > 0) {
            carrito.push({
                id_producto: id,
                cantidad: cantidad
            });
         }
    });
    console.log("Enviando ESTADO FINAL del carrito al servidor:", carrito); 
    fetch('actualizar_carrito.php', { // ASUMIMOS QUE ESTE PHP SOBRESCRIBE LA SESIÓN
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(carrito)
    }).then(response => {
        if (!response.ok) { console.error("Error al guardar estado final del carrito"); }
    }).catch(error => console.error("Error de red al guardar estado final:", error));
}


document.querySelectorAll('.btn-cantidad-mas').forEach(btn => {
    btn.addEventListener('click', () => {
        const span = btn.parentElement.querySelector('.cantidad');
        span.textContent = parseInt(span.textContent) + 1;
        actualizarCarritoYEstadoVisual(); // <-- LLAMAMOS A LA FUNCIÓN CORRECTA
    });
});

document.querySelectorAll('.btn-cantidad-menos').forEach(btn => {
    btn.addEventListener('click', () => {
        const span = btn.parentElement.querySelector('.cantidad');
        let cantidad = parseInt(span.textContent);
        let debeActualizar = false; // Flag para saber si llamar a la API
        
        if (cantidad > 1) {
            span.textContent = cantidad - 1;
            debeActualizar = true;
        } else {
            // Eliminamos al llegar a 0 si el usuario confirma
            if (confirm("¿Seguro que quieres eliminar este producto del carrito?")) {
                 btn.closest('.pedido-item').remove();
                 debeActualizar = true; 
            }
        }
        if (debeActualizar) {
            actualizarCarritoYEstadoVisual(); // <-- LLAMAMOS A LA FUNCIÓN CORRECTA
        }
    });
});

document.querySelectorAll('.btn-eliminar').forEach(btn => {
    btn.addEventListener('click', () => {
        if (confirm("¿Seguro que quieres eliminar este producto del carrito?")) {
            btn.closest('.pedido-item').remove();
            actualizarCarritoYEstadoVisual(); // <-- LLAMAMOS A LA FUNCIÓN CORRECTA
        }
    });
});


// --- Función de lectura de voz (necesaria aquí) ---
function leerDescripcion(elementId) {
    const elemento = document.getElementById(elementId);
    if (elemento && typeof speak === 'function') {
        if ('speechSynthesis' in window) {
             window.speechSynthesis.cancel();
        }
        // Usamos innerText para evitar leer "Leer" si está dentro del <p>
        speak(elemento.innerText || elemento.textContent); 
    } else if (typeof speak !== 'function') {
         console.error("La función 'speak' no está definida. Asegúrate de que asistente.js se cargue correctamente.");
    }
}

// *** LÓGICA DE BÚSQUEDA UNIFICADA DE DIRECCIÓN (BURGUER KING STYLE) ***

// 1. Array plano de todas las direcciones simuladas (para buscar en un solo campo)
let direccionesSugeridas = [];

function generarSugerenciasIniciales() {
    direccionesSugeridas = [];
    for (const cp in diccionarioCP) {
        const estado = diccionarioCP[cp].estado;
        const ciudad = diccionarioCP[cp].ciudad;
        for (const colonia in diccionarioCP[cp].colonias) {
            const calles = diccionarioCP[cp].colonias[colonia];
            calles.forEach(calleNumero => {
                // Formato de Sugerencia: "Estado, Ciudad, Colonia, Calle y Número (CP)"
                const direccionCompleta = `${estado}, ${ciudad}, ${colonia}, ${calleNumero} (CP: ${cp})`;
                // Objeto para extraer los datos fácilmente al seleccionar
                const metadata = { calle: calleNumero, colonia: colonia, cp: cp, ciudad: ciudad, estado: estado };
                direccionesSugeridas.push({ texto: direccionCompleta, metadata: metadata });
            });
        }
    }
}


// 2. Manejar el evento de búsqueda en el campo unificado
document.getElementById('direccion-completa').addEventListener('input', function() {
    const inputField = this;
    const valor = inputField.value.trim().toLowerCase();
    const sugerenciasList = document.getElementById('sugerencias-direccion');
    sugerenciasList.innerHTML = '';
    
    // Si el valor es corto, no sugerir nada
    if (valor.length < 3) return;

    // 3. Filtrar y poblar la lista de sugerencias (Datalist)
    let coincidencias = 0;
    direccionesSugeridas.filter(d => d.texto.toLowerCase().includes(valor)).forEach(d => {
        if (coincidencias < 10) { // Limitar a 10 sugerencias
            const option = document.createElement('option');
            option.value = d.texto;
            sugerenciasList.appendChild(option);
            coincidencias++;
        }
    });
});


// 4. Capturar la selección de la lista (evento 'change' en el input)
document.getElementById('direccion-completa').addEventListener('change', function() {
    const valorSeleccionado = this.value.trim();
    const metadataFieldCalle = document.getElementById('calle');
    const metadataFieldColonia = document.getElementById('colonia');
    const metadataFieldCP = document.getElementById('codigo-postal');
    const metadataFieldCiudad = document.getElementById('ciudad');
    
    // Buscar el objeto de metadata de la dirección seleccionada
    const sugerencia = direccionesSugeridas.find(d => d.texto === valorSeleccionado);
    
    if (sugerencia) {
        const meta = sugerencia.metadata;
        
        // Rellenar los campos ocultos para la validación final
        metadataFieldCalle.value = meta.calle;
        metadataFieldColonia.value = meta.colonia;
        metadataFieldCP.value = meta.cp;
        metadataFieldCiudad.value = `${meta.ciudad}, ${meta.estado}`; // Rellenar Ciudad con Estado para mejor referencia
        
        // Opcional: Hablar con el asistente para confirmar la dirección
        if (typeof speak === 'function') speak(`Dirección confirmada en ${meta.colonia}, ${meta.ciudad}.`);
    } else {
        // Si el usuario tecleó una dirección que no estaba en la lista, lo limpiamos para forzar la validación.
        metadataFieldCalle.value = '';
        metadataFieldColonia.value = '';
        metadataFieldCP.value = '';
        metadataFieldCiudad.value = '';
        // Limpiamos la barra de búsqueda si no seleccionó de la lista (porque la validación fallará en el submit)
        this.value = ''; 
    }
});


// --- Inicialización ---
document.addEventListener('DOMContentLoaded', () => {
     // Generar las direcciones sugeridas al cargar
     generarSugerenciasIniciales();
     // Asignar listeners de eventos a los botones después de que el DOM esté listo
     // Esta es la corrección para el bug de los botones rotos
     asignarEventosBotonesCarrito();
});

// *** FUNCIÓN CRÍTICA PARA RE-ASIGNAR EVENTOS (SOLUCIÓN AL BUG) ***
function asignarEventosBotonesCarrito() {
    
    // 1. Desvincular eventos viejos (para evitar que se ejecuten doble)
    // No podemos desvincular fácilmente eventos anónimos, por lo que usaremos 
    // la asignación directa que sobrescribe los listeners en el DOM.

    // 2. Re-asignar eventos a los botones (+, -, eliminar)
    
    document.querySelectorAll('.btn-cantidad-mas').forEach(btn => {
        // Limpiar listeners si los tuviera
        btn.onclick = null; 
        btn.addEventListener('click', () => {
            const span = btn.parentElement.querySelector('.cantidad');
            span.textContent = parseInt(span.textContent) + 1;
            actualizarCarritoYEstadoVisual();
        });
    });

    document.querySelectorAll('.btn-cantidad-menos').forEach(btn => {
        btn.onclick = null; 
        btn.addEventListener('click', () => {
            const span = btn.parentElement.querySelector('.cantidad');
            let cantidad = parseInt(span.textContent);
            let debeActualizar = false; // Flag para saber si llamar a la API
            
            if (cantidad > 1) {
                span.textContent = cantidad - 1;
                debeActualizar = true;
            } else {
                if (confirm("¿Seguro que quieres eliminar este producto del carrito?")) {
                     btn.closest('.pedido-item').remove();
                     debeActualizar = true; 
                }
            }
            if (debeActualizar) {
                actualizarCarritoYEstadoVisual();
            }
        });
    });

    // NOTE: El botón de la papelera fue removido del HTML. Mantenemos el listener
    // por si la IA lo llega a llamar, pero no se asignará a ningún elemento visible.
    
}
// -----------------------------------------------------------

</script>

<!-- === INICIO ASISTENTE DE VOZ GLOBAL === -->
<script src="asistente.js"></script>
<!-- === FIN ASISTENTE DE VOZ GLOBAL === -->

</body>
</html>
