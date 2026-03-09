/*
    asistente.js
    El "Micrófono Global" y "Conector" de K-Hamburguesas.
    
    *** CORRECCIÓN v9: Mejora la acción 'click' para manejar selectores CSS complejos
    necesarios para los botones + / - / eliminar en pedidos.php. ***
*/

// --- 1. CREACIÓN DEL MICÓFONO (HTML Y CSS) ---
document.addEventListener('DOMContentLoaded', () => {
    // Crear el botón
    const micBtn = document.createElement('button');
    micBtn.id = 'micBtn-global';
    micBtn.title = 'Presiona y habla';
    micBtn.innerHTML = '🎤';
    document.body.appendChild(micBtn);

    // Crear los estilos
    const styles = `
        #micBtn-global {
            position: fixed;
            bottom: 20px;
            right: 20px;
            width: 60px;
            height: 60px;
            background-color: orange;
            color: white;
            border: none;
            border-radius: 50%;
            font-size: 28px;
            cursor: pointer;
            z-index: 9999;
            box-shadow: 0 6px 15px rgba(0,0,0,0.3);
            transition: background-color 0.3s, transform 0.2s;
        }
        #micBtn-global.is-listening {
            background-color: red;
            transform: scale(1.1);
        }
    `;
    const styleSheet = document.createElement('style');
    styleSheet.type = 'text/css';
    styleSheet.innerText = styles;
    document.head.appendChild(styleSheet);

    // --- 2. LÓGICA DE VOZ (SPEECH API) ---
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    if (!SpeechRecognition) {
        console.warn("Tu navegador no soporta reconocimiento de voz.");
        micBtn.disabled = true;
        return;
    }

    const recognition = new SpeechRecognition();
    recognition.lang = 'es-ES'; // Puedes ajustar a 'es-MX' si prefieres
    recognition.interimResults = false;
    recognition.continuous = false;

    recognition.onstart = () => {
        micBtn.classList.add('is-listening');
        micBtn.innerHTML = '...';
    };

    recognition.onend = () => {
        micBtn.classList.remove('is-listening');
        micBtn.innerHTML = '🎤';
    };

    recognition.onerror = (event) => {
        console.error("Error de reconocimiento:", event.error);
        micBtn.classList.remove('is-listening');
        micBtn.innerHTML = '🎤';
        if (event.error !== 'not-allowed' && event.error !== 'aborted') {
             speak("Hubo un problema con el reconocimiento de voz.");
        }
    };

    micBtn.addEventListener('click', () => {
         // Detener habla antes de escuchar
         if ('speechSynthesis' in window) {
             window.speechSynthesis.cancel();
         }
        try {
            recognition.start();
        } catch(e) {
            console.error("Error al iniciar reconocimiento:", e);
             speak("No pude iniciar el reconocimiento de voz.");
        }
    });

    recognition.onresult = (event) => {
        const voiceText = event.results[0][0].transcript.trim();
         console.log("Usuario dijo:", voiceText); 
        if (voiceText) {
            enviarAlCerebro(voiceText);
        }
    };
});

// --- 3. FUNCIÓN DE HABLA (TTS) ---
function speak(text) {
    if ('speechSynthesis' in window) {
        window.speechSynthesis.cancel(); 
        const utter = new SpeechSynthesisUtterance(text);
        utter.lang = 'es-ES'; // Coincide con recognition.lang
        utter.rate = 1.1; 
        utter.pitch = 1.0; 
        window.speechSynthesis.speak(utter);
    }
}

