<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta http-equiv="X-UA-Compatible" content="IE=edge">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Iniciar Sesión - K-Hamburguesas</title>
<link rel="stylesheet" href="normalize.css">
<link rel="stylesheet" href="index.css">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

<style>
/* Reset y estilos generales */
html, body {
    height: 100%;
    margin: 0;
    padding: 0;
    font-family: 'Poppins', sans-serif;
}
body {
    background-image: url('Imagenes/bueno.png');
    background-size: cover;
    background-position: center;
    background-attachment: fixed;
    background-repeat: no-repeat;
    display: flex;
    flex-direction: column;
}

/* Contenedor principal */
.contenedor {
    background-color: transparent;
    width: 100%;
}

/* Header */
.header {
    display: flex;
    justify-content: flex-start; /* Logo a la izquierda */
    align-items: center;
    padding: 2rem 5%;
    width: 100%;
    box-sizing: border-box;
    background-color: transparent;
}
.logo {
    margin-right: auto; /* Empuja otros elementos hacia la derecha */
}
.logo p {
    font-size: 2.2rem;
    color: #fff;
    margin: 0;
}
.logo p span {
    font-size: 1.8rem;
    color: orange;
}
.hamburguesa {
    display: none;
}
@media (max-width: 768px) {
    .hamburguesa {
        display: block;
    }
}

/* Navegación */
.navegacion {
    display: flex;
    align-items: center;
    list-style: none;
    padding: 0;
    margin: 0;
}
.navegacion li a {
    font-size: 1.1rem;
    position: relative;
    text-decoration: none;
    color: #fff;
    transition: transform 0.2s ease-in-out;
    padding: 0 10px;
}
.navegacion a::after {
    content: '';
    position: absolute;
    width: 0;
    height: 2px;
    bottom: -5px;
    left: 0;
    background-color: #ffb847;
    transition: width 0.3s ease;
}
.navegacion a:hover {
    transform: scale(0.95);
}
.navegacion a:hover::after {
    width: 100%;
}

/* Botones de navegación */
.btn-nav {
    background-color: orange;
    color: #fff;
    padding: 10px 20px;
    border-radius: 8px;
    text-decoration: none;
    font-weight: bold;
    transition: background-color 0.3s ease;
}
.btn-nav:hover {
    background-color: #ff9900;
}

/* Main y formulario */
main {
    display: flex;
    flex-direction: column;
    justify-content: center;
    align-items: center;
    flex-grow: 1;
    width: 100%;
    padding: 4rem 2rem;
}
.form-card {
    background-color: #fff;
    padding: 3rem 2rem;
    border-radius: 15px;
    box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
    text-align: center;
    width: 100%;
    max-width: 450px;
    margin: 0 auto;
}
.form-card h2 {
    font-size: 2.5rem;
    color: #ffb847;
    margin-bottom: 2rem;
}
.campo-form {
    display: flex;
    flex-direction: column;
    margin-bottom: 1.5rem;
    text-align: left;
}
.campo-form label {
    font-size: 1rem;
    color: #555;
    margin-bottom: 0.5rem;
    font-weight: 600;
}
.campo-form input {
    padding: 0.9rem;
    border: 1px solid #ccc;
    border-radius: 8px;
    font-size: 1rem;
    width: 100%;
    box-sizing: border-box;
}
.campo-form input:focus {
    outline: none;
    border-color: #ffb847;
    box-shadow: 0 0 5px rgba(255, 184, 71, 0.5);
}
.form-card button {
    background-color: #ffb847;
    color: #fff;
    padding: 1rem;
    border: none;
    border-radius: 8px;
    font-size: 1.2rem;
    cursor: pointer;
    width: 100%;
    font-weight: bold;
    transition: background-color 0.3s ease, transform 0.2s ease;
    margin-top: 1rem;
}
.form-card button:hover {
    background-color: #ff9900;
    transform: scale(0.98);
}

/* Toggle de registro */
.form-toggle {
    margin-top: 1.5rem;
    font-size: 1rem;
}
.form-toggle p {
    margin: 0;
    color: #666;
}
.form-toggle a {
    color: #ffb847;
    text-decoration: none;
    font-weight: bold;
    transition: color 0.3s ease;
}
.form-toggle a:hover {
    color: #ff9900;
}
</style>
</head>
<body>
<div class="contenedor">
    <header class="header">
        <div class="logo">
            <p>K<span>- Hamburguesas</span></p>
        </div>
        <div class="hamburguesa">
            <img src="Imagenes/menu.png" alt="Menu hamburguesa">
        </div>
    </header>

    <main>
        <div class="form-card">
            <?php
$error_msg = '';
if (isset($_GET['error'])) {
    if ($_GET['error'] == '1') {
        $error_msg = 'Por favor, llena todos los campos.';
    } else if ($_GET['error'] == '2') {
        $error_msg = 'Email o contraseña incorrectos.';
    }
}
?>

<?php if ($error_msg): ?>
    <p style="color: red; background: #ffe0e0; padding: 10px; border-radius: 5px; text-align: center; font-weight: bold;">
        <?php echo $error_msg; ?>
    </p>
<?php endif; ?>
            <h2>Iniciar Sesión</h2>
            <form action="procesar_login.php" method="POST">
                <div class="campo-form">
                    <label for="login-email">Correo Electrónico</label>
                    <input type="email" id="login-email" name="email" placeholder="tu-correo@ejemplo.com" required>
                </div>
                <div class="campo-form">
                    <label for="login-password">Contraseña</label>
                    <input type="password" id="login-password" name="password" placeholder="********" required>
                </div>
                <button type="submit">Iniciar Sesión</button>
            </form>
            <div class="form-toggle">
                <p>¿No tienes una cuenta? <a href="ingresar.html">Regístrate aquí</a></p>
            </div>
        </div>
    </main>
</div>
</body>
</html>
