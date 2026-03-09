<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    echo "<h2 style='text-align:center;'>Debes iniciar sesión.</h2>";
    exit;
}

require "conexion.php";

// PHPMailer manual
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

// --- INICIO DE CÓDIGO AGREGADO (QR) ---
// 1. Incluimos la librería de QR que descargamos
require 'phpqrcode/qrlib.php'; 
// --- FIN DE CÓDIGO AGREGADO (QR) ---

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Determinar si $_SESSION['usuario'] es un arreglo o un string
// En tu tabla, el campo de correo se llama 'email'
if (is_array($_SESSION['usuario']) && isset($_SESSION['usuario']['id'])) {
    $id_usuario = $_SESSION['usuario']['id'];
    $sql_usuario = "SELECT email FROM usuarios WHERE id = $id_usuario LIMIT 1";
} else {
    // Suponemos que la sesión contiene el nombre del usuario
    $nombre_usuario = $_SESSION['usuario'];
    $sql_usuario = "SELECT id, email FROM usuarios WHERE nombre = '$nombre_usuario' LIMIT 1";
}

$res_usuario = $conexion->query($sql_usuario);
if ($res_usuario && $res_usuario->num_rows > 0) {
    $row_usuario = $res_usuario->fetch_assoc();
    $correo_usuario = $row_usuario['email'];
} else {
    echo "<h2>No se pudo obtener el correo del usuario.</h2>";
    exit;
}

// Carrito seguro
$carrito_valido = [];
if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
    foreach ($_SESSION['carrito'] as $item) {
        if (is_array($item) && isset($item['id_producto'], $item['cantidad'])) {
            $carrito_valido[] = $item;
        }
    }
}

if (empty($carrito_valido)) {
    echo "<h2 style='text-align:center;'>No hay productos en tu ticket.</h2>";
    exit;
}

// Primero, obtenemos el ID del usuario que ya se consultó previamente
if (isset($row_usuario['id'])) {
    $id_usuario = $row_usuario['id'];

    // --- INICIO DE CÓDIGO AGREGADO (ID de Grupo) ---
    // 2. Creamos un ID único para AGRUPAR este pedido.
    //    Este ID se guardará en cada producto del historial.
    
    // MODIFICACIÓN: Usar el ID de grupo de la sesión si existe, sino crear uno nuevo
    if (isset($_SESSION['id_grupo_pedido'])) {
        $id_grupo_pedido = $_SESSION['id_grupo_pedido'];
        // Limpiar la sesión para evitar reutilización
        unset($_SESSION['id_grupo_pedido']);
    } else {
        $id_grupo_pedido = uniqid('kh_'); // 'kh' de K-Hamburguesas
    }
    // --- FIN DE CÓDIGO AGREGADO (ID de Grupo) ---

    // --- NUEVO: RECUPERAR DIRECCIÓN DE LA BASE DE DATOS ---
    $direccionEntrega = null;
    $nombreTitular = 'No especificado';
    $fechaPago = date('Y-m-d H:i:s');

    // Recuperar información del pedido y dirección usando el ID de grupo
    $sql_pedido = "SELECT p.*, d.* 
                   FROM pedidos p 
                   JOIN direcciones_entrega d ON p.id_direccion = d.id_direccion 
                   WHERE p.id_grupo_pedido = '$id_grupo_pedido'";
    $result_pedido = $conexion->query($sql_pedido);
    
    if ($result_pedido && $result_pedido->num_rows > 0) {
        $pedido_completo = $result_pedido->fetch_assoc();
        $direccionEntrega = [
            'estado' => $pedido_completo['estado'],
            'municipio' => $pedido_completo['municipio'],
            'colonia' => $pedido_completo['colonia'],
            'calle' => $pedido_completo['calle'],
            'numeroExterior' => $pedido_completo['numero_exterior'],
            'numeroInterior' => $pedido_completo['numero_interior'],
            'codigoPostal' => $pedido_completo['codigo_postal'],
            'telefono' => $pedido_completo['telefono'],
            'referencias' => $pedido_completo['referencias']
        ];
        $nombreTitular = $pedido_completo['nombre_titular'];
        $fechaPago = $pedido_completo['fecha_pago'];
    }
    // --- FIN NUEVO ---

    // Preparamos la consulta para insertar en el historial
    $stmt_historial = $conexion->prepare(
        "INSERT INTO pedidos_historial (id_usuario, id_producto, cantidad, id_grupo_pedido) VALUES (?, ?, ?, ?)"
    );

    // Recorremos el carrito VALIDADO y guardamos cada producto
    foreach ($carrito_valido as $item) {
        $id_producto = $item['id_producto'];
        $cantidad = $item['cantidad'];
        // Agregamos el ID de grupo a la consulta
        $stmt_historial->bind_param("iiis", $id_usuario, $id_producto, $cantidad, $id_grupo_pedido);
        $stmt_historial->execute();
    }
    $stmt_historial->close();
}

