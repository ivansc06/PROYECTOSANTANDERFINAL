// mapa-programa.js · Entrada del programa (programa.php).
// 1. Estados en directo («Programado», «En emisión», «Finalizada») de la lista, los rótulos y el panel,
//    con data-inicio y data-fin (ms). Se recalculan cada 30 s.
// 2. Si hay WebGL2, enseña el «viaje por el sol» y carga js/programa-sol.js (three.js local).
//    Sin JS, sin WebGL o si algo falla, queda la lista, que es el contenido real.
import { menosMovimiento, esMovil, hayWebGL } from "./preferencias.js";

const raiz = document.querySelector("[data-programa]");
if (raiz) {
    try {
        iniciar(raiz);
    } catch (e) {
        console.warn("[programa]", e);
    }
}

function iniciar(raiz) {
    const TEXTO_ESTADO = { proximamente: "Programado", emision: "En emisión", finalizada: "Finalizada" };

    function estadoDe(el, ahora) {
        if (ahora >= Number(el.dataset.fin)) return "finalizada";
        if (ahora >= Number(el.dataset.inicio)) return "emision";
        return "proximamente";
    }
    function actualizarEstados() {
        const ahora = Date.now();
        raiz.querySelectorAll("[data-inicio]").forEach((el) => {
            const estado = estadoDe(el, ahora);
            el.querySelectorAll("[data-estado]").forEach((b) => {
                if (b.classList.contains("pm-rotulo")) return;
                b.textContent = TEXTO_ESTADO[estado];
                b.className = "estado estado-" + estado;
            });
            if (el.classList.contains("pm-rotulo")) {
                el.dataset.estado = estado;
                el.setAttribute("aria-label", el.dataset.etiqueta + ". " + TEXTO_ESTADO[estado]);
            }
        });
        raiz.dispatchEvent(new CustomEvent("pm:estados"));
    }
    actualizarEstados();
    setInterval(actualizarEstados, 30000);
    // el panel clona la ficha de la lista: al abrirlo se refresca su estado
    raiz.addEventListener("pm:refrescar", actualizarEstados);

    // ---------- viaje por el sol ----------
    const sol = raiz.querySelector(".pm-sol");
    if (!sol) return;
    if (!hayWebGL()) {
        raiz.classList.add("pm--sin-3d");
        return;
    }
    sol.hidden = false;
    sol.classList.add("pm-sol--cargando");
    raiz.querySelector(".pm-intro-sol")?.removeAttribute("hidden");

    import("./programa-sol.js")
        .then((m) => m.iniciarSol(raiz, { reducido: menosMovimiento(), movil: esMovil() }))
        .catch((e) => {
            // si la escena no arranca, se quita y queda la lista
            console.warn("[programa-sol]", e);
            sol.hidden = true;
            raiz.classList.add("pm--sin-3d");
        });
}
