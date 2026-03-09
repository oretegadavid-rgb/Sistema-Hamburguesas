<?php
session_start();

// Conexión a la base de datos
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "restaurante";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {

    if (!isset($_POST['email']) || !isset($_POST['password'])) {
        die("Por favor completa todos los campos del formulario.");
    }

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Preparar consulta solo por email
    $stmt = $conn->prepare("SELECT * FROM usuarios WHERE email = ?");
    if (!$stmt) {
        die("Error en la preparación de la consulta: " . $conn->error);
    }

    $stmt->bind_param("s", $email);
    $stmt->execute();

    $resultado = $stmt->get_result();

    if ($resultado && $resultado->num_rows > 0) {
        $usuario = $resultado->fetch_assoc();
        
        // Verificar contraseña cifrada
        if (password_verify($password, $usuario['contrasena'])) {
            $_SESSION['usuario'] = $usuario['nombre'];
            header("Location: index.php");
            exit();
        } else {
            echo "<p style='color:red;'>Email o contraseña incorrectos</p>";
        }

    } else {
        echo "<p style='color:red;'>Email o contraseña incorrectos</p>";
    }

    $stmt->close();
}

$conn->close();
?>
