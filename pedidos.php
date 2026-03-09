<?php 
session_start();

// Bandera para verificar si el usuario ha iniciado sesión
$usuario_logueado = isset($_SESSION['usuario']) && !empty($_SESSION['usuario']);

// Inicializar usuario y carrito
if (!$usuario_logueado) {
    $_SESSION['usuario'] = null;
}
if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = []; 
}

// =========================================================================================
// === LÓGICA DE MANEJO DE PETICIÓN POST PARA ACTUALIZAR CARRITO (AUTOCONTENIDA) ===
// =========================================================================================

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SERVER['CONTENT_TYPE']) && $_SERVER['CONTENT_TYPE'] === 'application/json') {
    
    $json_data = file_get_contents('php://input');
    $data = json_decode($json_data, true);

    if (!empty($data) && is_array($data)) {
        // El frontend envía el estado COMPLETO y ACTUAL del carrito. 
        // Sobrescribimos la sesión para reflejar las cantidades y eliminaciones.
        
        $nuevo_carrito = [];
        // Conexión a DB para obtener productos (necesario para restaurar modificaciones si se pierden)
        $servername = "localhost";
        $username = "root";
        $password = "";
        $dbname = "restaurante";
        $conn = new mysqli($servername, $username, $password, $dbname);
        
        // 1. Reconstruir el carrito basándose en los datos del frontend
        foreach ($data as $item_actualizado) {
            $key_sesion = $item_actualizado['key_sesion'] ?? null;
            $cantidad = intval($item_actualizado['cantidad'] ?? 0);
            
            if ($key_sesion !== null && $cantidad > 0) {
                // Encontrar el item original en la sesión para preservar las modificaciones
                $item_original = $_SESSION['carrito'][$key_sesion] ?? null;

                if ($item_original) {
                    // Aseguramos que el producto modificado se mantenga como único y se actualice su cantidad
                    $nuevo_carrito[$key_sesion] = [
                        'id_producto' => $item_original['id_producto'],
                        'cantidad' => $cantidad,
                        // Lo importante: mantener las modificaciones, sean [] o llenas
                        'modificaciones' => $item_original['modificaciones'] ?? [] 
                    ];
                } 
                // Si el item original no existe, se ignora (fue eliminado previamente o es un error)
            }
        }
        
        // 2. Aplicar el nuevo carrito a la sesión
        $_SESSION['carrito'] = $nuevo_carrito;

        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok', 'message' => 'Carrito actualizado en sesión.']);
    } else {
        // Si el carrito está vacío en el frontend, vaciamos la sesión
        $_SESSION['carrito'] = [];
        header('Content-Type: application/json');
        echo json_encode(['status' => 'ok', 'message' => 'Carrito vaciado.']);
    }
    
    session_write_close();
    exit;
}

// =========================================================================================
// === LÓGICA DE RENDERIZADO (IGUAL PERO REVISADA) ===
// =========================================================================================

