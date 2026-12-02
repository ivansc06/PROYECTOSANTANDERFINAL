// Asistente "Pregunta a Business Match": respuestas grabadas, sin internet ni APIs.
(function () {
    // Para activar a Iván o David: su dibujo en img/avatar/<carpeta>.png,
    // sus audios en audios/<carpeta>/ y poner listo: true
    const scriptUrl = document.currentScript.src;
    const recurso = ruta => new URL(ruta, scriptUrl).href;
    const AVATARES = [
        { nombre: "Diego", carpeta: "diego", listo: true },
        { nombre: "Iván", carpeta: "ivan", listo: true },
        { nombre: "David", carpeta: "david", listo: true }
    ];
    const disponibles = AVATARES.filter(a => a.listo);
    let avatar = disponibles[0];

    // columnas (gestos) y filas (boca) de la hoja de dibujos
    const GESTO = { reposo: 0, pensar: 1, senalar: 2, saludar: 3, duda: 4 };
    const CERRADA = 0, MEDIA = 1, ABIERTA = 2, PARPADEO = 3;

    // Cada respuesta tiene su audio, su gesto y las palabras que la activan.
    // El orden importa: se usa la primera que coincide.
    const RESPUESTAS = {
        inscripcion: {
            audio: "inscribite.mp3", gesto: "senalar", texto: () => "Si quieres participar, abre el registro de visitantes.",
            claves: ["inscri", "apunt", "registr", "formulario", "como participo", "quiero participar"],
            enlace: ["Ir al formulario", "registro.php"]
        },
        programa: {
            audio: "programa.mp3", gesto: "senalar", texto: () => "En Programa tienes las actividades de la feria, paso a paso y en orden.",
            claves: ["programa", "horario", "actividad", "agenda", "taller", "charla"],
            enlace: ["Ver el programa", "programa.php"]
        },
        reels: {
            audio: "reels.mp3", gesto: "reposo", texto: () => "En Reels hay vídeos cortos para conocer cada centro en menos de un minuto.",
            claves: ["reel", "video"], enlace: ["Ver los reels", "reels.php"]
        },
        centros: {
            audio: "centros.mp3", gesto: "senalar", texto: () => "En la sección de centros puedes ver quién participa.",
            claves: ["centro", "colegio", "instituto", "quien participa", "participan"],
            enlace: ["Ver los centros", "centros.php"]
        },
        saludo: {
            audio: "saludo.mp3", gesto: "saludar",
            texto: () => "¡Hola! Soy " + avatar.nombre + ", del grupo ocho. Te doy la bienvenida a Business Match.",
            claves: ["hola", "buenas", "buenos dias", "quien eres"]
        },
        gracias: {
            audio: "alegria.mp3", gesto: "reposo", texto: () => "¡Genial! Me alegro de haberte ayudado.",
            claves: ["gracias", "genial", "perfecto"]
        },
        despedida: {
            audio: "despedida.mp3", gesto: "saludar", texto: () => "¡Hasta luego, nos vemos en la feria!",
            claves: ["adios", "hasta luego", "chao"]
        },
        // lo que se sale de lo configurado
        noLoSe: { audio: "duda.mp3", gesto: "duda", texto: () => "Uy, eso todavía no lo sé. Pregunta a la organización.", claves: [] }
    };

    const PREGUNTAS_FRECUENTES = [
        ["¿Qué centros participan?", "centros"],
        ["¿Cómo me inscribo?", "inscripcion"],
        ["¿Qué actividades hay?", "programa"],
        ["¿Dónde veo los vídeos?", "reels"]
    ];

    // busca por palabras en el propio navegador (sin tildes ni mayúsculas)
    function elegirRespuesta(pregunta) {
        const limpia = " " + pregunta.toLowerCase()
            .normalize("NFD").replace(/[̀-ͯ]/g, "")
            .replace(/[^a-z0-9 ]+/g, " ").replace(/\s+/g, " ") + " ";
        for (const [clave, r] of Object.entries(RESPUESTAS)) {
            // la palabra clave tiene que estar al principio de una palabra
            if (r.claves.some(c => limpia.includes(" " + c))) return clave;
        }
        return "noLoSe";
    }

    // todo este HTML es fijo; lo que escribe el usuario nunca se inserta en la página
    const caja = document.createElement("div");
    caja.className = "asistente";
    caja.innerHTML =
        '<section class="asistente-panel" id="asistente-panel" aria-label="Pregunta a Business Match" hidden>' +
        '  <button type="button" class="asistente-cerrar" aria-label="Cerrar">&times;</button>' +
        '  <h2>Pregunta a Business Match</h2>' +
        '  <label class="asistente-selector">Asistente <select></select></label>' +
        '  <canvas class="asistente-cara" width="64" height="72" role="img"></canvas>' +
        '  <p class="asistente-texto" aria-live="polite"></p>' +
        '  <a class="asistente-enlace" hidden></a>' +
        '  <details class="asistente-faq"><summary>Preguntas frecuentes</summary><div></div></details>' +
        '  <form class="asistente-form">' +
        '    <label for="asistente-pregunta">Escribe tu pregunta</label>' +
        '    <div><input type="text" id="asistente-pregunta" maxlength="120" autocomplete="off"><button type="submit">Enviar</button></div>' +
        '  </form>' +
        '  <small></small>' +
        '</section>' +
        '<button type="button" class="asistente-abrir" aria-expanded="false" aria-controls="asistente-panel">¿Te ayudo?</button>';
    document.body.appendChild(caja);

    const busca = s => caja.querySelector(s);
    const panel = busca(".asistente-panel");
    const abrir = busca(".asistente-abrir");
    const texto = busca(".asistente-texto");
    const enlace = busca(".asistente-enlace");
    const selector = busca("select");
    const entrada = busca("#asistente-pregunta");
    const cara = busca("canvas");
    const lienzo = cara.getContext("2d");
    const hoja = new Image();
    const audio = new Audio();
    let gesto = "reposo";
    let contexto = null, analizador = null, datos = null;

    // el analizador mide el volumen para mover la boca
    function prepararAnalizador() {
        if (contexto) { contexto.resume(); return; }
        contexto = new AudioContext();
        analizador = contexto.createAnalyser();
        analizador.fftSize = 512;
        datos = new Uint8Array(analizador.fftSize);
        contexto.createMediaElementSource(audio).connect(analizador);
        analizador.connect(contexto.destination);
    }

    function boca() {
        if (!analizador || audio.paused) return CERRADA;
        analizador.getByteTimeDomainData(datos);
        let suma = 0;
        for (const v of datos) suma += (v - 128) * (v - 128);
        const volumen = Math.sqrt(suma / datos.length);
        if (volumen > 14) return ABIERTA;
        return volumen > 4 ? MEDIA : CERRADA;
    }

    let ultimo = 0, animacion = 0;
    function pintar(ahora) {
        animacion = requestAnimationFrame(pintar);
        if (ahora - ultimo < 90 || !hoja.complete || !hoja.naturalWidth) return;
        ultimo = ahora;
        let fila = boca();
        if (fila === CERRADA && ahora % 3800 < 150) fila = PARPADEO;
        lienzo.clearRect(0, 0, 64, 72);
        lienzo.drawImage(hoja, GESTO[gesto] * 64, fila * 72, 64, 72, 0, 0, 64, 72);
    }

    function responder(clave) {
        const r = RESPUESTAS[clave];
        gesto = r.gesto;
        texto.textContent = r.texto();
        enlace.hidden = !r.enlace;
        if (r.enlace) {
            enlace.textContent = r.enlace[0];
            enlace.href = recurso(r.enlace[1]);
        }
        prepararAnalizador();
        audio.src = recurso("audios/" + avatar.carpeta + "/" + r.audio);
        // si falta el audio se queda el texto escrito
        audio.play().catch(() => gesto = "reposo");
    }

    function ponerAvatar(nuevo) {
        avatar = nuevo;
        audio.pause();
        selector.value = nuevo.carpeta;
        hoja.src = recurso("img/avatar/" + nuevo.carpeta + ".png");
        cara.setAttribute("aria-label", "Avatar pixel art de " + nuevo.nombre);
        busca("small").textContent = "Asistente automático. Avatar dibujado con ayuda de IA y voz clonada de " +
            nuevo.nombre + " con HeyGen, con su consentimiento.";
    }

    function mostrar(visible) {
        panel.hidden = !visible;
        abrir.setAttribute("aria-expanded", visible);
        cancelAnimationFrame(animacion);
        if (visible) {
            // cada vez que se abre sale uno al azar
            ponerAvatar(disponibles[Math.floor(Math.random() * disponibles.length)]);
            animacion = requestAnimationFrame(pintar);
            responder("saludo");
        } else {
            audio.pause();
            gesto = "reposo";
            abrir.focus();
        }
    }

    for (const a of AVATARES) {
        const opcion = new Option(a.listo ? a.nombre : a.nombre + " (próximamente)", a.carpeta);
        opcion.disabled = !a.listo;
        selector.add(opcion);
    }
    selector.addEventListener("change", () => {
        ponerAvatar(AVATARES.find(a => a.carpeta === selector.value));
        responder("saludo");
    });

    for (const [pregunta, clave] of PREGUNTAS_FRECUENTES) {
        const b = document.createElement("button");
        b.type = "button";
        b.textContent = pregunta;
        b.addEventListener("click", () => {
            busca("details").open = false;
            responder(clave);
        });
        busca(".asistente-faq div").appendChild(b);
    }

    busca("form").addEventListener("submit", (e) => {
        e.preventDefault();
        if (!entrada.value.trim()) return;
        responder(elegirRespuesta(entrada.value));
        entrada.value = "";
    });

    audio.addEventListener("ended", () => gesto = "reposo");
    abrir.addEventListener("click", () => mostrar(panel.hidden));
    busca(".asistente-cerrar").addEventListener("click", () => mostrar(false));
    document.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !panel.hidden) mostrar(false);
    });
})();
