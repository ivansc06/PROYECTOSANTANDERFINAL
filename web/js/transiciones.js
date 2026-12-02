// Transiciones entre páginas.
// Navegadores con View Transitions entre documentos (Chrome/Edge 126+, Safari 18.2+):
// lo hace el CSS solo (@view-transition en css/3d.css), aquí no hay nada que hacer.
// Resto: fundido corto con JS (salida al pulsar un enlace interno, entrada al cargar).
import { menosMovimiento } from "./preferencias.js";

export function iniciarTransiciones() {
    if (menosMovimiento()) return;
    if ("CSSViewTransitionRule" in window) return; // lo gestiona el navegador

    // Solo fundido de salida: uno de entrada haría parpadear la página nueva
    // (ya está pintada cuando llega este JS).
    const raiz = document.documentElement;
    raiz.classList.add("vt-alternativa");

    document.addEventListener("click", (e) => {
        const a = e.target instanceof Element ? e.target.closest("a[href]") : null;
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
        if (a.target && a.target !== "_self") return;
        if (a.hasAttribute("download") || a.dataset.bsToggle) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return;
        if (url.pathname === location.pathname && url.hash) return; // ancla en la misma página
        e.preventDefault();
        raiz.classList.add("vt-saliendo");
        setTimeout(() => (location.href = url.href), 220);
    });

    // al volver con «Atrás» (caché del navegador) la página tiene que verse
    window.addEventListener("pageshow", (e) => {
        if (e.persisted) raiz.classList.remove("vt-saliendo");
    });
}
