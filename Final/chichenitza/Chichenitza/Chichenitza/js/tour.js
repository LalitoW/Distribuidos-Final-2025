// ======== MODELO DE OBJETOS ========

class Paso {
    constructor(orden, titulo, descripcion, imagen) {
        this.orden = orden;
        this.titulo = titulo;
        this.descripcion = descripcion;
        this.imagen = imagen;
    }
}

class PuntoInteres {
    #pasos = [];

    constructor(id, nombre) {
        this.id = id;
        this.nombre = nombre;
    }

    agregarPaso(paso) {
        if (this.#pasos.some(p => p.orden === paso.orden)) {
            throw new Error(`Ya existe un paso con el orden ${paso.orden} en ${this.nombre}`);
        }
        this.#pasos.push(paso);
        this.#pasos.sort((a, b) => a.orden - b.orden);
    }

    obtenerPasoPorIndice(indice) {
        if (indice < 0 || indice >= this.#pasos.length) return null;
        return this.#pasos[indice];
    }

    totalPasos() {
        return this.#pasos.length;
    }
}

class Recorrido {
    constructor(puntoInteres) {
        this.puntoInteres = puntoInteres;
        this.indiceActual = 0;
    }

    pasoActual() {
        return this.puntoInteres.obtenerPasoPorIndice(this.indiceActual);
    }

    siguientePaso() {
        if (this.indiceActual < this.puntoInteres.totalPasos() - 1) {
            this.indiceActual++;
        }
        return this.pasoActual();
    }

    pasoAnterior() {
        if (this.indiceActual > 0) {
            this.indiceActual--;
        }
        return this.pasoActual();
    }

    totalPasos() {
        return this.puntoInteres.totalPasos();
    }

    numeroPasoActual() {
        return this.indiceActual + 1;
    }

