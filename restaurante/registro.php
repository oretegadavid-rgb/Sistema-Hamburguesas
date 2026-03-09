<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
require "conexion.php"; // tu archivo de conexión a la DB

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nombre = trim($_POST['nombre'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $contrasena = $_POST['password'] ?? '';
    $confirmar = $_POST['confirm-password'] ?? '';

    // Validar campos vacíos
    if (empty($nombre) || empty($email) || empty($contrasena) || empty($confirmar)) {
        echo "<script>alert('Por favor llena todos los campos.'); window.location.href='ingresar.html';</script>";
        exit;
    }

    // Validar contraseñas
    if ($contrasena !== $confirmar) {
        echo "<script>alert('Las contraseñas no coinciden.'); window.location.href='ingresar.html';</script>";
        exit;
    }

    // Verificar si el correo ya existe
    $sql_check = "SELECT id FROM usuarios WHERE email = ?";
    $stmt_check = $conexion->prepare($sql_check);
    if (!$stmt_check) {
        die("Error en la consulta: " . $conexion->error);
    }
    $stmt_check->bind_param("s", $email);
    $stmt_check->execute();
    $stmt_check->store_result();

    if ($stmt_check->num_rows > 0) {
        echo "<script>alert('El correo electrónico ya está registrado.'); window.location.href='ingresar.html';</script>";
        exit;
    }

    // Insertar usuario
    $hashed_password = password_hash($contrasena, PASSWORD_DEFAULT);
    $sql_insert = "INSERT INTO usuarios (nombre, email, contrasena) VALUES (?, ?, ?)";
    $stmt_insert = $conexion->prepare($sql_insert);
    if (!$stmt_insert) {
        die("Error en la inserción: " . $conexion->error);
    }
    $stmt_insert->bind_param("sss", $nombre, $email, $hashed_password);

    if ($stmt_insert->execute()) {
        echo "<script>alert('¡Registro exitoso! Ahora puedes iniciar sesión.'); window.location.href='registro.html';</script>";
    } else {
        die("Error al registrar: " . $stmt_insert->error);
    }

    $stmt_check->close();
    $stmt_insert->close();
}

$conexion->close();
?>
