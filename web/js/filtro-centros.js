// Filtro en vivo de la lista de centros con animación (GSAP Flip).
// Mejora progresiva: sin JS, el formulario sigue buscando en el servidor.
import { menosMovimiento } from "./preferencias.js";

const campo = document.querySelector("#q");
const lista = document.querySelector(".stands-lista");
const resumen = document.querySelector(".directorio-resumen strong");

if (campo && lista && resumen) {
    const tarjetas = [...lista.querySelectorAll(".stand-tarjeta")];
    const quitarTildes = (t) => t.normalize("NFD").replace(/[̀-ͯ]/g, "").toLowerCase();
    const textos = tarjetas.map((t) => quitarTildes(t.dataset.texto || t.textContent));
    const { gsap } = window;
    const Flip = window.Flip;
    const animar = gsap && Flip && !menosMovimiento();
    if (animar) gsap.registerPlugin(Flip);

    const titulos = [...lista.querySelectorAll("[data-grupo-titulo]")]; // rótulos «Centros anfitriones» / «Resto de centros»
    const aviso = document.createElement("p");
    aviso.className = "directorio-vacio";
    aviso.textContent = "Prueba con otro nombre o con las siglas del centro.";
    aviso.hidden = true;
    lista.after(aviso);

    function filtrar() {
        const q = quitarTildes(campo.value.trim());
        const estado = animar ? Flip.getState(tarjetas) : null;
        let visibles = 0;
        tarjetas.forEach((t, i) => {
            const ok = q === "" || textos[i].includes(q);
            t.hidden = !ok;
            if (ok) visibles++;
        });
        titulos.forEach((r) => { r.hidden = !tarjetas.some((t) => !t.hidden && t.dataset.grupo === r.dataset.grupoTitulo); });
        resumen.textContent = `${visibles} ${visibles === 1 ? "stand" : "stands"}`;
        aviso.hidden = visibles !== 0;
        if (estado) {
            Flip.from(estado, {
                duration: 0.45,
                ease: "power2.out",
                absolute: true,
                onEnter: (el) => gsap.fromTo(el, { opacity: 0, scale: 0.9 }, { opacity: 1, scale: 1, duration: 0.35 }),
                onLeave: (el) => gsap.to(el, { opacity: 0, scale: 0.9, duration: 0.25 }),
            });
        }
    }

    campo.addEventListener("input", filtrar);
    if (campo.value) filtrar();
}
