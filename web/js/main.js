// Punto de entrada. Se carga como módulo al final de la página (footer.php),
// así que el HTML ya está pintado: primero el contenido y las interacciones,
// y la escena 3D al final, cuando el navegador está libre.
import { iniciarCursor } from "./cursor.js";
import { iniciarScroll } from "./scroll.js";
import { iniciarTransiciones } from "./transiciones.js";
import { iniciarTilt } from "./tilt.js";
import { iniciarMagnetico } from "./magnetico.js";
import { menosMovimiento, hayWebGL } from "./preferencias.js";

// Cada parte va en su try: si una falla, las demás siguen funcionando.
function seguro(nombre, fn) {
    try {
        fn();
    } catch (e) {
        console.warn(`[${nombre}]`, e);
    }
}

seguro("transiciones", iniciarTransiciones);
seguro("scroll", iniciarScroll);
seguro("cursor", iniciarCursor);
seguro("tilt", iniciarTilt);
seguro("magnetico", iniciarMagnetico);
window.__animListo = true;

// Portada 3D: solo si existe su contenedor.
const contenedor = document.querySelector("[data-escena-portada]");
if (contenedor) {
    if (menosMovimiento() || !hayWebGL()) {
        contenedor.classList.add("escena-estatica");
    } else {
        const cargar = () =>
            import("./escena-portada.js")
                .then((m) => m.iniciarEscena(contenedor))
                .catch((e) => {
                    console.warn("[escena]", e);
                    contenedor.classList.add("escena-estatica");
                });
        // después de que cargue todo lo demás (fuentes, imágenes)
        const cuandoLibre = () => ("requestIdleCallback" in window ? requestIdleCallback(cargar, { timeout: 800 }) : setTimeout(cargar, 200));
        if (document.readyState === "complete") cuandoLibre();
        else window.addEventListener("load", cuandoLibre, { once: true });
    }
}
