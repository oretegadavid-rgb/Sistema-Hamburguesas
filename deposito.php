<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    $_SESSION['usuario'] = null;
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pago - K-Hamburguesas</title>
    <link rel="stylesheet" href="normalize.css">
    <link rel="stylesheet" href="index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        html, body { height: 100%; margin: 0; padding: 0; font-family: 'Poppins', sans-serif; }
        body { background-image: url('Imagenes/bueno.png'); background-size: cover; background-position: center; background-attachment: fixed; background-repeat: no-repeat; }
        .contenedor { background-color: transparent; }

        /* Logo y menú */
        .logo p { font-size: 2.2rem; color: #fff; margin: 0; }
        .logo p span { font-size: 1.8rem; color: orange; }
        .hamburguesa img { filter: drop-shadow(0 0 15px rgba(255, 165, 0, 0.7)); transition: transform 0.3s ease; }
        .hamburguesa img:hover { transform: scale(1.1); }
        header { display: flex; justify-content: space-between; align-items: center; padding: 1rem 3rem; }
        .menu { display: flex; align-items: center; gap: 2rem; }
        .navegacion { display: flex; gap: 2rem; margin: 0; padding: 0; list-style: none; }
        .navegacion a { font-size: 1.1rem; text-decoration: none; color: #fff; transition: transform 0.2s ease-in-out; position: relative; }
        .navegacion a::after { content: ''; position: absolute; width: 0; height: 2px; bottom: -5px; left: 0; background-color: #ffb847; transition: width 0.3s ease; }
        .navegacion a:hover::after { width: 100%; }

        /* Icono usuario */
        .user-container { position: relative; display: flex; align-items: center; margin-left: 1rem; cursor: pointer; }
        .user-icon { width: 40px; height: 40px; border-radius: 50%; background: #555; display: flex; align-items: center; justify-content: center; font-size: 18px; color: #fff; }
        .user-name { margin-left: 8px; font-weight: bold; color: #fff; }
        .user-dropdown { display: none; position: absolute; top: 50px; right: -5px; background-color: #fff; color: #000; min-width: 160px; box-shadow: 0 8px 16px rgba(0,0,0,0.2); border-radius: 8px; z-index: 1; }
        .user-dropdown a { display: block; text-decoration: none; margin: 6px 10px; padding: 10px; border-radius: 8px; text-align: center; font-weight: 600; color: #fff; background: linear-gradient(135deg, #ff7a18, #af002d); transition: transform 0.2s, background 0.3s; }
        .user-dropdown a:hover { transform: scale(1.05); background: linear-gradient(135deg, #ffb347, #ffcc33); }

        /* Pago */
        .pago-titulo { text-align: center; font-size: 3.5rem; color: #fff; margin-top: 5rem; margin-bottom: 3rem; }
        .pago-contenedor { display: flex; justify-content: center; align-items: center; padding: 2rem; }
        .formulario-pago { background-color: #fff; border-radius: 15px; box-shadow: 0 5px 15px rgba(0,0,0,0.2); padding: 3rem; max-width: 500px; width: 100%; display: flex; flex-direction: column; gap: 1.5rem; }
        .formulario-pago h2 { font-size: 2rem; color: #333; text-align: center; margin-bottom: 1.5rem; }
        .campo-form { display: flex; flex-direction: column; }
        .campo-form label { font-size: 1rem; color: #555; margin-bottom: 0.5rem; }
        .campo-form input { padding: 1rem; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem; }
        .campo-form .mensaje-error { color: red; font-size: 0.9rem; margin-top: 5px; display: none; }
        .info-adicional { display: flex; gap: 1.5rem; }
        .btn-pago { background-color: #ffb847; color: #fff; padding: 1rem; border: none; border-radius: 8px; font-size: 1.5rem; cursor: pointer; transition: background-color 0.3s ease, transform 0.2s ease; }
        .btn-pago:hover { background-color: #ff9900; transform: scale(0.98); }
    </style>
</head>
<body>
<div class="contenedor">
    <header class="header">
        <div class="logo"><p>K<span>- Hamburguesas</span></p></div>
        <div class="hamburguesa"><img src="Imagenes/menu.png" alt="Menu hamburguesa"></div>
        <nav class="menu">
            <ul class="navegacion">
                <li><a href="index.php">Inicio</a></li>
                <li><a href="menu.php">Menú</a></li>
                <li><a href="#">Pedidos</a></li>
                <li><a href="ubicacion.php">Ubicacion</a></li>
            </ul>
            <!-- Icono usuario -->
            <div class="user-container" onclick="toggleDropdown(event)">
                <div class="user-icon">👤</div>
                <?php if ($_SESSION['usuario']): ?>
                    <span class="user-name"><?= htmlspecialchars($_SESSION['usuario']); ?></span>
                <?php endif; ?>
                <div class="user-dropdown">
                    <?php if ($_SESSION['usuario']): ?>
                        <a href="logout.php">Cerrar sesión</a>
                    <?php else: ?>
                        <a href="login.php">Iniciar sesión</a>
                        <a href="registro.php">Registrarse</a>
                    <?php endif; ?>
                </div>
            </div>
        </nav>
    </header>

    <main class="pago">
        <h1 class="pago-titulo">Finalizar Compra</h1>
        <div class="pago-contenedor">
            <form class="formulario-pago" onsubmit="return validateForm()">
                <h2>Datos de la Tarjeta</h2>
                <div class="campo-form">
                    <label for="numero-tarjeta">Número de Tarjeta</label>
                    <input type="text" id="numero-tarjeta" placeholder="xxxx xxxx xxxx xxxx" required maxlength="19">
                    <div id="error-tarjeta" class="mensaje-error">El número de tarjeta solo debe contener números.</div>
                </div>
                <div class="campo-form">
                    <label for="nombre-titular">Nombre del Titular</label>
                    <input type="text" id="nombre-titular" placeholder="Nombre completo" required>
                </div>
                <div class="info-adicional">
                    <div class="campo-form">
                        <label for="fecha-exp">Fecha de Expiración</label>
                        <input type="text" id="fecha-exp" placeholder="MM/AA" required maxlength="5">
                        <div id="error-fecha" class="mensaje-error">Por favor, usa el formato MM/AA.</div>
                    </div>
                    <div class="campo-form">
                        <label for="cvc">CVC</label>
                        <input type="text" id="cvc" placeholder="CVC" required maxlength="4">
                        <div id="error-cvc" class="mensaje-error">El CVC solo debe contener números.</div>
                    </div>
                </div>
                <button type="submit" class="btn-pago">Pagar ahora</button>
            </form>
        </div>
    </main>
</div>

<script>
    function toggleDropdown(event) {
        const dropdown = event.currentTarget.querySelector('.user-dropdown');
        dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    }

    document.addEventListener('click', function(event) {
        const userContainer = document.querySelector('.user-container');
        if (!userContainer.contains(event.target)) {
            const dropdown = userContainer.querySelector('.user-dropdown');
            dropdown.style.display = 'none';
        }
    });

    document.addEventListener('DOMContentLoaded', () => {
        const numeroTarjetaInput = document.getElementById('numero-tarjeta');
        const fechaExpInput = document.getElementById('fecha-exp');
        const cvcInput = document.getElementById('cvc');
        const errorTarjeta = document.getElementById('error-tarjeta');
        const errorFecha = document.getElementById('error-fecha');
        const errorCVC = document.getElementById('error-cvc');

        numeroTarjetaInput.addEventListener('input', (event) => {
            let value = event.target.value.replace(/\D/g, '').slice(0,16);
            let formattedValue = '';
            for (let i = 0; i < value.length; i++) {
                if (i > 0 && i % 4 === 0) formattedValue += ' ';
                formattedValue += value[i];
            }
            event.target.value = formattedValue;
        });

        fechaExpInput.addEventListener('input', (event) => {
            let value = event.target.value.replace(/\D/g, '').slice(0,4);
            if (value.length >= 2) value = value.slice(0,2)+'/'+value.slice(2);
            event.target.value = value;
            errorFecha.style.display = /^\d{2}\/\d{2}$/.test(value) ? 'none':'block';
        });

        cvcInput.addEventListener('input', (event) => {
            const value = event.target.value;
            errorCVC.style.display = /[a-zA-Z]/.test(value) ? 'block':'none';
        });
    });

    function validateForm() {
        let isValid = true;
        const numero = document.getElementById('numero-tarjeta');
        const fecha = document.getElementById('fecha-exp');
        const cvc = document.getElementById('cvc');
        const errorTarjeta = document.getElementById('error-tarjeta');
        const errorFecha = document.getElementById('error-fecha');
        const errorCVC = document.getElementById('error-cvc');

        if (numero.value.replace(/\s/g,'').length !== 16) { errorTarjeta.style.display='block'; isValid=false; } else errorTarjeta.style.display='none';
        if (!/^\d{2}\/\d{2}$/.test(fecha.value)) { errorFecha.style.display='block'; isValid=false; } else errorFecha.style.display='none';
        const cvcValue = cvc.value.replace(/\s/g,'');
        if (cvcValue.length<3 || cvcValue.length>4 || !/^\d+$/.test(cvcValue)) { errorCVC.style.display='block'; isValid=false; } else errorCVC.style.display='none';

        if (isValid) {
            alert('Pago simulado exitoso. Redirigiendo...');
            window.location.href = 'pago_exitoso.html';
            return false;
        }
        return false;
    }
</script>
</body>
</html>
