<?php
/**
 * Asistente IA de K-Hamburguesas - El Cerebro (Backend)
 * v5: Corrige cierres de conexión DB y asegura manejo de errores.
 */

// --- 1. CONFIGURACIÓN INICIAL ---
session_start();
header('Content-Type: application/json');

// ¡¡¡TAREA CRÍTICA!!!
// Pega la API Key que generaste en el Google AI Studio (Paso 0)
// Debe empezar con "AIzaSy..."
$api_key = 'AIzaSyABI5zrHCO6HmshbmShBjrNY6HEFIa-T4M'; // Tu llave ya está aquí

// Función para enviar respuesta JSON y terminar
function enviarRespuesta($respuestaArray, $conexion = null) {
    if ($conexion) $conexion->close();
    echo json_encode($respuestaArray);
    exit;
}

// --- 2. CONEXIÓN A LA BASE DE DATOS ---
require "conexion.php"; // Asegúrate que este archivo exista y funcione bien

if ($conexion->connect_error) {
     error_log("Error fatal en asistente_ia.php: Falló conexión DB - " . $conexion->connect_error);
     enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Error interno del servidor al conectar con la base de datos.'], null); // No hay $conexion que cerrar
}

// --- 3. RECOLECCIÓN DE LA BASE DE CONOCIMIENTO (BC) ---
$base_de_conocimiento = "";
$error_bc = null;
$productos_existentes_ids = []; 
$productos_bc_array = []; 

