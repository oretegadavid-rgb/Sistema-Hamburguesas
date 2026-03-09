<?php
session_start();
require "conexion.php"; // Conexión en la raíz

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        // Devuelve al login con un error
        header('Location: login.php?error=1');
        exit;
    }

    // 1. Buscar al usuario SOLO por email
    $sql = "SELECT id, nombre, email, contrasena, rol FROM usuarios WHERE email = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $usuario = $resultado->fetch_assoc();
        
        // 2. Verificar la contraseña
        if (password_verify($password, $usuario['contrasena'])) {
            // ¡Contraseña correcta! Ahora, verificar ROL.

            // 3. Guardar datos en la sesión
            $_SESSION['usuario_id'] = $usuario['id'];
            $_SESSION['usuario_rol'] = $usuario['rol'];
            
            // 4. Redirigir según el ROL
            if ($usuario['rol'] === 'admin') {
                // Es Admin -> Al panel de admin
                $_SESSION['usuario_nombre'] = $usuario['nombre']; // El panel de admin usa esta variable
                header('Location: admin/index.php');
                exit;
            } else {
                // Es Cliente -> A la página principal
                // Tu index.php espera que 'usuario' sea solo el nombre
                $_SESSION['usuario'] = $usuario['nombre']; 
                header('Location: index.php');
                exit;
            }
        }
    }
    
    // Si falló (email no existe O contraseña incorrecta)
    header('Location: login.php?error=2');
    exit;
}
?>