// --- 4. CONEXIÓN CON EL CEREBRO (fetch) ---
async function enviarAlCerebro(pregunta) {
    const paginaActual = window.location.pathname.split('/').pop() || 'index.php';
    console.log(`Enviando a Cerebro: "${pregunta}" (Contexto: ${paginaActual})`); 

    try {
        const response = await fetch('asistente_ia.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({
                pregunta: pregunta,
                contexto: paginaActual
            })
        });
        
        if (!response.ok) {
             const errorText = await response.text(); 
             console.error(`Error HTTP ${response.status} al llamar a asistente_ia.php:`, errorText);
            throw new Error(`Error HTTP: ${response.status}`);
        }

        const respuestaIA = await response.json();
        console.log("IA Responde (Objeto):", respuestaIA); 
        procesarRespuestaIA(respuestaIA);

    } catch (error) {
        console.error("Error al contactar/procesar cerebro (asistente_ia.php):", error.message, error.stack);
        speak("Tuve un problema para conectarme con el asistente. Revisa la consola.");
    }
}

// --- 5. EJECUTOR DE ACCIONES (ACTUALIZADO CON MEJOR CLICK) ---
function procesarRespuestaIA(respuesta) {
    if (!respuesta || !respuesta.accion || !respuesta.respuesta_voz) {
        console.error("Respuesta inválida del Cerebro:", respuesta);
        speak("Recibí una respuesta inválida del asistente.");
        return;
    }

    speak(respuesta.respuesta_voz);

    const accion = respuesta.accion;
    const payload = respuesta.payload || respuesta.parametros || null;
    const delay = (accion === 'navegar') ? 700 : 0; 

    setTimeout(() => {
        try { 
            switch(accion) {
                case 'hablar':
                    break;
                
                case 'navegar':
                    if (payload) {
                        const url = typeof payload === 'string' ? payload : payload.url;
                        if (url) {
                            console.log(`Navegando a: ${url}`);
                            window.location.href = url;
                        } else {
                             console.warn("Acción 'navegar' sin URL válida en payload:", payload);
                        }
                    } else {
                        console.warn("Acción 'navegar' sin payload.");
                    }
                    break;
                
                case 'agregar_producto':
                    if (payload && (typeof payload === 'number' || typeof payload === 'string')) {
                        const productoID = parseInt(payload, 10); 
                        if (isNaN(productoID)) {
                            console.warn("La IA intentó agregar un producto pero el ID no es válido:", payload);
                            speak("Hubo un problema al identificar el producto."); 
                            return;
                        }
                        
                        const btnId = `#btn-agregar-producto-${productoID}`;
                        const btn = document.querySelector(btnId);
                        
                        if (btn) {
                            console.log(`Botón ${btnId} encontrado. Haciendo clic...`);
                            btn.click(); 
                        } else {
                            console.warn(`Botón ${btnId} no encontrado. Añadiendo por API (Plan B)...`);
                            fetch('menu.php', { 
                                method:'POST',
                                headers:{'Content-Type':'application/x-www-form-urlencoded'},
                                body:'id_producto=' + productoID
                            })
                            .then(res => res.ok ? res.json() : Promise.reject(`Error HTTP ${res.status}`))
                            .then(res => {
                                if(res.status === 'ok'){
                                    console.log(`Producto ${productoID} añadido correctamente por API.`);
                                    // No se necesita actualizar contador si no lo quieres
                                } else {
                                    console.error("Error devuelto por menu.php (Plan B):", res);
                                    speak(`¡Oh, espera! Tuve un problema al añadir "${res.nombre || 'ese producto'}".`);
                                }
                            }).catch(err => {
                                console.error("Error en fetch/JSON de menu.php (Plan B):", err);
                                speak("Tuve un error de red al intentar añadir el producto.");
                            });
                        }
                    } else {
                        console.warn("La IA intentó agregar un producto pero no envió un ID numérico.");
                         speak("No pude identificar qué producto añadir.");
                    }
                    break;

                // === ¡ACCIÓN CLICK MEJORADA! ===
                case 'click':
                     if (payload && typeof payload === 'string') {
                         console.log(`Intentando hacer clic en selector: "${payload}"`);
                         const elemento = document.querySelector(payload);
                         if (elemento) {
                             elemento.click();
                             console.log("Clic simulado exitosamente.");
                             // Si el clic fue en + o -, actualizamos visualmente el subtotal
                             if (payload.includes('.btn-cantidad-mas') || payload.includes('.btn-cantidad-menos') || payload.includes('.btn-eliminar')) {
                                 if (typeof actualizarEstadoVisualCarrito === 'function') {
                                      // Esperamos un instante para que el DOM se actualice antes de recalcular
                                      setTimeout(actualizarEstadoVisualCarrito, 50); 
                                 }
                             }
                         } else {
                              console.warn(`La IA intentó hacer clic en "${payload}" pero no se encontró.`);
                              speak("No pude encontrar el elemento para esa acción."); // Informa al usuario
                         }
                     } else {
                          console.warn("Acción 'click' sin selector CSS válido en payload:", payload);
                     }
                     break;
                
                case 'rellenar_campo':
                    if (payload && payload.id_campo && payload.valor !== undefined) { 
                        const campo = document.getElementById(payload.id_campo);
                        if (campo) {
                             console.log(`Rellenando campo #${payload.id_campo} con "${payload.valor}"`);
                            campo.value = payload.valor;
                            campo.dispatchEvent(new Event('input')); 
                        } else {
                             console.warn(`La IA intentó rellenar '${payload.id_campo}' pero no se encontró.`);
                        }
                    } else {
                         console.warn("Acción 'rellenar_campo' con payload inválido:", payload);
                    }
                    break;

                case 'mostrar_categoria':
                    if (typeof seleccionarCategoria === 'function') {
                        console.log(`Ejecutando mostrar_categoria('${payload}')`);
                        seleccionarCategoria(payload);
                    } else {
                         console.warn(`La IA intentó 'mostrar_categoria' pero la función 'seleccionarCategoria' no existe en esta página.`);
                    }
                    break;

                case 'mostrar_categorias_botones':
                    if (typeof insertarBotonesCategorias === 'function') {
                         console.log("Ejecutando mostrar_categorias_botones()");
                        insertarBotonesCategorias();
                    } else {
                        console.warn(`La IA intentó 'mostrar_categorias_botones' pero la función 'insertarBotonesCategorias' no existe en esta página.`);
                    }
                    break;
                
                default:
                    console.warn(`Acción desconocida recibida de la IA: ${accion}`);
            }
        } catch (error) {
             console.error(`Error al ejecutar la acción '${accion}':`, error.message, error.stack);
             speak("Tuve un problema al realizar esa acción."); 
        }
    }, delay);
}

