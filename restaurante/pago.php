<?php session_start(); ?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pago - K-Hamburguesas</title>
<link rel="stylesheet" href="normalize.css">
<link rel="stylesheet" href="index.css">
<script src="https://js.stripe.com/v3/"></script>
<style>
/* ==================== FONDO ==================== */
body, html { 
    margin: 0; 
    padding: 0; 
    height: 100%; 
    font-family: 'Poppins', sans-serif; 
}
#fondo { 
    position: fixed; 
    top: 0; left: 0; 
    width: 100%; 
    height: 100%; 
    background-image: url('Imagenes/bueno.png'); 
    background-size: cover; 
    background-position: center; 
    background-attachment: fixed; 
    z-index: 5; /* fondo detrás del formulario */
    pointer-events: none; 
}

/* ==================== HEADER ==================== */
header { 
    display: flex; 
    justify-content: space-between; 
    align-items: center; 
    padding: 1rem 3rem; 
    background: rgba(0,0,0,0.4); 
    position: fixed; 
    width: 100%; 
    top: 0; 
    z-index: 15; /* header siempre encima */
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
.navegacion { 
    display: flex; 
    gap: 2rem; 
    margin: 0; 
    padding: 0; 
    list-style: none; 
}
.navegacion a { 
    font-size: 1.1rem; 
    text-decoration: none; 
    color: #fff; 
    transition: transform 0.2s ease-in-out; 
    position: relative; 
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
.navegacion a:hover::after { width: 100%; }
.navegacion a:hover { transform: scale(0.95); }

/* ==================== ICONO USUARIO ==================== */
.user-container { 
    position: relative; 
    display: flex; 
    align-items: center; 
    cursor: pointer; 
}
.user-icon { 
    width: 40px; 
    height: 40px; 
    border-radius: 50%; 
    background: #555; 
    display: flex; 
    align-items: center; 
    justify-content: center; 
    font-size: 18px; 
    color: #fff; 
}
.user-name { margin-left: 8px; font-weight: bold; color: #fff; }
.user-dropdown { 
    display: none; 
    position: absolute; 
    top: 50px; 
    right: -5px; 
    background-color: #fff; 
    color: #000; 
    min-width: 160px; 
    box-shadow: 0 8px 16px rgba(0,0,0,0.2); 
    border-radius: 8px; 
    z-index: 11; 
}
.user-dropdown a { 
    display: block; 
    text-decoration: none; 
    margin: 6px 10px; 
    padding: 10px; 
    border-radius: 8px; 
    text-align: center; 
    font-weight: 600; 
    color: #fff; 
    background: linear-gradient(135deg, #ff7a18, #af002d); 
    transition: transform 0.2s, background 0.3s; 
}
.user-dropdown a:hover { 
    transform: scale(1.05); 
    background: linear-gradient(135deg, #ffb347, #ffcc33); 
}

/* ==================== CONTENEDOR FORMULARIO ==================== */
.contenedor { 
    display:flex; 
    justify-content:center; 
    align-items:flex-start; 
    padding-top:140px; 
    min-height:100vh; 
    position: relative; 
}
.formulario-pago { 
    position: relative;
    z-index: 10; /* formulario delante del fondo */
    background: transparent; /* sin fondo */
    padding:2rem; 
    border-radius:15px; 
    max-width:500px; 
    width:100%; 
    box-shadow:0 5px 15px rgba(0,0,0,0.2); 
    display:flex; 
    flex-direction:column; 
    gap:1rem; 
    border: 2px solid rgba(255,255,255,0.6); /* borde para destacar */
    color: #fff; /* texto visible sobre la imagen */
}
/* Inputs con fondo semitransparente */
.formulario-pago input {
    padding: 0.8rem;
    border-radius: 8px;
    border: 1px solid #ccc;
    background: rgba(255,255,255,0.9); /* fondo blanco semitransparente */
    color: #000; /* texto legible */
    font-size: 1rem;
}
.btn-pago { 
    background-color: #ffb847; 
    color:#fff; 
    padding:1rem; 
    border:none; 
    border-radius:8px; 
    font-size:1.5rem; 
    cursor:pointer; 
}
#card-element { 
    padding:1rem; 
    border:1px solid #ccc; 
    border-radius:8px; 
    background: rgba(255,255,255,0.9); /* fondo blanco semitransparente */
}
#card-errors { color:red; text-align:center; }

</style>
</head>
<body>

<div id="fondo"></div> <!-- Fondo fijo detrás del formulario -->

<header>
    <div class="logo"><p>K<span>- Hamburguesas</span></p></div>
    <ul class="navegacion">
        <li><a href="index.php">Inicio</a></li>
        <li><a href="menu.php">Menú</a></li>
        <li><a href="pedidos.php">Pedidos</a></li>
        <li><a href="ubicacion.php">Ubicación</a></li>
    </ul>
    <div class="user-container" onclick="toggleDropdown(event)">
        <div class="user-icon">👤</div>
        <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']): ?>
            <span class="user-name"><?= htmlspecialchars($_SESSION['usuario']); ?></span>
        <?php endif; ?>
        <div class="user-dropdown">
            <?php if (isset($_SESSION['usuario']) && $_SESSION['usuario']): ?>
                <a href="logout.php">Cerrar sesión</a>
            <?php else: ?>
                <a href="registro.html">Iniciar sesión</a>
                <a href="ingresar.html">Registrarse</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="contenedor">
    <form id="payment-form" class="formulario-pago">
        <h2>Datos de la Tarjeta</h2>
        <label>Nombre del titular</label>
        <input type="text" id="nombre-titular" placeholder="Nombre completo" required>

        <label>Tarjeta</label>
        <div id="card-element"></div>
        <div id="card-errors" role="alert"></div>

        <button type="submit" class="btn-pago">Pagar ahora</button>
    </form>
</div>

<script>
function toggleDropdown(event) {
    const dropdown = event.currentTarget.querySelector('.user-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    event.stopPropagation();
}
document.addEventListener('click', () => {
    document.querySelectorAll('.user-dropdown').forEach(dd => dd.style.display = 'none');
});

// Stripe
const stripe = Stripe('pk_test_51QDaQuC0VYH90e3BS6b9FFy4QtMRERslSRrA5Rmj7HyFRHGtHlI9H5QDm3qZzFCbaZkRtMjjE4UNtA0EevgR1Iky00O8tT5q1D');
const elements = stripe.elements();
const cardElement = elements.create('card');
cardElement.mount('#card-element');

const form = document.getElementById('payment-form');

form.addEventListener('submit', async (e) => {
    e.preventDefault();

    const {paymentMethod, error} = await stripe.createPaymentMethod({
        type: 'card',
        card: cardElement,
        billing_details: {
            name: document.getElementById('nombre-titular').value
        }
    });

    if(error){
        document.getElementById('card-errors').textContent = error.message;
        return;
    }

    try {
        const response = await fetch('pago_procesar.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({amount: 5000, payment_method_id: paymentMethod.id})
        });

        const result = await response.json();

        if(result.error){
            document.getElementById('card-errors').textContent = result.error;
            return;
        }

        if(result.status === 'succeeded' || result.status === 'requires_capture'){
            alert('Pago exitoso!');
            window.location.href = 'ticket.php';
        } else {
            document.getElementById('card-errors').textContent = 'Pago no completado. Intenta nuevamente.';
        }
    } catch(err) {
        document.getElementById('card-errors').textContent = 'Error en la comunicación con el servidor.';
    }
});
</script>
</body>
</html>
