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
    transition: all 0.3s ease;
}
.btn-pago:hover {
    background-color: #ff9900;
    transform: translateY(-2px);
}
#card-element { 
    padding:1rem; 
    border:1px solid #ccc; 
    border-radius:8px; 
    background: rgba(255,255,255,0.9); /* fondo blanco semitransparente */
}
#card-errors { color:red; text-align:center; }

/* ==================== SECCIÓN DIRECCIÓN ==================== */
.seccion-direccion {
    background: rgba(255, 255, 255, 0.95);
    border-radius: 10px;
    padding: 1.5rem;
    margin-bottom: 1.5rem;
    border-left: 4px solid #ffb847;
    color: #333;
}

.seccion-direccion h3 {
    color: #ffb847;
    margin-top: 0;
    margin-bottom: 1rem;
    font-size: 1.3rem;
    border-bottom: 2px solid #f0f0f0;
    padding-bottom: 0.5rem;
}

.info-direccion {
    display: grid;
    gap: 0.8rem;
}

.linea-direccion {
    display: flex;
    justify-content: space-between;
    padding: 0.3rem 0;
    border-bottom: 1px solid #f0f0f0;
}

.linea-direccion:last-child {
    border-bottom: none;
}

.etiqueta {
    font-weight: 600;
    color: #555;
}

.valor {
    color: #333;
    text-align: right;
}

.btn-cambiar-direccion {
    background: transparent;
    color: #ffb847;
    border: 1px solid #ffb847;
    padding: 0.5rem 1rem;
    border-radius: 5px;
    cursor: pointer;
    font-size: 0.9rem;
    margin-top: 1rem;
    transition: all 0.3s ease;
}

.btn-cambiar-direccion:hover {
    background: #ffb847;
    color: white;
}

.mensaje-sin-direccion {
    background: rgba(255, 255, 255, 0.9);
    border-radius: 10px;
    padding: 1.5rem;
    text-align: center;
    color: #666;
    margin-bottom: 1.5rem;
}

.mensaje-sin-direccion a {
    color: #ffb847;
    text-decoration: none;
    font-weight: 600;
}

.mensaje-sin-direccion a:hover {
    text-decoration: underline;
}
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
                <a href="login.php">Iniciar sesión</a>
                <a href="ingresar.html">Registrarse</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<div class="contenedor">
    <form id="payment-form" class="formulario-pago">
        
        <!-- Sección de Dirección de Entrega -->
        <div id="seccion-direccion">
            <!-- Esta sección se llenará con JavaScript -->
        </div>

        <h2>Datos de la Tarjeta</h2>
        <label>Nombre del titular</label>
        <input type="text" id="nombre-titular" placeholder="Nombre completo" required>

        <label>Tarjeta</label>
        <div id="card-element"></div>
        <div id="card-errors" role="alert"></div>

        <button type="submit" class="btn-pago" id="btn-pagar">Pagar ahora</button>
    </form>
</div>