// Conexión a base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurante";
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    error_log("Error de conexión DB en pedidos.php: " . $conn->connect_error);
    // Continuamos para mostrar al menos un carrito vacío si la DB falla.
    $productos = [];
    $subtotal_calculado = 0;
} else {
    // Función para obtener referencias (requerida para bind_param con arrays)
    function refValues($arr){
        if (strnatcmp(phpversion(),'5.3') >= 0) {
            $refs = array();
            foreach($arr as $key => $value) $refs[$key] = &$arr[$key];
            return $refs;
        }
        return $arr;
    }

    $productos_del_carrito = [];
    $subtotal_calculado = 0; 
    $ids_a_consultar = [];
    $productos_db = [];

    if (!empty($_SESSION['carrito'])) { 
        // 1. Obtener IDs únicos para la consulta
        foreach ($_SESSION['carrito'] as $item) {
            if (isset($item['id_producto']) && is_numeric($item['id_producto'])) {
                $ids_a_consultar[intval($item['id_producto'])] = true;
            }
        }

        // 2. Consultar a la DB
        if (!empty($ids_a_consultar)) {
            $ids_unicos = array_keys($ids_a_consultar);
            $placeholders = implode(',', array_fill(0, count($ids_unicos), '?'));
            $types = str_repeat('i', count($ids_unicos));
            
            $sql = "SELECT * FROM productos WHERE id_producto IN ($placeholders)";
            $stmt = $conn->prepare($sql);

            if ($stmt) { 
                $params = array_merge([$types], $ids_unicos);
                call_user_func_array([$stmt, 'bind_param'], refValues($params));
                
                $stmt->execute();
                $resultado = $stmt->get_result();
                
                while($row = $resultado->fetch_assoc()) {
                    $productos_db[$row['id_producto']] = $row; 
                }
                $stmt->close(); 
            }
        }

        // 3. Construir array final $productos_del_carrito
        foreach($_SESSION['carrito'] as $key => $item) {
            $id = intval($item['id_producto'] ?? 0);
            $cantidad = intval($item['cantidad'] ?? 0);

            if ($cantidad > 0 && isset($productos_db[$id])) { 
                $producto_final = $productos_db[$id];
                $producto_final['cantidad'] = $cantidad; 
                
                // Añadir las modificaciones y la clave de sesión única
                $producto_final['modificaciones'] = $item['modificaciones'] ?? []; 
                $producto_final['key_sesion'] = $key; // <-- Clave ÚNICA
                
                $productos_del_carrito[] = $producto_final;
                $subtotal_calculado += floatval($producto_final['precio'] ?? 0) * $cantidad; 
            }
        }
    }
    $conn->close(); 
    $productos = $productos_del_carrito; 
}

