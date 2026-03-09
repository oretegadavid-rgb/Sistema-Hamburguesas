<?php
session_start();
require 'conexion.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($input['id_producto']) || !isset($input['modificaciones'])) {
        echo json_encode(['status' => 'error', 'message' => 'Datos incompletos']);
        exit;
    }

    $id_producto = intval($input['id_producto']);
    $modificaciones = $input['modificaciones'];
    $nombre = $input['nombre'] ?? 'Producto';

    // Obtener información del producto
    $stmt = $conexion->prepare("SELECT nombre, precio FROM productos WHERE id_producto = ?");
    $stmt->bind_param("i", $id_producto);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($producto = $resultado->fetch_assoc()) {
        $nombre_producto = $producto['nombre'];
        $precio_base = $producto['precio'];
        
        // Crear descripción de modificaciones para el carrito
        $descripcion_modificaciones = "";
        if (!empty($modificaciones)) {
            $mods_por_tipo = [];
            foreach ($modificaciones as $mod) {
                $tipo = $mod['tipo'];
                $valor = $mod['valor'];
                if (!isset($mods_por_tipo[$tipo])) {
                    $mods_por_tipo[$tipo] = [];
                }
                $mods_por_tipo[$tipo][] = $valor;
            }
            
            foreach ($mods_por_tipo as $tipo => $valores) {
                $descripcion_modificaciones .= ucfirst($tipo) . ": " . implode(", ", $valores) . ". ";
            }
        }

        // Añadir al carrito de sesión
        if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        $item_carrito = [
            'id_producto' => $id_producto,
            'nombre' => $nombre_producto,
            'precio' => $precio_base,
            'cantidad' => 1,
            'modificaciones' => $modificaciones,
            'descripcion_modificaciones' => $descripcion_modificaciones,
            'es_modificado' => true,
            'timestamp' => time() // Para hacer único cada item modificado
        ];

        $_SESSION['carrito'][] = $item_carrito;

        echo json_encode([
            'status' => 'ok', 
            'nombre' => $nombre_producto,
            'modificaciones' => $descripcion_modificaciones
        ]);
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Producto no encontrado']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
}
?>