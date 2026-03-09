<?php
// ¡Seguridad!
require 'auth_guard.php';

// --- LÓGICA DE PROCESAMIENTO (POST) ---
// Verificamos si el formulario fue enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Recoger datos del formulario
    $id_producto = (int) ($_POST['id_producto'] ?? 0);
    $nombre = trim($_POST['nombre'] ?? '');
    $descripcion = trim($_POST['descripcion'] ?? '');
    $precio = (float) ($_POST['precio'] ?? 0);
    $categoria = trim($_POST['categoria'] ?? 'General');
    $imagen_url = trim($_POST['imagen_url'] ?? 'Imagenes/default.jpg');

    // 2. Validación simple
    if (empty($nombre) || $precio <= 0 || $id_producto <= 0) {
        $error = "Faltan datos (ID, Nombre o Precio) para actualizar.";
        // ¡Importante! Necesitamos volver a cargar los datos del producto aunque haya error
        // Para que el formulario no aparezca vacío.
        $id_a_cargar = $id_producto;
    } else {
        // 3. Preparar la consulta SQL (UPDATE)
        $sql = "UPDATE productos SET nombre = ?, descripcion = ?, precio = ?, imagen_url = ?, categoria = ? 
                WHERE id_producto = ?";
        
        $stmt = $conexion->prepare($sql);
        
        // s = string, d = double, i = integer
        $stmt->bind_param("ssdssi", $nombre, $descripcion, $precio, $imagen_url, $categoria, $id_producto);
        
        // 4. Ejecutar y redirigir
        if ($stmt->execute()) {
            // Éxito: Redirigir de vuelta a la lista de productos
            header("Location: gestionar_productos.php");
            exit;
        } else {
            // Error
            $error = "Error al actualizar el producto: " . $stmt->error;
            $id_a_cargar = $id_producto;
        }
    }
} else {
    // --- LÓGICA DE CARGA (GET) ---
    // Si no es POST, es GET. Debemos cargar el producto.
    $id_a_cargar = (int) ($_GET['id'] ?? 0);
    
    if ($id_a_cargar <= 0) {
        // Si no hay ID, no hay nada que editar.
        header("Location: gestionar_productos.php");
        exit;
    }
}

// --- LÓGICA DE BÚSQUEDA (Común para GET y para POST con error) ---
// Cargamos los datos del producto para mostrar en el formulario
$sql_select = "SELECT id_producto, nombre, descripcion, precio, imagen_url, categoria FROM productos WHERE id_producto = ?";
$stmt_select = $conexion->prepare($sql_select);
$stmt_select->bind_param("i", $id_a_cargar);
$stmt_select->execute();
$resultado = $stmt_select->get_result();
$producto = $resultado->fetch_assoc();

if (!$producto) {
    // Si el ID no existe en la BD, lo mandamos a la lista
    header("Location: gestionar_productos.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Editar Producto</title>
    <style>
        /* LOS MISMOS ESTILOS que en crear_producto.php */
        body { font-family: Arial, sans-serif; margin: 0; }
        .sidebar { width: 250px; background: #333; color: white; position: fixed; height: 100%; padding-top: 20px; }
        .sidebar h2 { text-align: center; }
        .sidebar a { display: block; padding: 15px 20px; color: white; text-decoration: none; }
        .sidebar a:hover { background: #555; }
        .sidebar a.active { background: #007bff; }
        .content { margin-left: 250px; padding: 2rem; }
        .content h1 { border-bottom: 2px solid #f4f4f4; padding-bottom: 10px; }
        .form-container { background: #f9f9f9; padding: 2rem; border-radius: 8px; max-width: 700px; }
        .form-container .form-group { margin-bottom: 1.5rem; }
        .form-container label { display: block; margin-bottom: 0.5rem; font-weight: bold; }
        .form-container input[type="text"],
        .form-container input[type="number"],
        .form-container textarea { width: 100%; padding: 0.8rem; border: 1px solid #ddd; border-radius: 4px; box-sizing: border-box; }
        .form-container textarea { height: 120px; resize: vertical; }
        .btn-guardar { background: #28a745; color: white; padding: 12px 20px; border: none; border-radius: 5px; cursor: pointer; font-size: 1rem; }
        .btn-guardar:hover { background: #218838; }
        .btn-cancelar { display: inline-block; background: #6c757d; color: white; padding: 12px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px; }
        .btn-cancelar:hover { background: #5a6268; }
        .error-msg { color: red; background: #ffe0e0; padding: 1rem; border: 1px solid red; border-radius: 4px; margin-bottom: 1rem; }
    </style>
</head>
<body>

    <div class="sidebar">
        <h2>Admin K-Hamburguesas.</h2>
        <a href="index.php">Inicio</a>
        <a href="gestionar_productos.php" class="active">Gestionar Productos</a>
        <a href="gestionar_pedidos.php">Ver Pedidos</a>
        <a href="logout.php">Cerrar Sesión</a>
    </div>

    <div class="content">
        <h1>Editar Producto (ID: <?php echo $producto['id_producto']; ?>)</h1>

        <?php if (isset($error)): ?>
            <div class="error-msg"><?php echo $error; ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form action="editar_producto.php" method="POST">
                <input type="hidden" name="id_producto" value="<?php echo $producto['id_producto']; ?>">
                
                <div class="form-group">
                    <label for="nombre">Nombre del Producto:</label>
                    <input type="text" id="nombre" name="nombre" value="<?php echo htmlspecialchars($producto['nombre']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label for="descripcion">Descripción:</label>
                    <textarea id="descripcion" name="descripcion"><?php echo htmlspecialchars($producto['descripcion']); ?></textarea>
                </div>
                
                <div class="form-group">
                    <label for="precio">Precio:</label>
                    <input type="number" id="precio" name="precio" value="<?php echo $producto['precio']; ?>" step="0.01" min="0" required>
                </div>
                
                <div class="form-group">
                    <label for="categoria">Categoría:</label>
                    <input type="text" id="categoria" name="categoria" value="<?php echo htmlspecialchars($producto['categoria']); ?>">
                </div>
                
                <div class="form-group">
                    <label for="imagen_url">URL de la Imagen:</label>
                    <input type="text" id="imagen_url" name="imagen_url" value="<?php echo htmlspecialchars($producto['imagen_url']); ?>">
                </div>
                
                <button type="submit" class="btn-guardar">Actualizar Producto</button>
                <a href="gestionar_productos.php" class="btn-cancelar">Cancelar</a>
            </form>
        </div>
    </div>

</body>
</html>