// IMPORTANTE: Después de guardar el historial, limpiamos el carrito.
// Esto evita que se vuelva a guardar el mismo pedido si el usuario recarga la página del ticket.
$_SESSION['carrito'] = [];

// Traer detalles de productos
$ids = implode(",", array_column($carrito_valido, 'id_producto'));
$sql = "SELECT * FROM productos WHERE id_producto IN ($ids)";
$resultado = $conexion->query($sql);
$productos = [];
if ($resultado && $resultado->num_rows > 0) {
    while ($row = $resultado->fetch_assoc()) {
        foreach ($carrito_valido as $item) {
            if ($item['id_producto'] == $row['id_producto']) {
                $row['cantidad'] = $item['cantidad'];
                break;
            }
        }
        $productos[] = $row;
    }
}
$conexion->close();

$total = 0;
foreach ($productos as $p) $total += $p['precio']*$p['cantidad'];

// --- INICIO DE CÓDIGO AGREGADO (Generación de QR) ---
// 3. Usamos el ID de grupo para generar el QR
$directorio_qr = 'qrcodes/';
if (!file_exists($directorio_qr)) {
    mkdir($directorio_qr, 0777, true);
}

// 4. Nombre del archivo (único)
$nombre_archivo_qr = $directorio_qr . $id_grupo_pedido . '.png';

// 5. Contenido del QR (la URL de verificación)
//    Usa la detección automática de HOST (IP)
$host = $_SERVER['HTTP_HOST'];
$url_verificacion = "http://$host/RESTAURANTE/verificar_pedido.php?id=" . $id_grupo_pedido;

// 6. Generamos el QR
QRcode::png($url_verificacion, $nombre_archivo_qr, 'L', 10, 2);
// --- FIN DE CÓDIGO AGREGADO (Generación de QR) ---