<script>
// Función para mostrar/ocultar dropdown
function toggleDropdown(event) {
    const dropdown = event.currentTarget.querySelector('.user-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
    event.stopPropagation();
}
document.addEventListener('click', () => {
    document.querySelectorAll('.user-dropdown').forEach(dd => dd.style.display = 'none');
});

// Función para cargar y mostrar la dirección
function cargarDireccionEntrega() {
    const seccionDireccion = document.getElementById('seccion-direccion');
    const direccionGuardada = sessionStorage.getItem('direccionEntrega');
    
    if (direccionGuardada) {
        const direccion = JSON.parse(direccionGuardada);
        
        const htmlDireccion = `
            <div class="seccion-direccion">
                <h3>📦 Dirección de Entrega</h3>
                <div class="info-direccion">
                    <div class="linea-direccion">
                        <span class="etiqueta">Estado:</span>
                        <span class="valor">${direccion.estado}</span>
                    </div>
                    <div class="linea-direccion">
                        <span class="etiqueta">Municipio:</span>
                        <span class="valor">${direccion.municipio}</span>
                    </div>
                    <div class="linea-direccion">
                        <span class="etiqueta">Colonia:</span>
                        <span class="valor">${direccion.colonia}</span>
                    </div>
                    <div class="linea-direccion">
                        <span class="etiqueta">Calle:</span>
                        <span class="valor">${direccion.calle} ${direccion.numeroExterior}</span>
                    </div>
                    ${direccion.numeroInterior ? `
                    <div class="linea-direccion">
                        <span class="etiqueta">Número Interior:</span>
                        <span class="valor">${direccion.numeroInterior}</span>
                    </div>
                    ` : ''}
                    <div class="linea-direccion">
                        <span class="etiqueta">Código Postal:</span>
                        <span class="valor">${direccion.codigoPostal}</span>
                    </div>
                    <div class="linea-direccion">
                        <span class="etiqueta">Teléfono:</span>
                        <span class="valor">${direccion.telefono}</span>
                    </div>
                    ${direccion.referencias ? `
                    <div class="linea-direccion">
                        <span class="etiqueta">Referencias:</span>
                        <span class="valor" style="font-size: 0.9em;">${direccion.referencias}</span>
                    </div>
                    ` : ''}
                </div>
                <button type="button" class="btn-cambiar-direccion" onclick="cambiarDireccion()">
                    ✏️ Cambiar Dirección
                </button>
            </div>
        `;
        
        seccionDireccion.innerHTML = htmlDireccion;
        
        // Actualizar el texto del botón de pago con el teléfono
        const btnPagar = document.getElementById('btn-pagar');
        btnPagar.innerHTML = `📞 Pagar y enviar a ${direccion.telefono}`;
        
    } else {
        // Si no hay dirección guardada
        seccionDireccion.innerHTML = `
            <div class="mensaje-sin-direccion">
                <h3>🚚 Dirección de Entrega</h3>
                <p>No se ha seleccionado una dirección de entrega.</p>
                <p><a href="pedidos.php">← Volver a pedidos para agregar dirección</a></p>
            </div>
        `;
        
        // Deshabilitar el botón de pago si no hay dirección
        document.getElementById('btn-pagar').disabled = true;
        document.getElementById('btn-pagar').innerHTML = 'Agrega una dirección primero';
        document.getElementById('btn-pagar').style.backgroundColor = '#ccc';
        document.getElementById('btn-pagar').style.cursor = 'not-allowed';
    }
}

// Función para cambiar la dirección
function cambiarDireccion() {
    if (confirm('¿Deseas cambiar la dirección de entrega? Serás redirigido a la página de pedidos.')) {
        sessionStorage.removeItem('direccionEntrega');
        window.location.href = 'pedidos.php';
    }
}

// Función para validar que todos los datos estén completos
function validarDatosPago() {
    const direccionGuardada = sessionStorage.getItem('direccionEntrega');
    const nombreTitular = document.getElementById('nombre-titular').value.trim();
    
    if (!direccionGuardada) {
        alert('Por favor, completa la dirección de entrega primero.');
        return false;
    }
    
    if (!nombreTitular) {
        alert('Por favor, ingresa el nombre del titular de la tarjeta.');
        return false;
    }
    
    return true;
}

// Inicializar Stripe
const stripe = Stripe('pk_test_51QDaQuC0VYH90e3BS6b9FFy4QtMRERslSRrA5Rmj7HyFRHGtHlI9H5QDm3qZzFCbaZkRtMjjE4UNtA0EevgR1Iky00O8tT5q1D');
const elements = stripe.elements();
const cardElement = elements.create('card');
cardElement.mount('#card-element');

const form = document.getElementById('payment-form');

form.addEventListener('submit', async (e) => {
    e.preventDefault();

    // Validar datos antes de proceder con el pago
    if (!validarDatosPago()) {
        return;
    }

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
        // Obtener la dirección para enviarla al servidor
        const direccionEntrega = JSON.parse(sessionStorage.getItem('direccionEntrega'));
        
        const response = await fetch('pago_procesar.php', {
            method: 'POST',
            headers: {'Content-Type':'application/json'},
            body: JSON.stringify({
                amount: 5000, 
                payment_method_id: paymentMethod.id,
                direccion_entrega: direccionEntrega,
                nombre_titular: document.getElementById('nombre-titular').value
            })
        });

        const result = await response.json();

        if(result.error){
            document.getElementById('card-errors').textContent = result.error;
            return;
        }

        if(result.status === 'succeeded' || result.status === 'requires_capture'){
            // Limpiar sessionStorage después del pago exitoso
            sessionStorage.removeItem('direccionEntrega');
            
            alert('¡Pago exitoso! Tu pedido será entregado en la dirección especificada.');
            window.location.href = 'ticket.php';
        } else {
            document.getElementById('card-errors').textContent = 'Pago no completado. Intenta nuevamente.';
        }
    } catch(err) {
        document.getElementById('card-errors').textContent = 'Error en la comunicación con el servidor.';
    }
});

// Cargar la dirección cuando la página se cargue
document.addEventListener('DOMContentLoaded', function() {
    cargarDireccionEntrega();
    
    // También puedes agregar un listener para cambios en sessionStorage
    window.addEventListener('storage', function(e) {
        if (e.key === 'direccionEntrega') {
            cargarDireccionEntrega();
        }
    });
});
</script>
</body>
</html>