// --- 6. SALUDOS DE BIENVENIDA ---
document.addEventListener('DOMContentLoaded', () => {
    setTimeout(() => {
        if (typeof speak !== 'function') return; 

        const pagina = window.location.pathname.split('/').pop() || 'index.php';
        let saludo = "";

        if (pagina === 'index.php' || pagina === 'menu.php') {
            // Saludos manejados en sus propios scripts
            return; 
        }
        
        // Saludos para otras páginas (mejorados)
        if (pagina === 'pedidos.php') {
            saludo = "Estás en tu carrito. Aquí puedes revisar tu pedido, modificar cantidades, eliminar productos o decirme tu dirección para la entrega.";
        } else if (pagina === 'ubicacion.php') {
            saludo = "¡Bienvenido a nuestra página de ubicación! Aquí puedes ver dónde estamos y algunas fotos del lugar. ¿En qué te puedo ayudar?";
        } else if (pagina === 'pago.php') {
            saludo = "Listo para pagar. Por favor, verifica tus datos de entrega y de tarjeta.";
        } else if (pagina === 'ticket.php') {
             saludo = "¡Pedido completado! Muchas gracias por tu compra. Recuerda mostrar tu Acceso VIP en el mostrador.";
        }
         // Añadir más saludos para login.php, registro.php si es necesario

        if (saludo) {
            speak(saludo);
        }
    }, 700); 
});

