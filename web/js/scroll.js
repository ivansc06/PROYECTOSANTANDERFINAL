// Scroll con historia: Lenis (scroll suave) + GSAP ScrollTrigger.
// gsap y ScrollTrigger llegan como <script defer> clásicos (window.gsap).
// Contrato de atributos en js/LEEME.md.
import Lenis from "lenis";
import { menosMovimiento } from "./preferencias.js";

const DURACION = 0.9;
const CURVA = "power3.out";

export function iniciarScroll() {
    const gsap = window.gsap;
    const ScrollTrigger = window.ScrollTrigger;
    const raiz = document.documentElement;

    // Sin GSAP o con «reducir movimiento»: todo visible, números ya puestos, nada se mueve.
    if (!gsap || !ScrollTrigger || menosMovimiento()) {
        raiz.classList.remove("js-anim");
        return;
    }
    gsap.registerPlugin(ScrollTrigger);

    // 1. Scroll suave
    const lenis = new Lenis({ lerp: 0.11, anchors: true, allowNestedScroll: true });
    lenis.on("scroll", ScrollTrigger.update);
    gsap.ticker.add((t) => lenis.raf(t * 1000));
    gsap.ticker.lagSmoothing(0);
    window.__lenis = lenis; // por si otra parte necesita pararlo (lenis.stop())

    const altoVentana = () => window.innerHeight;
    const yaVisible = (el) => el.getBoundingClientRect().top < altoVentana() * 0.9;

    // 1b. Texto de la portada: entra al cargar, pieza a pieza
    const portada = document.querySelectorAll(".portada-texto > *:not([data-anim])");
    if (portada.length) {
        gsap.from(portada, { opacity: 0, y: 28, duration: 1, ease: CURVA, stagger: 0.1, delay: 0.1 });
    }

    // 2. Elementos marcados con data-anim
    document.querySelectorAll("[data-anim]").forEach((el) => {
        const tipo = el.dataset.anim;
        const retraso = parseFloat(el.dataset.animRetraso || "0");
        if (tipo === "contar") return contar(el, gsap);

        const desde = { opacity: 0 };
        if (tipo === "subir") desde.y = 40;
        if (tipo === "escala") desde.scale = 0.9;
        if (tipo === "izquierda") desde.x = -50;
        if (tipo === "derecha") desde.x = 50;

        if (tipo === "grupo") {
            // los hijos directos entran uno detrás de otro
            gsap.fromTo(el.children, { opacity: 0, y: 30 }, {
                opacity: 1, y: 0, duration: DURACION, ease: CURVA, stagger: 0.09, delay: retraso,
                scrollTrigger: { trigger: el, start: "top 85%", once: true },
            });
            gsap.set(el, { opacity: 1 });
            return;
        }
        gsap.fromTo(el, desde, {
            opacity: 1, x: 0, y: 0, scale: 1, duration: DURACION, ease: CURVA, delay: retraso,
            scrollTrigger: { trigger: el, start: "top 88%", once: true },
        });
    });

    // 3. Secciones (.seccion) sin data-anim: título y bloques entran con ritmo
    document.querySelectorAll(".seccion").forEach((sec) => {
        if (sec.querySelector("[data-anim]") || yaVisible(sec)) return;
        const piezas = sec.querySelectorAll(":scope > .container > *, :scope > *:not(.container)");
        if (!piezas.length) return;
        gsap.from(piezas, {
            opacity: 0, y: 36, duration: DURACION, ease: CURVA, stagger: 0.08,
            scrollTrigger: { trigger: sec, start: "top 80%", once: true },
        });
    });

    // 4. Contador de la portada: las cajas «se montan» al llegar
    const cajas = document.querySelectorAll(".contador-caja");
    if (cajas.length && !yaVisible(cajas[0])) {
        gsap.from(cajas, {
            opacity: 0, y: 50, rotationX: -70, transformOrigin: "50% 100%", duration: 0.8, ease: "back.out(1.6)", stagger: 0.12,
            scrollTrigger: { trigger: cajas[0].parentElement, start: "top 85%", once: true },
        });
    }

    // 5. Parallax suave: data-parallax="0.2" (positivo = se queda atrás)
    document.querySelectorAll("[data-parallax]").forEach((el) => {
        const f = parseFloat(el.dataset.parallax) || 0.15;
        gsap.to(el, {
            yPercent: f * 100, ease: "none",
            scrollTrigger: { trigger: el.closest("section, header") || el, start: "top top", end: "bottom top", scrub: true },
        });
    });

    raiz.classList.remove("js-anim");
    // por si fuentes o imágenes cambian alturas
    window.addEventListener("load", () => ScrollTrigger.refresh(), { once: true });
}

// Cuenta desde 0 hasta el número escrito en el elemento (o data-anim-hasta).
// Respeta prefijos/sufijos: «+150 empresas» cuenta el 150 y deja «+» y « empresas».
function contar(el, gsap) {
    const texto = el.textContent;
    const m = texto.match(/-?\d[\d.]*(,\d+)?/);
    if (!m) return;
    const hasta = el.dataset.animHasta ? parseFloat(el.dataset.animHasta) : parseFloat(m[0].replace(/\./g, "").replace(",", "."));
    const decimales = (m[1] || "").length ? m[1].length - 1 : 0;
    const formato = new Intl.NumberFormat("es-ES", { minimumFractionDigits: decimales, maximumFractionDigits: decimales });
    const antes = texto.slice(0, m.index);
    const despues = texto.slice(m.index + m[0].length);
    const obj = { v: 0 };
    el.setAttribute("aria-label", texto.trim()); // el lector de pantalla lee el valor final
    gsap.to(obj, {
        v: hasta, duration: 1.6, ease: "power2.out",
        scrollTrigger: { trigger: el, start: "top 90%", once: true },
        onStart: () => gsap.set(el, { opacity: 1 }),
        onUpdate: () => (el.textContent = antes + formato.format(obj.v) + despues),
    });
    el.textContent = antes + formato.format(0) + despues;
}