    irAlPaso(n) {
        const indice = n - 1;
        if (indice >= 0 && indice < this.totalPasos()) {
            this.indiceActual = indice;
        }
    }
}

// ======== DATOS HARDCODEADOS (por ahora) ========

function crearPuntosDeInteres() {
    const puntos = {};

    const castillo = new PuntoInteres("castillo", "El Castillo");
    castillo.agregarPaso(new Paso(
        1,
        "Introducción a El Castillo",
        "Esta pirámide escalonada está dedicada a Kukulkán y es el símbolo principal de Chichén Itzá.",
        "img/Chichen-Itza.jpg"
    ));
    castillo.agregarPaso(new Paso(
        2,
        "Arquitectura",
        "Su diseño refleja conocimientos astronómicos: durante los equinoccios se observa el efecto de la 'serpiente emplumada'.",
        "img/Chichen-Itza.jpg"
    ));
    castillo.agregarPaso(new Paso(
        3,
        "Dato curioso",
        "Cada lado tiene 91 escalones. Sumados más la plataforma superior dan 365: los días del año.",
        "img/Chichen-Itza.jpg"
    ));
    puntos["castillo"] = castillo;

    const juego = new PuntoInteres("juego_pelota", "Gran Juego de Pelota");
    juego.agregarPaso(new Paso(
        1,
        "Dimensiones",
        "Es el juego de pelota más grande de Mesoamérica, con muros altos y marcadores de piedra.",
        "img/juego-pelota.jpg"
    ));
    juego.agregarPaso(new Paso(
        2,
        "Simbolismo",
        "El juego tenía un fuerte componente ritual relacionado con el cosmos, el sacrificio y el orden social.",
        "img/juego-pelota.jpg"
    ));
    puntos["juego_pelota"] = juego;

    const cenote = new PuntoInteres("cenote", "Cenote Sagrado");
    cenote.agregarPaso(new Paso(
        1,
        "Importancia del agua",
        "El cenote fue un punto clave de abastecimiento de agua y escenario de rituales.",
        "img/cenote.jpg"
    ));
    cenote.agregarPaso(new Paso(
        2,
        "Ofrendas",
        "Se han encontrado ofrendas y restos arqueológicos que indican ceremonias importantes.",
        "img/cenote.jpg"
    ));
    puntos["cenote"] = cenote;

    const guerreros = new PuntoInteres("guerreros", "Templo de los Guerreros");
    guerreros.agregarPaso(new Paso(
        1,
        "Columnas y relieves",
        "El conjunto está rodeado de columnas que muestran figuras de guerreros.",
        "img/temploguerreros.jpg"
    ));
    guerreros.agregarPaso(new Paso(
        2,
        "Función",
        "Se cree que formaba parte de un complejo ceremonial y militar.",
        "img/temploguerreros.jpg"
    ));
    puntos["guerreros"] = guerreros;

    const observatorio = new PuntoInteres("observatorio", "El Observatorio");
    observatorio.agregarPaso(new Paso(
        1,
        "Astronomía maya",
        "El edificio, conocido como 'El Caracol', muestra alineaciones con eventos astronómicos.",
        "img/observatorio.jpg"
    ));
    observatorio.agregarPaso(new Paso(
        2,
        "Observación del cielo",
        "Permitía seguir el movimiento de Venus y otros cuerpos celestes.",
        "img/observatorio.jpg"
    ));
    puntos["observatorio"] = observatorio;

    return puntos;
}

// ======== SINCRONIZACIÓN GUIA / TURISTA ========

function initTour(puntoId, rol) {
    const puntos = crearPuntosDeInteres();
    const punto = puntos[puntoId];

    if (!punto) {
        console.error("Punto de interés no encontrado:", puntoId);
        return;
    }

    const recorrido = new Recorrido(punto);

    // Referencias a elementos del DOM
    const imgEl = document.getElementById("tour-image");
    const titleEl = document.getElementById("tour-step-title");
    const textEl = document.getElementById("tour-step-text");
    const indicadorEl = document.getElementById("step-indicator");
    const btnPrev = document.getElementById("btn-prev");
    const btnNext = document.getElementById("btn-next");
    const guiaTextoEl = document.getElementById("guia-texto");       // solo guía
    const guiaDescEl = document.getElementById("guia-descripcion"); // todos
    const guiaStatusEl = document.getElementById("guia-status");      // solo guía

    function render() {
        const paso = recorrido.pasoActual();
        if (!paso) return;

        imgEl.src = paso.imagen;
        imgEl.alt = paso.titulo;
        titleEl.textContent = paso.titulo;
        textEl.textContent = paso.descripcion;

        indicadorEl.textContent = `Paso ${recorrido.numeroPasoActual()} / ${recorrido.totalPasos()}`;

        btnPrev.disabled = (recorrido.numeroPasoActual() === 1);
        btnNext.disabled = (recorrido.numeroPasoActual() === recorrido.totalPasos());
    }

    // Eventos de navegación
    btnPrev.addEventListener("click", () => {
        recorrido.pasoAnterior();
        render();
    });

    btnNext.addEventListener("click", () => {
        recorrido.siguientePaso();
        render();
    });

    // --- Sincronización desde servidor (get) ---

    function actualizarDesdeServidor() {
        fetch(`api_estado.php?action=get&punto=${encodeURIComponent(puntoId)}`)
            .then(r => r.json())
            .then(res => {
                if (!res.ok || !res.data) return;

                const data = res.data;
                const pasoServidor = parseInt(data.paso_actual, 10) || 1;
                const descGuia = data.descripcion_guia || "";

                // Sincronizar paso con el servidor (turistas)
                if (rol === 'turista' || rol === 'admin') {
                    if (pasoServidor !== recorrido.numeroPasoActual()) {
                        recorrido.irAlPaso(pasoServidor);
                        render();
                    }
                }

                // Actualizar texto que ven todos
                if (guiaDescEl) {
                    if (descGuia.trim() === "") {
                        guiaDescEl.innerHTML = "<em>Esperando la descripción del guía…</em>";
                    } else {
                        guiaDescEl.textContent = descGuia;
                    }
                }

                // Si soy guía, también actualizar mi textarea (para no perder lo enviado)
                if ((rol === 'guia' || rol === 'admin') && guiaTextoEl) {
                    if (guiaTextoEl.value.trim() === "") {
                        guiaTextoEl.value = descGuia;
                    }
                }
            })
            .catch(err => {
                console.error("Error al obtener estado del recorrido:", err);
            });
    }

    // --- Envío al servidor (set) solo guía/admin ---

    function enviarEstadoGuia() {
        if (!(rol === 'guia' || rol === 'admin')) return;
        if (!guiaTextoEl) return;

        const desc = guiaTextoEl.value.trim();
        const pasoActual = recorrido.numeroPasoActual();

        const body = new URLSearchParams();
        body.append('paso_actual', pasoActual.toString());
        body.append('descripcion_guia', desc);

        if (guiaStatusEl) {
            guiaStatusEl.textContent = "Enviando...";
        }

        fetch(`api_estado.php?action=set&punto=${encodeURIComponent(puntoId)}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body
        })
            .then(r => r.json())
            .then(res => {
                if (res.ok) {
                    if (guiaStatusEl) {
                        guiaStatusEl.textContent = "Actualizado para turistas.";
                        setTimeout(() => guiaStatusEl.textContent = "", 2000);
                    }
                    // Actualizar panel de lectura local también
                    if (guiaDescEl) {
                        guiaDescEl.textContent = desc !== "" ? desc : "Sin descripción del guía.";
                    }
                } else {
                    if (guiaStatusEl) {
                        guiaStatusEl.textContent = "Error: " + (res.error || "desconocido");
                    }
                }
            })
            .catch(err => {
                console.error("Error al enviar estado del guía:", err);
                if (guiaStatusEl) {
                    guiaStatusEl.textContent = "Error de conexión.";
                }
            });
    }

    // Asignar evento al botón de guía
    if (rol === 'guia' || rol === 'admin') {
        const btnEnviarGuia = document.getElementById("btn-enviar-guia");
        if (btnEnviarGuia) {
            btnEnviarGuia.addEventListener("click", enviarEstadoGuia);
        }
    }

    // Polling periódico para todos (especialmente turistas)
    actualizarDesdeServidor();             // primera llamada
    setInterval(actualizarDesdeServidor, 4000); // cada 4 segundos

    // Render inicial del recorrido
    render();
}