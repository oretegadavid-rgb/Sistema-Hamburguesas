<?php
session_start();
require "conexion.php";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        echo "<script>alert('Llena todos los campos.'); window.location.href='ingresar.html';</script>";
        exit;
    }

    $sql = "SELECT id, nombre, email, contrasena FROM usuarios WHERE email = ?";
    $stmt = $conexion->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();

    if ($resultado->num_rows === 1) {
        $usuario = $resultado->fetch_assoc();
        if (password_verify($password, $usuario['contrasena'])) {
            // Guardar datos completos en la sesión
            $_SESSION['usuario'] = [
                'id' => $usuario['id'],
                'nombre' => $usuario['nombre'],
                'email' => $usuario['email']
            ];
            echo "<script>window.location.href='ticket.php';</script>";
            exit;
        } else {
            echo "<script>alert('Contraseña incorrecta.'); window.location.href='ingresar.html';</script>";
        }
    } else {
        echo "<script>alert('Usuario no encontrado.'); window.location.href='ingresar.html';</script>";
    }
}
?>
