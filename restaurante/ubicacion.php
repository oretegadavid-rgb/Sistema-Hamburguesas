<?php
session_start();
// Si el usuario ya inició sesión, su nombre se guarda en $_SESSION['usuario']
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
    <title>Ubicación y Galería - K-Hamburguesas</title>
    <link rel="stylesheet" href="normalize.css">
    <link rel="stylesheet" href="index.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">

    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            background-image: url('Imagenes/bueno.png');
            background-size: cover;
            background-position: center;
            background-attachment: fixed;
            background-repeat: no-repeat;
            font-family: 'Poppins', sans-serif;
            color: #fff;
        }

        .contenedor {
            background-color: transparent;
        }

        .logo p {
            font-size: 2.2rem;
            color: rgb(255, 255, 255);
        }
        .logo p span {
            font-size: 1.8rem;
            color: orange;
        }

        .hamburguesa img {
            filter: drop-shadow(0 0 15px rgba(255, 165, 0, 0.7));
            transition: transform 0.3s ease;
        }

        .hamburguesa img:hover {
            transform: scale(1.1);
        }

        .navegacion a {
            font-size: 1.1rem;
            position: relative;
            text-decoration: none;
            transition: transform 0.2s ease-in-out;
            color: #fff;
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

        .user-container {
            position: relative;
            display: flex;
            align-items: center;
            margin-left: 1rem;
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

        .user-name {
            margin-left: 8px;
            font-weight: bold;
            color: #fff;
        }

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
            z-index: 1;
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

        .ubicacion-galeria {
            padding: 4rem 2rem;
        }

        .seccion-ubicacion,
        .seccion-galeria {
            max-width: 1000px;
            margin: 0 auto 4rem;
            background-color: #fff;
            padding: 3rem;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.2);
            text-align: center;
            color: #000;
        }

        .seccion-ubicacion h1,
        .seccion-galeria h2 {
            font-size: 3rem;
            color: #ffb847;
            margin-bottom: 1rem;
            border-bottom: 2px solid #ffb847;
            display: inline-block;
            padding-bottom: 0.5rem;
        }

        .seccion-ubicacion p {
            font-size: 1.2rem;
            color: #666;
            margin-bottom: 2rem;
        }

        .mapa-google {
            height: 450px;
            border-radius: 10px;
            overflow: hidden;
            border: 2px solid #ddd;
        }
        
        .mapa-google iframe {
            width: 100%;
            height: 100%;
            border: none;
        }

        .galeria-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
        }

        .galeria-item {
            width: 100%;
            height: 250px;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }

        .galeria-item:hover {
            transform: scale(1.03);
            box-shadow: 0 8px 15px rgba(0, 0, 0, 0.2);
        }

        .galeria-item img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }
        
        /* ESTILOS DE MICRÓFONO (ELIMINADOS) */

        @media (max-width: 768px) {
            .seccion-ubicacion h1,
            .seccion-galeria h2 {
                font-size: 2.5rem;
            }
            .seccion-ubicacion,
            .seccion-galeria {
                padding: 2rem;
            }
        }
        @media (max-width: 480px) {
             .seccion-ubicacion h1,
            .seccion-galeria h2 {
                font-size: 2rem;
            }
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
            <nav class="menu">
                <ul class="navegacion">
                    <li><a href="index.php">Inicio</a></li>
                    <li><a href="menu.php">Menú</a></li>
                    <li><a href="pedidos.php">Pedidos</a></li>
                    <li><a href="ubicacion.php">Ubicación</a></li>
                </ul>

                <div class="user-container" onclick="toggleDropdown(event)">
                    <div class="user-icon">👤</div>
                    <?php if ($_SESSION['usuario']): ?>
                        <span class="user-name"><?= htmlspecialchars($_SESSION['usuario']); ?></span>
                    <?php endif; ?>
                    <div class="user-dropdown">
                        <?php if ($_SESSION['usuario']): ?>
                            <a href="logout.php">Cerrar sesión</a>
                        <?php else: ?>
                            <a href="login.php">Iniciar sesión</a> <!-- Corregido de registro.html -->
                            <a href="registro.php">Registrarse</a> <!-- Corregido de ingresar.html -->
                        <?php endif; ?>
                    </div>
                </div>
            </nav>
        </header>

        <main class="ubicacion-galeria">
            <div class="seccion-ubicacion">
                <h1>Encuéntranos Aquí</h1>
                <p>Visítanos en nuestra ubicación para disfrutar de las mejores hamburguesas de la ciudad.</p>
                <!-- 
                  NOTA: El asistente de IA leerá la dirección desde la BASE DE DATOS (tabla 'informacion')
                  no desde este texto. Esto es bueno, porque es dinámico.
                -->
                <p id="direccion">Nos encontramos en: Av. Miguel Hidalgo 14, centro, 50900 Villa de Almoloya de Juárez, Méx.</p>
                
                <div class="mapa-google">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3762.69747209618!2d-99.1678229!3d19.4326079!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x85d1ff35f9922e9f%3A0x6436e2f1e67b2d5d!2sEl%20Palacio%20de%20Hierro%20Moliere!5e0!3m2!1ses-419!2smx!4v1715878473852!5m2!1ses-419!2smx" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe>
                </div>
            </div>

            <div class="seccion-galeria">
                <h2>Nuestra Galería</h2>
                <p>Echa un vistazo a lo que hace que K-Hamburguesas sea tan especial. ¡La comida, el lugar y la gente!</p>

                <div class="galeria-grid">
                    <div class="galeria-item">
                        <img src="Imagenes/interior.jpg" alt="Interior del restaurante" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                    <div class="galeria-item">
                        <img src="Imagenes/torta.jpg" alt="Torta a la parrilla" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                    <div class="galeria-item">
                        <img src="Imagenes/papas.jpg" alt="Patatas fritas y bebida" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                    <div class="galeria-item">
                        <img src="Imagenes/vista.jpg" alt="Otra vista" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                    <div class="galeria-item">
                        <img src="Imagenes/menu.jpg" alt="Menu" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                    <div class="galeria-item">
                        <img src="Imagenes/aviden.jpg" alt="Clientes disfrutando de la comida" onerror="this.src='https://placehold.co/280x250/ffb847/333?text=K-Burger';">
                    </div>
                </div>
            </div>
        </main>
    </div>

<!-- BOTÓN DE VOZ (ELIMINADO) -->
<!-- SCRIPT DE VOZ ANTIGUO (ELIMINADO) -->

<script>
// --- Lógica JS que DEBE QUEDARSE ---

// Función para el menú de usuario (¡Estaba faltando en tu archivo original!)
function toggleDropdown(event){
    event.stopPropagation();
    const dropdown = event.currentTarget.querySelector('.user-dropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
}
// Cierra el menú de usuario si se hace clic fuera
document.addEventListener('click',()=>{
    document.querySelectorAll('.user-dropdown').forEach(d=>d.style.display='none');
});
</script>

<!-- === INICIO ASISTENTE DE VOZ GLOBAL === -->
<!-- Cargamos el nuevo asistente de voz global -->
<script src="asistente.js"></script>
<!-- === FIN ASISTENTE DE VOZ GLOBAL === -->

</body>
</html>
