// Cursor con la estrella de La Salle: la estrella va pegada al ratón, un aro la sigue
// con retraso suave y deja una estela corta. Crece sobre enlaces y botones.
// Solo con ratón y sin «reducir movimiento». Con teclado o táctil vuelve el cursor normal.
import { menosMovimiento, punteroFino } from "./preferencias.js";

const INTERACTIVOS = "a, button, [role='button'], summary, label, select, input[type='submit'], input[type='button'], [data-cursor='grande']";
const TEXTO = "input:not([type='submit']):not([type='button']):not([type='checkbox']):not([type='radio']), textarea, [contenteditable='true']";
const PUNTOS_ESTELA = 6;

// El cursor animado solo existe en el inicio; en el resto de páginas se usa el cursor normal del sistema
// (visible sobre cualquier fondo y con la mano en los elementos pulsables).
function esInicio() {
    const ruta = location.pathname.replace(/\/+$/, "");
    const ultimo = ruta.split("/").pop();
    return ultimo === "" || ultimo === "web" || ultimo === "index.php" || ultimo === "index";
}

export function iniciarCursor() {
    if (!esInicio() || !punteroFino() || menosMovimiento()) return;

    const raiz = document.documentElement;
    const capa = document.createElement("div");
    capa.className = "cursor-capa";
    capa.setAttribute("aria-hidden", "true");
    capa.innerHTML =
        '<div class="cursor-aro"></div>' +
        Array.from({ length: PUNTOS_ESTELA }, () => '<div class="cursor-estela"></div>').join("") +
        '<img class="cursor-estrella" src="' + new URL("../img/estrella-lasalle.svg", import.meta.url).href + '" alt="" width="26" height="28" draggable="false">';
    document.body.appendChild(capa);

    const estrella = capa.querySelector(".cursor-estrella");
    const aro = capa.querySelector(".cursor-aro");
    const estela = [...capa.querySelectorAll(".cursor-estela")];

    const raton = { x: -100, y: -100 };
    const seguidor = { x: -100, y: -100 };
    const puntos = estela.map(() => ({ x: -100, y: -100 }));
    let activo = false;
    let parado = true;
    let giro = 0;

    function encender() {
        if (activo) return;
        activo = true;
        raiz.classList.add("cursor-propio");
        if (parado) {
            parado = false;
            requestAnimationFrame(bucle);
        }
    }
    function apagar() {
        activo = false;
        raiz.classList.remove("cursor-propio");
    }

    window.addEventListener(
        "pointermove",
        (e) => {
            if (e.pointerType !== "mouse") return apagar();
            raton.x = e.clientX;
            raton.y = e.clientY;
            if (!activo) {
                // primera vez: sin animación desde la esquina
                seguidor.x = raton.x;
                seguidor.y = raton.y;
                puntos.forEach((p) => ((p.x = raton.x), (p.y = raton.y)));
            }
            encender();
        },
        { passive: true }
    );
    // con el teclado se usa el cursor normal hasta que se vuelva a mover el ratón
    window.addEventListener("keydown", (e) => {
        if (e.key === "Tab") apagar();
    });
    document.addEventListener("mouseleave", () => capa.classList.add("cursor-fuera"));
    document.addEventListener("mouseenter", () => capa.classList.remove("cursor-fuera"));
    window.addEventListener("pointerdown", () => capa.classList.add("cursor-pulsado"));
    window.addEventListener("pointerup", () => capa.classList.remove("cursor-pulsado"));

    // crecer sobre enlaces/botones; esconderse sobre cajas de texto
    document.addEventListener("pointerover", (e) => {
        const t = e.target instanceof Element ? e.target : null;
        capa.classList.toggle("cursor-enlace", !!t?.closest(INTERACTIVOS));
        capa.classList.toggle("cursor-texto", !!t?.closest(TEXTO));
    });

    function bucle() {
        if (!activo) {
            parado = true;
            return;
        }
        seguidor.x += (raton.x - seguidor.x) * 0.18;
        seguidor.y += (raton.y - seguidor.y) * 0.18;
        // cada punto de la estela persigue al anterior
        let ant = raton;
        puntos.forEach((p, i) => {
            p.x += (ant.x - p.x) * 0.45;
            p.y += (ant.y - p.y) * 0.45;
            estela[i].style.transform = `translate3d(${p.x}px, ${p.y}px, 0) scale(${1 - i / PUNTOS_ESTELA})`;
            ant = p;
        });
        // la estrella gira un poco según la velocidad
        const vel = raton.x - seguidor.x;
        giro += (vel * 0.4 - giro) * 0.1;
        estrella.style.transform = `translate3d(${raton.x}px, ${raton.y}px, 0) rotate(${giro}deg)`;
        aro.style.transform = `translate3d(${seguidor.x}px, ${seguidor.y}px, 0)`;
        requestAnimationFrame(bucle);
    }
}