?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pedidos - K-Hamburguesas</title>
    <link rel="stylesheet" href="normalize.css">
    <link rel="stylesheet" href="index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <style>
        /* Estilos base */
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
        .pedido-item { display: flex; align-items: flex-start; gap: 2rem; padding: 1rem; border-bottom: 1px solid #eee; position: relative; }
        .pedido-item:last-child { border-bottom: none; }
        .pedido-item img { width: 100px; height: 100px; border-radius: 10px; object-fit: cover; }
        .item-info { flex: 1; } 
        .item-info h3 { margin: 0; font-size: 1.5rem; color: #333; }
        .item-info p { margin: 0.5rem 0; font-size: 1.1rem; color: #666; }
        
        /* Descripción del producto y modificaciones */
        .item-info .descripcion-producto { 
            font-size: 0.9rem; 
            color: #888; 
            margin-top: 0.3rem; 
            line-height: 1.2em;
            padding-right: 10px; 
        } 
        .item-cantidad { display: flex; align-items: center; gap: 1rem; }
        .item-cantidad button { background-color: #ffb847; border: none; color: #fff; font-size: 1.2rem; width: 30px; height: 30px; border-radius: 50%; cursor: pointer; font-weight: bold; }
        .item-cantidad button:hover { background-color: #ff9900; }
        .item-cantidad span { font-size: 1.2rem; font-weight: bold; }

        .resumen-total { text-align: right; margin-top: 1rem; font-size: 1.8rem; color: #333; font-weight: bold; }

        /* Estilos para formularios */
        .campo-form { display: flex; flex-direction: column; margin-bottom: 1.5rem; }
        .campo-form label { font-weight: 600; margin-bottom: 0.5rem; color: #333; font-size: 1rem; }
        .campo-form input, .campo-form select, .campo-form textarea { 
            padding: 12px; 
            border: 2px solid #e0e0e0; 
            border-radius: 8px; 
            font-size: 16px; 
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
            box-sizing: border-box;
        }
        
        .campo-form input:focus, .campo-form select:focus, .campo-form textarea:focus {
            border-color: #ffb847;
            box-shadow: 0 0 0 3px rgba(255, 184, 71, 0.2);
            outline: none;
        }
        
        .campo-form select {
            background-image: url("data:image/svg+xml;charset=UTF-8,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%23666' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3e%3cpolyline points='6 9 12 15 18 9'%3e%3c/polyline%3e%3c/svg%3e");
            background-repeat: no-repeat;
            background-position: right 12px center;
            background-size: 16px;
            appearance: none;
        }
        
        .campo-form select:disabled {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        
        .campo-form textarea {
            resize: vertical;
            min-height: 80px;
        }

        .btn-continuar { 
            background: linear-gradient(135deg, #ffb847, #ff9900); 
            color: #fff; 
            padding: 1.2rem 3rem; 
            border: none; 
            border-radius: 8px; 
            font-size: 1.5rem; 
            cursor: pointer; 
            margin: 2rem auto 0 auto; 
            display: block; 
            text-align: center; 
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            width: 100%;
        }
        .btn-continuar:hover { 
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(255, 184, 71, 0.4);
        }

        /* Estilos para el botón de voz */
        .btn-voz {
            background-color: #007bff; 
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
            background-color: #0056b3;
        }

        /* Progress Indicator */
        .progress-indicator {
            display: flex;
            justify-content: space-between;
            margin-bottom: 30px;
            position: relative;
        }

        .progress-bar {
            position: absolute;
            top: 15px;
            left: 0;
            right: 0;
            height: 3px;
            background: #e0e0e0;
            z-index: 1;
        }

        .progress-bar-fill {
            height: 100%;
            background: #ffb847;
            transition: width 0.3s ease;
            border-radius: 2px;
        }

        .progress-step {
            text-align: center;
            flex: 1;
            position: relative;
            z-index: 2;
        }

        .progress-step .step-number {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            background: #e0e0e0;
            color: #666;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 8px;
            font-weight: bold;
            font-size: 14px;
            transition: all 0.3s ease;
            border: 3px solid white;
        }

        .progress-step.active .step-number {
            background: #ffb847;
            color: white;
            transform: scale(1.1);
        }

        .progress-step .step-label {
            font-size: 12px;
            color: #666;
            font-weight: 500;
        }

        .progress-step.active .step-label {
            color: #ffb847;
            font-weight: 600;
        }

        /* Resumen de dirección */
        .resumen-direccion {
            margin: 25px 0;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(-10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .resumen-direccion .card {
            border: 2px solid #ffb847;
            border-radius: 10px;
        }

        .resumen-direccion .card-body {
            padding: 15px;
        }

        .resumen-direccion h6 {
            color: #ffb847;
            margin-bottom: 10px;
            font-size: 1.1rem;
        }

        .resumen-direccion p {
            margin: 0;
            color: #333;
            line-height: 1.5;
        }

        /* Mensaje carrito vacío */
        .mensaje-carrito-vacio {
            text-align: center;
            padding: 2rem;
            color: #666;
            font-size: 1.1rem;
        }

        .mensaje-carrito-vacio a {
            color: #ffb847;
            text-decoration: none;
            font-weight: 600;
        }

        .mensaje-carrito-vacio a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
<div class="contenedor">
<header>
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
                    <a href="login.php">Iniciar sesión</a>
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
    <p class="mensaje-carrito-vacio">Tu carrito está vacío. ¡Ve al <a href="menu.php">menú</a> para añadir algo!</p>
<?php else: ?>
    <?php foreach ($productos as $prod): ?>
    <div class="pedido-item" data-id="<?= $prod['id_producto'] ?>" data-key-sesion="<?= $prod['key_sesion'] ?>" data-precio="<?= $prod['precio'] ?? 0 ?>">
        <img src="<?= htmlspecialchars($prod['imagen_url'] ?? 'https://placehold.co/100x100/eeeeee/333?text=K-Burger') ?>" 
             alt="<?= htmlspecialchars($prod['nombre'] ?? 'Producto') ?>" 
             onerror="this.src='https://placehold.co/100x100/eeeeee/333?text=K-Burger';">
        <div class="item-info">
            <h3><?= htmlspecialchars($prod['nombre'] ?? 'Producto Desconocido') ?></h3>
            <p>$<?= number_format($prod['precio'] ?? 0, 2) ?></p> 
            
            <p class="descripcion-producto" id="desc-producto-<?= $prod['key_sesion']; ?>">
                <?= htmlspecialchars($prod['descripcion'] ?? ''); ?>
                
                <?php if (!empty($prod['modificaciones'])): ?>
                    <strong style="color: #ffb847; display: block; margin-top: 5px;">
                        Especificaciones de Pedido:
                    </strong>
                    <span style="font-size: 0.9em; color: #888;">
                        <?php 
                        $mod_texts = array_map(function($mod) {
                            return ucfirst($mod['tipo']) . ": " . $mod['valor']; 
                        }, $prod['modificaciones']);
                        echo implode(', ', $mod_texts);
                        ?>
                    </span>
                <?php endif; ?>
            </p>
                
            <button class="btn-voz" onclick="leerDescripcion('desc-producto-<?= $prod['key_sesion']; ?>')">
    <i class="fas fa-volume-up"></i> Leer
</button>
        </div>
        <div class="item-cantidad">
            <button type="button" class="btn-cantidad-menos" title="Quitar uno">-</button>
            <span class="cantidad"><?= $prod['cantidad'] ?></span>
            <button type="button" class="btn-cantidad-mas" title="Añadir uno">+</button>
        </div>
    </div>
    <?php endforeach; ?>
<?php endif; ?>
</div>
<p class="resumen-total">Subtotal: $<span id="subtotal"><?= number_format($subtotal_calculado, 2) ?></span></p>
</div>

<div class="seccion-pedido">
<h2>Datos de Entrega</h2>
<form class="formulario-domicilio" id="form-entrega">
    
    <!-- Progress Indicator -->
    <div class="progress-indicator">
        <div class="progress-bar">
            <div class="progress-bar-fill" style="width: 0%"></div>
        </div>
        <div class="progress-step">
            <div class="step-number">1</div>
            <div class="step-label">Estado</div>
        </div>
        <div class="progress-step">
            <div class="step-number">2</div>
            <div class="step-label">Municipio</div>
        </div>
        <div class="progress-step">
            <div class="step-number">3</div>
            <div class="step-label">Colonia</div>
        </div>
        <div class="progress-step">
            <div class="step-number">4</div>
            <div class="step-label">Calle</div>
        </div>
    </div>
    
    <!-- Selector de Estado -->
    <div class="campo-form">
        <label for="estado">Estado *</label>
        <select id="estado" required onchange="actualizarMunicipios()">
            <option value="">Selecciona tu estado</option>
            <option value="Edo. México">Estado de México</option>
            <option value="CDMX">Ciudad de México</option>
            <option value="Jalisco">Jalisco</option>
            <option value="Nuevo León">Nuevo León</option>
            <option value="Querétaro">Querétaro</option>
            <option value="Veracruz">Veracruz</option>
        </select>
    </div>

    <!-- Selector de Municipio/Ciudad -->
    <div class="campo-form">
        <label for="municipio">Municipio/Ciudad *</label>
        <select id="municipio" required onchange="actualizarColonias()" disabled>
            <option value="">Primero selecciona un estado</option>
        </select>
    </div>

    <!-- Selector de Colonia -->
    <div class="campo-form">
        <label for="colonia">Colonia *</label>
        <select id="colonia" required onchange="actualizarCalles()" disabled>
            <option value="">Primero selecciona un municipio</option>
        </select>
    </div>

    <!-- Selector de Calle -->
    <div class="campo-form">
        <label for="calle">Calle *</label>
        <select id="calle" required disabled>
            <option value="">Primero selecciona una colonia</option>
        </select>
    </div>

    <!-- Número Exterior -->
    <div class="campo-form">
        <label for="numero-exterior">Número Exterior *</label>
        <input type="text" id="numero-exterior" placeholder="Ej: 123" required>
    </div>

    <!-- Número Interior (Opcional) -->
    <div class="campo-form">
        <label for="numero-interior">Número Interior (Opcional)</label>
        <input type="text" id="numero-interior" placeholder="Ej: 4B">
    </div>

    <!-- Referencias -->
    <div class="campo-form">
        <label for="referencias">Referencias adicionales</label>
        <textarea id="referencias" placeholder="Entre calles, puntos de referencia, color de casa, etc." rows="3"></textarea>
    </div>

    <!-- Código Postal (se autocompleta) -->
    <div class="campo-form">
        <label for="codigo-postal">Código Postal</label>
        <input type="text" id="codigo-postal" readonly style="background-color: #f8f9fa;">
    </div>

    <div class="campo-form">
        <label for="telefono">Teléfono *</label>
        <input type="tel" id="telefono" placeholder="10 dígitos" required maxlength="10" pattern="\d{10}">
    </div>

    <!-- Resumen de Dirección -->
    <div class="resumen-direccion" id="resumen-direccion" style="display: none;">
        <div class="card bg-light">
            <div class="card-body">
                <h6>Resumen de Dirección:</h6>
                <p id="texto-direccion-completa"></p>
            </div>
        </div>
    </div>

    <button type="button" class="btn-continuar" onclick="validarDireccionYPagar()">Continuar al Pago</button>
</form>
</div>

</div>
</main>
</div>

<script>
// --- BASE DE DATOS DE UBICACIONES ---
const ubicacionesDB = {
    "Edo. México": {
        "Toluca": {
            "50000": {
                "Centro": ["Av. Benito Juárez", "Calle de Independencia", "Paseo Tollocan"],
                "Barrio de la Merced": ["Calle Misión", "Privada El Sol", "Calle del Carmen"],
                "San Bernardino": ["Av. Hidalgo", "Calle Morelos", "Calle Reforma"]
            },
            "50100": {
                "San Mateo Oxtotitlán": ["Av. Tecnológico", "Calle del Trabajo", "Calle Juárez"],
                "San Pedro Totoltepec": ["Carretera Toluca-México", "Calle Principal", "Av. Las Torres"]
            }
        },
        "Metepec": {
            "52100": {
                "San Salvador": ["Av. Tecnológico", "Calle Cedro", "Calle Pino"],
                "Infonavit San Francisco": ["Blvd. Metropolitano", "Calle Las Torres", "Calle Fresno"],
                "Jardines de San Luis": ["Calle Bugambilia", "Av. Las Flores", "Calle Jacarandas"]
            }
        },
        "Almoloya de Juárez": {
            "50900": {
                "San Juan": ["Calle 1", "Calle 2", "Calle 3"],
                "Centro": ["Calle Fray Juan de San Miguel", "Av. 16 de Septiembre", "Calle Hidalgo"]
            }
        }
    },
    "CDMX": {
        "Ciudad de México": {
            "06000": {
                "Centro Histórico": ["Av. 5 de Mayo", "Calle Madero", "Eje Central"],
                "Doctores": ["Av. Cuauhtémoc", "Calle Dr. Vértiz", "Calle Ezequiel Montes"]
            },
            "11500": {
                "Polanco": ["Av. Masaryk", "Calle Campos Elíseos", "Calle Homero"],
                "Anzures": ["Calle Kepler", "Av. Ejército Nacional", "Calle Lerma"]
            }
        }
    },
    "Jalisco": {
        "Guadalajara": {
            "44100": {
                "Americana": ["Av. Vallarta", "Calle Libertad", "Calle Chapultepec"],
                "Centro": ["Av. Hidalgo", "Av. Juárez", "Calle Morelos"]
            }
        }
    },
    "Nuevo León": {
        "Monterrey": {
            "64000": {
                "Centro": ["Av. Juárez", "Calle Washington", "Av. Constitución"],
                "Obispado": ["Calle Miguel Hidalgo", "Av. Padre Mier", "Calle Zaragoza"]
            }
        }
    },
    "Querétaro": {
        "Querétaro": {
            "76000": {
                "Centro Histórico": ["Av. Universidad", "Calle 5 de Mayo", "Paseo Central"],
                "Carretas": ["Blvd. Bernardo Quintana", "Av. Plateros", "Calle Corregidora"]
            }
        }
    },
    "Veracruz": {
        "Xalapa": {
            "91000": {
                "Centro": ["Calle Enríquez", "Av. Murillo Vidal", "Calle Revolución"],
                "Obrero Campesina": ["Av. Américas", "Calle Morelos", "Calle 20 de Noviembre"]
            }
        }
    }
};




// --- FUNCIONES PARA EL CARRITO ---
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

function enviarEstadoCarrito() {
    let carrito = [];
    document.querySelectorAll('.pedido-item').forEach(item => {
        const id = parseInt(item.dataset.id);
        const keySesion = item.dataset.keySesion; 
        const cantidad = parseInt(item.querySelector('.cantidad').textContent);

        if (!isNaN(id) && !isNaN(cantidad) && cantidad > 0) {
            carrito.push({
                id_producto: id,
                cantidad: cantidad,
                key_sesion: keySesion
            });
        }
    });

    fetch('pedidos.php', { 
        method: 'POST',
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify(carrito)
    }).then(response => {
        if (!response.ok) { console.error("Error al guardar estado final del carrito"); }
    }).catch(error => console.error("Error de red al guardar estado final:", error));
}

function actualizarCarritoYEstadoVisual() {
    actualizarSubtotal(); 
    enviarEstadoCarrito();
    console.log("Estado visual y sesión actualizados."); 

    const lista = document.querySelector('.pedidos-lista');
    const itemsVisibles = document.querySelectorAll('.pedido-item').length;
    const mensajeVacioExistente = lista.querySelector('.mensaje-carrito-vacio'); 

    if (itemsVisibles === 0 && !mensajeVacioExistente) {
        lista.innerHTML = '<p class="mensaje-carrito-vacio">Tu carrito está vacío. ¡Ve al <a href="menu.php">menú</a> para añadir algo!</p>';
    } else if (itemsVisibles > 0 && mensajeVacioExistente) {
        mensajeVacioExistente.remove();
    }
}

function asignarEventosBotonesCarrito() {
    document.querySelectorAll('.btn-cantidad-mas').forEach(btn => {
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
            const item = btn.closest('.pedido-item');
            const span = item.querySelector('.cantidad');
            let cantidad = parseInt(span.textContent);
            let debeActualizar = false; 
            
            if (cantidad > 1) {
                span.textContent = cantidad - 1;
                debeActualizar = true;
            } else {
                if (confirm("¿Seguro que quieres eliminar este producto del carrito?")) {
                    item.remove();
                    debeActualizar = true; 
                }
            }
            if (debeActualizar) {
                actualizarCarritoYEstadoVisual();
            }
        });
    });
}

// --- FUNCIONES PARA LA DIRECCIÓN ---
function actualizarMunicipios() {
    const estadoSelect = document.getElementById('estado');
    const municipioSelect = document.getElementById('municipio');
    const coloniaSelect = document.getElementById('colonia');
    const calleSelect = document.getElementById('calle');
    const cpInput = document.getElementById('codigo-postal');
    
    const estadoSeleccionado = estadoSelect.value;
    
    // Resetear selects dependientes
    municipioSelect.innerHTML = '<option value="">Selecciona un municipio</option>';
    coloniaSelect.innerHTML = '<option value="">Primero selecciona un municipio</option>';
    calleSelect.innerHTML = '<option value="">Primero selecciona una colonia</option>';
    cpInput.value = '';
    
    municipioSelect.disabled = !estadoSeleccionado;
    coloniaSelect.disabled = true;
    calleSelect.disabled = true;
    
    if (estadoSeleccionado) {
        const municipios = Object.keys(ubicacionesDB[estadoSeleccionado]);
        municipios.forEach(municipio => {
            const option = document.createElement('option');
            option.value = municipio;
            option.textContent = municipio;
            municipioSelect.appendChild(option);
        });
    }
    
    actualizarProgreso();
    ocultarResumenDireccion();
}

function actualizarColonias() {
    const estadoSelect = document.getElementById('estado');
    const municipioSelect = document.getElementById('municipio');
    const coloniaSelect = document.getElementById('colonia');
    const calleSelect = document.getElementById('calle');
    const cpInput = document.getElementById('codigo-postal');
    
    const estadoSeleccionado = estadoSelect.value;
    const municipioSeleccionado = municipioSelect.value;
    
    // Resetear selects dependientes
    coloniaSelect.innerHTML = '<option value="">Selecciona una colonia</option>';
    calleSelect.innerHTML = '<option value="">Primero selecciona una colonia</option>';
    cpInput.value = '';
    
    coloniaSelect.disabled = !municipioSeleccionado;
    calleSelect.disabled = true;
    
    if (estadoSeleccionado && municipioSeleccionado) {
        const cpData = ubicacionesDB[estadoSeleccionado][municipioSeleccionado];
        let colonias = Object.keys(cpData).flatMap(cp => Object.keys(cpData[cp]));
        
        // Eliminar duplicados
        colonias = [...new Set(colonias)];
        
        colonias.forEach(colonia => {
            const option = document.createElement('option');
            option.value = colonia;
            option.textContent = colonia;
            coloniaSelect.appendChild(option);
        });
    }
    
    actualizarProgreso();
    ocultarResumenDireccion();
}

function actualizarCalles() {
    const estadoSelect = document.getElementById('estado');
    const municipioSelect = document.getElementById('municipio');
    const coloniaSelect = document.getElementById('colonia');
    const calleSelect = document.getElementById('calle');
    const cpInput = document.getElementById('codigo-postal');
    
    const estadoSeleccionado = estadoSelect.value;
    const municipioSeleccionado = municipioSelect.value;
    const coloniaSeleccionada = coloniaSelect.value;
    
    // Resetear select de calles
    calleSelect.innerHTML = '<option value="">Selecciona una calle</option>';
    cpInput.value = '';
    
    calleSelect.disabled = !coloniaSeleccionada;
    
    if (estadoSeleccionado && municipioSeleccionado && coloniaSeleccionada) {
        const cpData = ubicacionesDB[estadoSeleccionado][municipioSeleccionado];
        
        // Encontrar el CP y las calles para esta colonia
        for (const cp in cpData) {
            if (cpData[cp][coloniaSeleccionada]) {
                const calles = cpData[cp][coloniaSeleccionada];
                cpInput.value = cp;
                
                calles.forEach(calle => {
                    const option = document.createElement('option');
                    option.value = calle;
                    option.textContent = calle;
                    calleSelect.appendChild(option);
                });
                break;
            }
        }
    }
    
    actualizarProgreso();
    ocultarResumenDireccion();
}

function mostrarResumenDireccion() {
    const estado = document.getElementById('estado').value;
    const municipio = document.getElementById('municipio').value;
    const colonia = document.getElementById('colonia').value;
    const calle = document.getElementById('calle').value;
    const numeroExt = document.getElementById('numero-exterior').value;
    const numeroInt = document.getElementById('numero-interior').value;
    const cp = document.getElementById('codigo-postal').value;
    const referencias = document.getElementById('referencias').value;
    
    let direccionCompleta = `${calle} ${numeroExt}`;
    if (numeroInt) direccionCompleta += ` Int. ${numeroInt}`;
    direccionCompleta += `, ${colonia}, ${municipio}, ${estado}. CP: ${cp}`;
    
    if (referencias) {
        direccionCompleta += `<br><strong>Referencias:</strong> ${referencias}`;
    }
    
    document.getElementById('texto-direccion-completa').innerHTML = direccionCompleta;
    document.getElementById('resumen-direccion').style.display = 'block';
    
    if (typeof speak === 'function') {
        speak(`Dirección confirmada: ${calle} ${numeroExt} en ${colonia}, ${municipio}`);
    }
}

function ocultarResumenDireccion() {
    document.getElementById('resumen-direccion').style.display = 'none';
}

function actualizarProgreso() {
    const steps = document.querySelectorAll('.progress-step');
    const estado = document.getElementById('estado').value;
    const municipio = document.getElementById('municipio').value;
    const colonia = document.getElementById('colonia').value;
    const calle = document.getElementById('calle').value;
    
    steps[0].classList.toggle('active', estado);
    steps[1].classList.toggle('active', municipio);
    steps[2].classList.toggle('active', colonia);
    steps[3].classList.toggle('active', calle);
    
    // Actualizar barra de progreso
    const progressFill = document.querySelector('.progress-bar-fill');
    const completedSteps = [estado, municipio, colonia, calle].filter(Boolean).length;
    const progress = (completedSteps / 4) * 100;
    progressFill.style.width = `${progress}%`;
}

function validarDireccionYPagar() {
    const estado = document.getElementById('estado').value;
    const municipio = document.getElementById('municipio').value;
    const colonia = document.getElementById('colonia').value;
    const calle = document.getElementById('calle').value;
    const numeroExt = document.getElementById('numero-exterior').value;
    const telefono = document.getElementById('telefono').value;
    
    // Validar productos en carrito
    if (document.querySelectorAll('.pedido-item').length === 0) {
        if (typeof speak === 'function') speak("Tu pedido está vacío. Por favor, añade algo antes de pagar.");
        return;
    }

    // Validar usuario logueado
    const usuarioLogueado = <?= $usuario_logueado ? 'true' : 'false' ?>;
    if (!usuarioLogueado) {
        if (typeof speak === 'function') speak("Por favor, inicia sesión para poder continuar con el pago.");
        setTimeout(() => { window.location.href = 'login.php'; }, 1000);
        return;
    }
    
    // Validar dirección completa
    if (!estado || !municipio || !colonia || !calle || !numeroExt) {
        if (typeof speak === 'function') speak("Por favor, completa todos los campos obligatorios de la dirección.");
        return;
    }

    // Validar teléfono
    const telefonoPattern = /^\d{10}$/;
    if (!telefonoPattern.test(telefono)) {
        if (typeof speak === 'function') speak("El número de teléfono debe tener exactamente diez dígitos.");
        return;
    }

    // Mostrar resumen final
    mostrarResumenDireccion();
    
    if (typeof speak === 'function') {
        speak("Dirección validada correctamente. Redirigiendo al pago...");
    }

    // Guardar dirección en sessionStorage para usarla en pago.php
    const direccionEntrega = {
        estado: estado,
        municipio: municipio,
        colonia: colonia,
        calle: calle,
        numeroExterior: numeroExt,
        numeroInterior: document.getElementById('numero-interior').value,
        referencias: document.getElementById('referencias').value,
        codigoPostal: document.getElementById('codigo-postal').value,
        telefono: telefono
    };
    
    sessionStorage.setItem('direccionEntrega', JSON.stringify(direccionEntrega));

    // Guardar carrito y redirigir
    setTimeout(() => {
        enviarEstadoCarrito();
        window.location.href = "pago.php";
    }, 2000);
}

// --- Función de lectura de voz ---
// --- Función de lectura de voz CORREGIDA ---
function leerDescripcion(elementId) {
    const elemento = document.getElementById(elementId);
    if (elemento && typeof speak === 'function') {
        // Cancelar cualquier habla previa
        if ('speechSynthesis' in window) {
            window.speechSynthesis.cancel();
        }
        
        // Obtener el texto a leer
        const texto = elemento.innerText || elemento.textContent;
        
        // Filtrar solo el texto relevante (eliminar "Leer" del botón si está incluido)
        const textoFiltrado = texto.replace(/Leer/g, '').trim();
        
        if (textoFiltrado) {
            speak(textoFiltrado);
        } else {
            console.warn("No hay texto para leer en el elemento:", elementId);
        }
    } else if (!elemento) {
        console.error("Elemento no encontrado:", elementId);
    } else {
        console.error("La función 'speak' no está definida.");
    }
}

// --- INICIALIZACIÓN ---
document.addEventListener('DOMContentLoaded', function() {
    // Asignar eventos de carrito
    asignarEventosBotonesCarrito();
    actualizarProgreso();
    
    // Event listeners para actualizar progreso en tiempo real
    document.getElementById('estado').addEventListener('change', actualizarProgreso);
    document.getElementById('municipio').addEventListener('change', actualizarProgreso);
    document.getElementById('colonia').addEventListener('change', actualizarProgreso);
    document.getElementById('calle').addEventListener('change', actualizarProgreso);
});
</script>

<script src="asistente.js"></script>
</body>
</html>