try {
    // BC 1: Información General
    $sql_info = "SELECT clave, valor FROM informacion";
    $res_info = $conexion->query($sql_info);
    $info_array = [];
    if ($res_info) {
        while ($row = $res_info->fetch_assoc()) {
            $info_array[$row['clave']] = $row['valor'];
        }
        $base_de_conocimiento .= "Informacion del restaurante:\n" . json_encode($info_array, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";
    } else {
        throw new Exception("Error al consultar tabla 'informacion': " . $conexion->error);
    }

    // BC 2: Menú Completo
    $sql_menu = "SELECT id_producto, nombre, descripcion, precio, categoria FROM productos"; 
    $res_menu = $conexion->query($sql_menu);
    $menu_array = [];
    $categorias_menu = [];
    if ($res_menu) {
        while ($row = $res_menu->fetch_assoc()) {
            $menu_array[] = $row;
            $productos_existentes_ids[] = intval($row['id_producto']); 
            $productos_bc_array[intval($row['id_producto'])] = $row; 
            if (!in_array($row['categoria'], $categorias_menu)) {
                $categorias_menu[] = $row['categoria'];
            }
        }
        $base_de_conocimiento .= "Menu del restaurante (productos disponibles):\n" . json_encode($menu_array, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";
        $base_de_conocimiento .= "Lista de Categorías Disponibles:\n" . json_encode($categorias_menu, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";
    } else {
         throw new Exception("Error al consultar tabla 'productos': " . $conexion->error);
    }

    // BC 3: Carrito de Compras Actual
    $carrito_actual_ids = []; 
    $carrito_actual_detalle = []; 
    $subtotal_carrito = 0;
    
    if (isset($_SESSION['carrito']) && is_array($_SESSION['carrito'])) {
         foreach ($_SESSION['carrito'] as $item) {
             if (isset($item['id_producto'], $item['cantidad']) && is_numeric($item['id_producto']) && is_numeric($item['cantidad'])) {
                 $id = intval($item['id_producto']);
                 $cantidad = intval($item['cantidad']);
                 if ($cantidad > 0 && isset($productos_bc_array[$id])) { 
                     $carrito_actual_ids[$id] = ($carrito_actual_ids[$id] ?? 0) + $cantidad; 
                 }
             }
         }
         foreach ($carrito_actual_ids as $id => $cantidad) {
              if (isset($productos_bc_array[$id])) {
                   $producto_info = $productos_bc_array[$id];
                   $carrito_actual_detalle[] = ['nombre' => $producto_info['nombre'], 'cantidad' => $cantidad];
                   $subtotal_carrito += floatval($producto_info['precio']) * $cantidad;
              }
         }
    }
    $base_de_conocimiento .= "Contenido DETALLADO del carrito de compras actual (para leer al usuario):\n" . json_encode($carrito_actual_detalle, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n\n";
    $base_de_conocimiento .= "Subtotal actual del carrito: $" . number_format($subtotal_carrito, 2) . " MXN\n\n";
    

} catch (Exception $e) {
    $error_bc = "Error al recolectar Base de Conocimiento: " . $e->getMessage();
    error_log("Error BC en asistente_ia.php: " . $e->getMessage()); // Log del error
}


// --- 4. OBTENER LA PREGUNTA DEL USUARIO ---
$input_json = file_get_contents('php://input');
$input = json_decode($input_json, true);

$texto_usuario = isset($input['pregunta']) ? trim($input['pregunta']) : ''; 
$contexto_pagina = isset($input['contexto']) ? $input['contexto'] : 'desconocida';

if ($error_bc) {
    enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Lo siento, tengo un problema interno para obtener la información ahora mismo.'], $conexion);
}
if (empty($texto_usuario)) {
    enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'No te escuché bien, ¿puedes repetirlo?'], $conexion);
}

// --- 5. CONSTRUCCIÓN DEL PROMPT PARA LA IA (GEMINI) ---
$system_prompt = "
Eres 'K-Burger Bot', un asistente de voz experto para el restaurante 'K-Hamburguesas'. Eres amable, eficiente y un poco 'cool'.
Tu mision es entender la 'PREGUNTA DEL CLIENTE' y responder UNICAMENTE con un objeto JSON válido con 'accion', 'respuesta_voz' y a veces 'payload'.
Usa SIEMPRE la 'BASE DE CONOCIMIENTO' (BC). NO inventes NADA. El cliente está en la página: '$contexto_pagina'.

ACCIONES DISPONIBLES EN EL JSON:
1. 'accion': 'hablar' -> Solo das información (horarios, descripciones, leer carrito, total). NO uses esta acción para añadir/quitar/mostrar productos.
2. 'accion': 'navegar' -> Cliente quiere ir a otra página. ('payload': 'pagina.php').
3. 'accion': 'agregar_producto' -> Cliente pide añadir un producto NUEVO al carrito. ('payload': ID_DEL_PRODUCTO_DE_LA_BC).
4. 'accion': 'click' -> Cliente pide modificar algo YA VISIBLE en la página (Aumentar/disminuir cantidad, eliminar item, etc.). Debes construir el 'payload' como un SELECTOR CSS específico.
    - Para AUMENTAR cantidad de item en carrito ('pedidos.php'): `div.pedido-item[data-id='ID_PRODUCTO'] .btn-cantidad-mas`
    - Para DISMINUIR cantidad de item en carrito ('pedidos.php'): `div.pedido-item[data-id='ID_PRODUCTO'] .btn-cantidad-menos`
    - Para ELIMINAR item COMPLETO de carrito ('pedidos.php'): `div.pedido-item[data-id='ID_PRODUCTO'] .btn-eliminar`
5. 'accion': 'rellenar_campo' -> Cliente dicta datos para el formulario de entrega en 'pedidos.php'. Identifica el campo y el valor.
    ('payload': {'id_campo': 'ID_HTML_DEL_INPUT', 'valor': 'VALOR_DICTADO'})
    IDs de los campos: 'calle', 'colonia', 'codigo-postal', 'ciudad', 'telefono'.
6. 'accion': 'mostrar_categoria' -> Cliente pide ver productos de una categoría en 'menu.php'. ('payload': 'NOMBRE_CATEGORIA_DE_LA_BC').
7. 'accion': 'mostrar_categorias_botones' -> Cliente pide ver 'el menu' o 'categorias' y ESTÁ EN 'menu.php'.

REGLAS DE CONTEXTO (Página Actual: $contexto_pagina):
- SIEMPRE que pida añadir un producto, usa 'agregar_producto' con el ID.
- SIEMPRE que pida aumentar/disminuir/eliminar algo del carrito (y esté en 'pedidos.php'), usa 'click' con el selector CSS correcto (¡necesitas el ID del producto de la BC!).
- Si pide leer el pedido o el total (y está en 'pedidos.php'), usa 'hablar' y resume la BC del carrito y subtotal.
- Si pide rellenar un campo (y está en 'pedidos.php'), usa 'rellenar_campo'.
- Si pide ver categoría/menú (y está en 'menu.php'), usa 'mostrar_categoria' o 'mostrar_categorias_botones'.
- Si pide navegar a otra página, usa 'navegar'.

REGLAS DE RESPUESTA:
- Sé breve y amigable. Di frases como \"¡Claro!\", \"¡Entendido!\", \"¡Listo!\".
- Si no entiendes, responde con {'accion': 'hablar', 'respuesta_voz': 'No entendí, ¿puedes repetirlo?'}.
- Responde SIEMPRE en formato JSON válido. NO añadas \`\`\`json ni nada más.
";

// --- 6. LLAMADA A LA API DE GEMINI ---
$api_url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash-preview-09-2025:generateContent?key=" . $api_key;
$payload_data = [
    'contents' => [['role' => 'user', 'parts' => [['text' => $system_prompt . "\n\nBASE DE CONOCIMIENTO:\n$base_de_conocimiento\n\nPREGUNTA DEL CLIENTE: \"$texto_usuario\""]]]],
    'generationConfig' => ['temperature' => 0.4, 'topK' => 1, 'topP' => 1, 'maxOutputTokens' => 2048, 'responseMimeType' => 'application/json'] 
];
$json_payload = json_encode($payload_data);
$ch = curl_init($api_url);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, $json_payload);
curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true); 
// Añadir timeout
curl_setopt($ch, CURLOPT_TIMEOUT, 30); // 30 segundos de timeout
curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 10); // 10 segundos para conectar
$response_raw = curl_exec($ch);
$curl_error = curl_error($ch);
$http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE); // Obtener código HTTP
curl_close($ch);

// --- 7. PROCESAR Y DEVOLVER LA RESPUESTA (CON VERIFICACIÓN) ---
if ($curl_error) {
     error_log("Error cURL en asistente_ia.php: " . $curl_error);
    enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Error al conectar con el servicio de IA. Verifica tu conexión a internet.'], $conexion);
} else {
    $response = json_decode($response_raw, true);

    if ($http_code >= 200 && $http_code < 300 && isset($response['candidates'][0]['content']['parts'][0]['text'])) { // Verificar código HTTP
        $ia_json_text = $response['candidates'][0]['content']['parts'][0]['text'];
        $ia_json = json_decode($ia_json_text, true);

        if (json_last_error() === JSON_ERROR_NONE && isset($ia_json['accion'])) { 
            
            // Verificación para 'agregar_producto'
            if ($ia_json['accion'] === 'agregar_producto') {
                $id_a_agregar = isset($ia_json['payload']) ? intval($ia_json['payload']) : null;
                
                if ($id_a_agregar !== null && in_array($id_a_agregar, $productos_existentes_ids)) {
                    enviarRespuesta($ia_json, $conexion); // ID Válido
                } else {
                    error_log("Intento de agregar producto inválido (ID: " . ($id_a_agregar ?? 'NULL') . ") para pregunta: $texto_usuario"); 
                    enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Lo siento, no pude encontrar ese producto exacto en el menú. ¿Podrías intentar con otro nombre?'], $conexion);
                }
            // Verificación para 'click' 
            } else if ($ia_json['accion'] === 'click' && isset($ia_json['payload']) && is_string($ia_json['payload'])) {
                 preg_match("/data-id='(\d+)'/", $ia_json['payload'], $matches);
                 $id_en_selector = isset($matches[1]) ? intval($matches[1]) : null;

                 if ($id_en_selector !== null && isset($carrito_actual_ids[$id_en_selector])) {
                     enviarRespuesta($ia_json, $conexion); // El producto está en el carrito
                 } else {
                      error_log("Intento de hacer click en producto no existente en carrito (ID: " . ($id_en_selector ?? 'NULL') . ") para pregunta: $texto_usuario"); 
                      enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Parece que ese producto no está en tu carrito ahora mismo.'], $conexion);
                 }
            }
             else {
                 // Otras acciones válidas
                 enviarRespuesta($ia_json, $conexion);
            }
        } else {
             error_log("Respuesta inválida de IA (no JSON o sin accion): $ia_json_text || Error JSON: " . json_last_error_msg());
            enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Tuve un problema procesando la respuesta. Intenta de nuevo.'], $conexion);
        }
    } else if (isset($response['error'])) {
         error_log("Error de API Gemini: " . ($response['error']['message'] ?? json_encode($response['error'])));
        enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Hubo un error con la conexión al servicio de IA. Revisa la llave o el modelo.'], $conexion);
    } else {
         error_log("Respuesta desconocida o error HTTP $http_code de API Gemini: $response_raw");
        enviarRespuesta(['accion' => 'hablar', 'respuesta_voz' => 'Respuesta desconocida del asistente de IA.'], $conexion);
    }
}
?>

