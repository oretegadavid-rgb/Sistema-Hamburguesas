<?php
session_start();

// Si la sesión no existe, o si el rol no es 'admin'
if (!isset($_SESSION['usuario_rol']) || $_SESSION['usuario_rol'] !== 'admin') {
    // Lo expulsamos al login
    header('../login.php');
    exit;
}

// Si pasa el filtro, incluimos la conexión para que esté disponible
require '../conexion.php';

// Guardamos el nombre para saludarlo
$admin_nombre = htmlspecialchars($_SESSION['usuario_nombre']);
?>