// Enviar correo si se presionó el botón
if (isset($_POST['enviar_correo'])) {

    $mensaje = "<h2>🍔 Ticket de Compra 🍟</h2>";
    
    // --- NUEVO: AGREGAR INFORMACIÓN DE DIRECCIÓN AL CORREO ---
    if ($direccionEntrega) {
        $mensaje .= "<h3>📦 Dirección de Entrega</h3>";
        $mensaje .= "<p><strong>Estado:</strong> " . htmlspecialchars($direccionEntrega['estado']) . "</p>";
        $mensaje .= "<p><strong>Municipio:</strong> " . htmlspecialchars($direccionEntrega['municipio']) . "</p>";
        $mensaje .= "<p><strong>Colonia:</strong> " . htmlspecialchars($direccionEntrega['colonia']) . "</p>";
        $mensaje .= "<p><strong>Dirección:</strong> " . htmlspecialchars($direccionEntrega['calle']) . " " . htmlspecialchars($direccionEntrega['numeroExterior']);
        if (!empty($direccionEntrega['numeroInterior'])) {
            $mensaje .= " Int. " . htmlspecialchars($direccionEntrega['numeroInterior']);
        }
        $mensaje .= "</p>";
        $mensaje .= "<p><strong>C.P.:</strong> " . htmlspecialchars($direccionEntrega['codigoPostal']) . "</p>";
        $mensaje .= "<p><strong>Teléfono:</strong> " . htmlspecialchars($direccionEntrega['telefono']) . "</p>";
        if (!empty($direccionEntrega['referencias'])) {
            $mensaje .= "<p><strong>Referencias:</strong> " . htmlspecialchars($direccionEntrega['referencias']) . "</p>";
        }
        $mensaje .= "<hr>";
    }
    // --- FIN NUEVO ---
    
    $mensaje .= "<table border='1' cellpadding='5' cellspacing='0'>";
    $mensaje .= "<tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th></tr>";
    foreach ($productos as $p) {
        $subtotal = $p['precio']*$p['cantidad'];
        $mensaje .= "<tr>
            <td>".htmlspecialchars($p['nombre'])."</td>
            <td>$".number_format($p['precio'],2)."</td>
            <td>".$p['cantidad']."</td>
            <td>$".number_format($subtotal,2)."</td>
        </tr>";
    }
    $mensaje .= "<tr><td colspan='3'><strong>TOTAL</strong></td><td><strong>$".number_format($total,2)."</strong></td></tr>";
    $mensaje .= "</table>";
    
    // --- NUEVO: AGREGAR INFO DEL PEDIDO AL CORREO ---
    $mensaje .= "<p><strong>ID de Pedido:</strong> " . htmlspecialchars($id_grupo_pedido) . "</p>";
    $mensaje .= "<p><strong>Fecha:</strong> " . htmlspecialchars($fechaPago) . "</p>";
    $mensaje .= "<p><strong>Titular:</strong> " . htmlspecialchars($nombreTitular) . "</p>";
    // --- FIN NUEVO ---

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'oretegadavid@gmail.com'; // reemplaza con tu correo
        $mail->Password = 'jmzcpqkbzooxzyen'; // reemplaza con tu App Password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('TU_CORREO@gmail.com', 'K-Hamburguesas');
        $mail->addAddress($correo_usuario);

        $mail->isHTML(true);
        $mail->Subject = 'Tu Ticket de Compra - K-Hamburguesas';
        $mail->Body = $mensaje;

        $mail->send();
        echo "<h2 style='text-align:center;color:green;'>Correo enviado correctamente a $correo_usuario</h2>";
    } catch (Exception $e) {
        echo "<h2 style='text-align:center;color:red;'>Error al enviar el correo: {$mail->ErrorInfo}</h2>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Ticket de Compra</title>
<style>
body { 
    font-family: Arial; 
    margin: 30px; 
    background: url('Imagenes/bueno.png') no-repeat center center fixed; 
    background-size: cover; 
}
h1 { 
    text-align:center; 
    color:#333; 
    background:#ffb847; 
    padding:10px; 
    border-radius:10px; 
}
table { 
    width:80%; 
    margin:auto; 
    border-collapse:collapse; 
    background:#fff; 
}
th,td { 
    border:1px solid #ccc; 
    padding:10px; 
    text-align:center; 
}
th { 
    background:#ffb847; 
    color:#fff; 
}
.total { 
    font-weight:bold; 
    background:#eee; 
}
.acciones { 
    text-align:center; 
    margin-top:20px; 
}
button { 
    background:#ffb847; 
    border:none; 
    padding:10px 20px; 
    margin:5px; 
    border-radius:8px; 
    cursor:pointer; 
    font-size:16px; 
}
button:hover { 
    background:#e09e30; 
    color:#fff; 
}
.salir {
    position: fixed;
    top: 20px;
    right: 30px;
    font-size: 22px;
    text-decoration: none;
    color: #ffb847;
    background: #333;
    padding: 8px 12px;
    border-radius: 50%;
}
.salir:hover {
    background: #e09e30;
    color: #fff;
}

/* --- INICIO DE ESTILOS CSS AGREGADOS (QR) --- */
.qr-container {
    width: 80%;
    max-width: 450px;
    margin: 30px auto;
    padding: 20px;
    background: #fff;
    border: 2px dashed #ffb847;
    border-radius: 10px;
    text-align: center;
}
.qr-container h2 {
    margin-top: 0;
    color: #333;
}
.qr-container img {
    max-width: 80%;
    height: auto;
    border: 5px solid #eee;
}

/* --- NUEVO: ESTILOS PARA LA SECCIÓN DE DIRECCIÓN --- */
.direccion-container {
    width: 80%;
    max-width: 500px;
    margin: 20px auto;
    padding: 20px;
    background: #fff;
    border: 2px solid #ffb847;
    border-radius: 10px;
    text-align: left;
}
.direccion-container h2 {
    color: #ffb847;
    margin-top: 0;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 10px;
}
.info-direccion {
    display: grid;
    gap: 8px;
}
.linea-direccion {
    display: flex;
    justify-content: space-between;
    padding: 5px 0;
    border-bottom: 1px solid #f0f0f0;
}
.linea-direccion:last-child {
    border-bottom: none;
}
.etiqueta {
    font-weight: bold;
    color: #555;
}
.valor {
    color: #333;
    text-align: right;
}
/* --- FIN NUEVO --- */

</style>
</head>
<body>

<!-- Icono de salir -->
<a href="index.php" class="salir" title="Salir">🚪</a>

<h1>🍔 Ticket de Compra 🍟</h1>

<!-- --- NUEVO: SECCIÓN DE DIRECCIÓN DE ENTREGA --- -->
<?php if ($direccionEntrega): ?>
<div class="direccion-container">
    <h2>📦 Dirección de Entrega</h2>
    <div class="info-direccion">
        <div class="linea-direccion">
            <span class="etiqueta">Estado:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['estado']) ?></span>
        </div>
        <div class="linea-direccion">
            <span class="etiqueta">Municipio:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['municipio']) ?></span>
        </div>
        <div class="linea-direccion">
            <span class="etiqueta">Colonia:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['colonia']) ?></span>
        </div>
        <div class="linea-direccion">
            <span class="etiqueta">Calle:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['calle']) ?> <?= htmlspecialchars($direccionEntrega['numeroExterior']) ?></span>
        </div>
        <?php if (!empty($direccionEntrega['numeroInterior'])): ?>
        <div class="linea-direccion">
            <span class="etiqueta">Número Interior:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['numeroInterior']) ?></span>
        </div>
        <?php endif; ?>
        <div class="linea-direccion">
            <span class="etiqueta">Código Postal:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['codigoPostal']) ?></span>
        </div>
        <div class="linea-direccion">
            <span class="etiqueta">Teléfono:</span>
            <span class="valor"><?= htmlspecialchars($direccionEntrega['telefono']) ?></span>
        </div>
        <?php if (!empty($direccionEntrega['referencias'])): ?>
        <div class="linea-direccion">
            <span class="etiqueta">Referencias:</span>
            <span class="valor" style="font-size: 0.9em;"><?= htmlspecialchars($direccionEntrega['referencias']) ?></span>
        </div>
        <?php endif; ?>
        <div class="linea-direccion">
            <span class="etiqueta">Titular:</span>
            <span class="valor"><?= htmlspecialchars($nombreTitular) ?></span>
        </div>
        <div class="linea-direccion">
            <span class="etiqueta">Fecha:</span>
            <span class="valor"><?= htmlspecialchars($fechaPago) ?></span>
        </div>
    </div>
