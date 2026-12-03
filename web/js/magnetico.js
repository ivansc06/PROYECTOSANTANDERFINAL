// Botones magnéticos: se acercan un poco al ratón cuando pasa cerca.
// Se usa la propiedad CSS «translate» (no «transform») para no pisar los
// efectos :hover que ya tienen los botones en hola.css.
// Se activa en [data-magnetico] y en los botones principales.
import { menosMovimiento, punteroFino } from "./preferencias.js";

const SELECTOR = "[data-magnetico], .btn-feria, .inscribete";
const FUERZA = 0.3;   // fracción de la distancia al centro
const MAXIMO = 10;    // px

export function iniciarMagnetico() {
    if (!punteroFino() || menosMovimiento()) return;

    document.querySelectorAll(SELECTOR).forEach((el) => {
        if (el.closest(".asistente")) return; // el asistente se queda quieto
        const actual = { x: 0, y: 0 };
        const objetivo = { x: 0, y: 0 };
        let anim = 0;

        const paso = () => {
            actual.x += (objetivo.x - actual.x) * 0.2;
            actual.y += (objetivo.y - actual.y) * 0.2;
            el.style.translate = `${actual.x.toFixed(2)}px ${actual.y.toFixed(2)}px`;
            if (Math.abs(objetivo.x - actual.x) + Math.abs(objetivo.y - actual.y) > 0.05) anim = requestAnimationFrame(paso);
            else {
                anim = 0;
                if (!objetivo.x && !objetivo.y) el.style.translate = "";
            }
        };
        const mover = () => anim || (anim = requestAnimationFrame(paso));

        el.addEventListener("pointermove", (e) => {
            if (e.pointerType !== "mouse") return;
            const r = el.getBoundingClientRect();
            const dx = (e.clientX - (r.left + r.width / 2)) * FUERZA;
            const dy = (e.clientY - (r.top + r.height / 2)) * FUERZA;
            objetivo.x = Math.max(-MAXIMO, Math.min(MAXIMO, dx));
            objetivo.y = Math.max(-MAXIMO, Math.min(MAXIMO, dy));
            mover();
        });
        el.addEventListener("pointerleave", () => {
            objetivo.x = objetivo.y = 0;
            mover();
        });
    });
}
