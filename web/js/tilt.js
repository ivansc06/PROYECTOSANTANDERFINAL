// Tarjetas con inclinación 3D y brillo que sigue al ratón.
// Se activa en [data-tilt] y, por defecto, en todas las .tarjeta-centro.
// data-tilt="12" cambia los grados máximos (por defecto 8).
import { menosMovimiento, punteroFino } from "./preferencias.js";

export function iniciarTilt() {
    if (!punteroFino() || menosMovimiento()) return;

    document.querySelectorAll(".tarjeta-centro:not([data-tilt])").forEach((t) => t.setAttribute("data-tilt", ""));

    document.querySelectorAll("[data-tilt]").forEach((el) => {
        const max = parseFloat(el.dataset.tilt) || 8;
        let caja = null;
        let pedido = 0;
        let px = 0.5, py = 0.5;

        const pintar = () => {
            pedido = 0;
            const rx = (0.5 - py) * max * 2;
            const ry = (px - 0.5) * max * 2;
            el.style.transform = `perspective(900px) rotateX(${rx.toFixed(2)}deg) rotateY(${ry.toFixed(2)}deg) translateY(-5px)`;
            el.style.setProperty("--brillo-x", `${(px * 100).toFixed(1)}%`);
            el.style.setProperty("--brillo-y", `${(py * 100).toFixed(1)}%`);
        };

        el.addEventListener("pointerenter", () => {
            caja = el.getBoundingClientRect();
            el.classList.add("tilt-activo");
        });
        el.addEventListener("pointermove", (e) => {
            if (e.pointerType !== "mouse") return;
            caja ??= el.getBoundingClientRect();
            px = (e.clientX - caja.left) / caja.width;
            py = (e.clientY - caja.top) / caja.height;
            if (!pedido) pedido = requestAnimationFrame(pintar);
        });
        el.addEventListener("pointerleave", () => {
            cancelAnimationFrame(pedido);
            pedido = 0;
            caja = null;
            el.classList.remove("tilt-activo");
            el.style.transform = "";
        });
    });
}