</div>
<?php else: ?>
<div class="direccion-container" style="background: #fff8e1; border-color: #ffb847;">
    <h2>⚠️ Información de Entrega</h2>
    <p>No se encontró información de dirección de entrega.</p>
    <p>Si solicitaste entrega a domicilio, contacta con soporte.</p>
</div>
<?php endif; ?>
<!-- --- FIN NUEVO --- -->

<table>
<tr><th>Producto</th><th>Precio</th><th>Cantidad</th><th>Subtotal</th></tr>
<?php foreach($productos as $p): ?>
<tr>
<td><?= htmlspecialchars($p['nombre']) ?></td>
<td>$<?= number_format($p['precio'],2) ?></td>
<td><?= $p['cantidad'] ?></td>
<td>$<?= number_format($p['precio']*$p['cantidad'],2) ?></td>
</tr>
<?php endforeach; ?>
<tr><td colspan="3" class="total">TOTAL</td><td class="total">$<?= number_format($total,2) ?></td></tr>
</table>

<div class="acciones">
<button onclick="window.print()">🖨 Imprimir Ticket</button>
<form method="post" style="display:inline;">
    <button type="submit" name="enviar_correo">📧 Enviar por Correo</button>
</form>
</div>

<!-- --- INICIO DE HTML AGREGADO (QR) --- -->
<div class="qr-container">
    <h2>Tu Acceso VIP </h2>
    <p>Presenta este código en el mostrador para recoger tu pedido.</p>
    <img src="<?php echo htmlspecialchars($nombre_archivo_qr); ?>" alt="Código QR del pedido">
    <p>ID de Pedido: <?php echo htmlspecialchars($id_grupo_pedido); ?></p>
</div>
<!-- --- FIN DE HTML AGREGADO (QR) --- -->

</body>
</html>