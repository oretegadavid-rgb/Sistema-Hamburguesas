<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    echo "<h2 style='text-align:center;'>Debes iniciar sesión.</h2>";
    exit;
}

require "conexion.php";

// Cargar PHPMailer con Composer
require 'vendor/autoload.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Obtener correo del usuario desde la base de datos
$usuario = $_SESSION['usuario']; // Debe tener id_usuario en la sesión
$id_usuario = $usuario['id_usuario'];

$sql_usuario = "SELECT correo FROM usuarios WHERE id_usuario = $id_usuario LIMIT 1";
$res_usuario = $conexion->query($sql_usuario);
if ($res_usuario && $res_usuario->num_rows > 0) {
    $row_usuario = $res_usuario->fetch_assoc();
    $correo_usuario = $row_usuario['correo'];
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

// Enviar correo si se presionó el botón
if (isset($_POST['enviar_correo'])) {

    $mensaje = "<h2>🍔 Ticket de Compra 🍟</h2>";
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

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host = 'smtp.gmail.com';
        $mail->SMTPAuth = true;
        $mail->Username = 'TU_CORREO@gmail.com'; // reemplaza con tu correo
        $mail->Password = 'TU_CONTRASEÑA'; // reemplaza con tu contraseña o app password
        $mail->SMTPSecure = 'tls';
        $mail->Port = 587;

        $mail->setFrom('TU_CORREO@gmail.com', 'K-Hamburguesas');
        $mail->addAddress($correo_usuario);

        $mail->isHTML(true);
        $mail->Subject = 'Tu Ticket de Compra';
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
</style>
</head>
<body>
<h1>🍔 Ticket de Compra 🍟</h1>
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
</body>
</html>
