<?php
session_start();
header('Content-Type: application/json');

// --- CONEXIÓN A BD PARA GUARDAR DIRECCIÓN ---
require "conexion.php";

$input = json_decode(file_get_contents('php://input'), true);

// --- GUARDAR EN BASE DE DATOS ---
if (isset($input['direccion_entrega'])) {
    
    // Primero necesitamos el ID del usuario
    $nombre_usuario = $_SESSION['usuario'];
    $sql_usuario = "SELECT id FROM usuarios WHERE nombre = '$nombre_usuario' LIMIT 1";
    $res_usuario = $conexion->query($sql_usuario);
    
    if ($res_usuario && $res_usuario->num_rows > 0) {
        $row_usuario = $res_usuario->fetch_assoc();
        $id_usuario = $row_usuario['id'];
        $direccion = $input['direccion_entrega'];
        
        // 1. Guardar dirección en la nueva tabla
        $stmt_dir = $conexion->prepare(
            "INSERT INTO direcciones_entrega (id_usuario, estado, municipio, colonia, calle, numero_exterior, numero_interior, codigo_postal, telefono, referencias) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $numeroInterior = $direccion['numeroInterior'] ?? '';
        $referencias = $direccion['referencias'] ?? '';
        $stmt_dir->bind_param("isssssssss", $id_usuario, $direccion['estado'], $direccion['municipio'], $direccion['colonia'], $direccion['calle'], $direccion['numeroExterior'], $numeroInterior, $direccion['codigoPostal'], $direccion['telefono'], $referencias);
        $stmt_dir->execute();
        $id_direccion = $conexion->insert_id;
        
        // 2. Generar ID de grupo para el pedido
        $id_grupo_pedido = uniqid('kh_');
        
        // 3. Guardar en sesión el ID de grupo para usarlo en ticket.php
        $_SESSION['id_grupo_pedido'] = $id_grupo_pedido;
        
        // 4. Guardar pedido completo (si tienes la tabla pedidos)
        // Si no tienes la tabla pedidos aún, puedes saltarte este paso
        $total = $input['amount'] / 100; // Convertir a pesos
        $fecha_pago = date('Y-m-d H:i:s');
        $nombre_titular = $input['nombre_titular'] ?? '';
        
        $stmt_pedido = $conexion->prepare(
            "INSERT INTO pedidos (id_grupo_pedido, id_usuario, id_direccion, total, nombre_titular, fecha_pago, status) 
             VALUES (?, ?, ?, ?, ?, ?, 'confirmado')"
        );
        $stmt_pedido->bind_param("siidss", $id_grupo_pedido, $id_usuario, $id_direccion, $total, $nombre_titular, $fecha_pago);
        $stmt_pedido->execute();
        
        $stmt_dir->close();
        if (isset($stmt_pedido)) $stmt_pedido->close();
    }
    $conexion->close();
}

// --- MANTENER EL BYPASS ---
echo json_encode([
    'status' => 'succeeded',
    'client_secret' => 'pi_bypass_temporal_12345'
]);
exit;
// --- FIN DEL BYPASS ---

// El código original de Stripe (ya no se ejecutará gracias a 'exit;')
require 'vendor/autoload.php';

\Stripe\Stripe::setApiKey('sk_test_51QDaQuC0VYH90e3BNdBwmEzU6swRggXm2fYeltVz2dnDOyyTGDExGycezPJaV7tLxjQzi61SueQxsOUcfzXiphDL00agjIhFgq');

$input = json_decode(file_get_contents('php://input'), true);

try {
    $paymentIntent = \Stripe\PaymentIntent::create([
        'amount' => $input['amount'],
        'currency' => 'mxn',
        'payment_method' => $input['payment_method_id'],
        'automatic_payment_methods' => [
            'enabled' => true,
            'allow_redirects' => 'never'
        ],
        'confirm' => true
    ]);

    echo json_encode([
        'status' => $paymentIntent->status,
        'client_secret' => $paymentIntent->client_secret
    ]);

} catch (\Exception $e) {
    echo json_encode(['error' => $e->getMessage()]);
}