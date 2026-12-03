// vinetas.js · Concursos como tira de cómic horizontal (concursos.php + css/vinetas.css).
// Mejora progresiva: sin JS las cuatro viñetas se ven apiladas y cada vídeo se reproduce con sus controles.
// Con «reducir movimiento» se quedan apiladas y sin estela; solo funcionan las pestañas y el respaldo del vídeo.
// La tira usa scroll-snap nativo (swipe en móvil y scroll horizontal del trackpad); aquí se añaden
// flechas, puntos, teclado, arrastre con ratón y la estrella que sigue a la viñeta que se va (GSAP local).

const calma = matchMedia("(prefers-reduced-motion: reduce)").matches;
const raiz = document.querySelector("[data-vinetas]");
const vinetas = raiz ? [...raiz.querySelectorAll(".vineta")] : [];
const pestanas = [...document.querySelectorAll(".pestana")];
const infos = [...document.querySelectorAll(".categoria-info")];

// ---------- respaldo: si falla el archivo o el formato, queda el póster con su aviso ----------
vinetas.forEach((v) => {
    const video = v.querySelector("video");
    const respaldo = v.querySelector(".video-respaldo");
    if (!video || !respaldo) return;
    const mostrar = () => { video.hidden = true; respaldo.hidden = false; };
    video.addEventListener("error", mostrar);
    video.querySelector("source")?.addEventListener("error", mostrar);
});

const carrusel = raiz && !calma && vinetas.length > 1 ? iniciarCarrusel() : null;

// ---------- pestañas por categoría (en los dos modos) ----------
function elegir(cat) {
    pestanas.forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.cat === cat)));
    vinetas.forEach((v) => {
        v.hidden = cat !== "" && v.dataset.categoria !== cat;
        if (v.hidden) v.querySelector("video")?.pause();
    });
    infos.forEach((i) => { i.hidden = i.dataset.cat !== cat; });
    carrusel?.refrescar();
}
pestanas.forEach((b) => b.addEventListener("click", () => elegir(b.dataset.cat)));
elegir("");

// ---------- la tira ----------
function iniciarCarrusel() {
    const pista = raiz.querySelector(".vinetas-pista");
    const mando = raiz.querySelector(".vinetas-mando");
    const cajaPuntos = raiz.querySelector(".vinetas-puntos");
    const puntos = [...raiz.querySelectorAll("[data-vineta-punto]")];
    const [anterior, siguiente] = [...raiz.querySelectorAll("[data-vineta-ir]")];
    const textoActual = raiz.querySelector("[data-vineta-actual]");
    const textoTotal = raiz.querySelector("[data-vineta-total]");
    const capa = raiz.querySelector(".vinetas-estela");
    if (!pista || !mando || !capa) return null;

    raiz.classList.add("vinetas-js");
    mando.hidden = false;
    if (cajaPuntos) cajaPuntos.hidden = false;

    let activa = null;
    let destino = null; // viñeta a la que va un scroll programado (mientras, el scroll no cambia la activa)
    let plazoDestino = 0;
    const visibles = () => vinetas.filter((v) => !v.hidden);
    const dos = (n) => String(n).padStart(2, "0");
    const centroDe = (v) => v.offsetLeft + v.offsetWidth / 2;
    const scrollPara = (v) => centroDe(v) - pista.clientWidth / 2;

    function masCercana() {
        const c = pista.scrollLeft + pista.clientWidth / 2;
        let mejor = null;
        let distancia = Infinity;
        for (const v of visibles()) {
            const d = Math.abs(centroDe(v) - c);
            if (d < distancia) { distancia = d; mejor = v; }
        }
        return mejor;
    }

    function marcar(v, conEstela = true) {
        if (!v || v === activa) return;
        const saliente = activa;
        activa = v;
        const lista = visibles();
        const i = lista.indexOf(v);
        vinetas.forEach((x) => x.classList.toggle("vineta-activa", x === v));
        textoActual.textContent = dos(i + 1);
        textoTotal.textContent = dos(lista.length);
        puntos.forEach((p) => {
            const suya = vinetas[Number(p.dataset.vinetaPunto)];
            p.hidden = !suya || suya.hidden;
            p.setAttribute("aria-current", String(suya === v));
        });
        anterior.disabled = i <= 0;
        siguiente.disabled = i >= lista.length - 1;
        if (saliente) {
            saliente.querySelector("video")?.pause();
            const j = lista.indexOf(saliente);
            if (conEstela && j !== -1) lanzarEstela(saliente, j < i ? -1 : 1);
        }
    }

    function ir(v, suave = true) {
        if (!v) return;
        destino = v;
        plazoDestino = performance.now() + 900;
        marcar(v);
        pista.scrollTo({ left: scrollPara(v), behavior: suave ? "smooth" : "auto" });
    }
    function paso(d) {
        const lista = visibles();
        const i = lista.indexOf(activa);
        const j = Math.max(0, Math.min(lista.length - 1, i + d));
        if (j !== i) ir(lista[j]);
    }

    // scroll (swipe, trackpad, rueda con mayúsculas, arrastre): la viñeta más centrada pasa a activa
    let pedido = 0;
    pista.addEventListener("scroll", () => {
        if (pedido) return;
        pedido = requestAnimationFrame(() => {
            pedido = 0;
            const cerca = masCercana();
            if (destino) {
                if (cerca === destino || performance.now() > plazoDestino) destino = null;
                else return;
            }
            marcar(cerca);
        });
    }, { passive: true });

    // botones
    anterior.addEventListener("click", () => paso(-1));
    siguiente.addEventListener("click", () => paso(1));
    puntos.forEach((p) => p.addEventListener("click", () => ir(vinetas[Number(p.dataset.vinetaPunto)])));

    // teclado: flechas, Inicio y Fin (sin robar las flechas a los controles del vídeo)
    raiz.addEventListener("keydown", (e) => {
        if (e.altKey || e.ctrlKey || e.metaKey || e.target.closest("video")) return;
        const lista = visibles();
        if (e.key === "ArrowRight") paso(1);
        else if (e.key === "ArrowLeft") paso(-1);
        else if (e.key === "Home") ir(lista[0]);
        else if (e.key === "End") ir(lista[lista.length - 1]);
        else return;
        e.preventDefault();
    });
    // con Tab, la viñeta que recibe el foco se centra (así nunca hay foco en un texto plegado)
    vinetas.forEach((v) => v.addEventListener("focusin", () => { if (v !== activa) ir(v); }));

    // arrastre con ratón (el táctil ya lo hace el navegador)
    let arrastre = null;
    let acabaDeArrastrar = false;
    pista.addEventListener("pointerdown", (e) => {
        if (e.pointerType !== "mouse" || e.button !== 0 || e.target.closest("video, button, a")) return;
        arrastre = { x: e.clientX, izquierda: pista.scrollLeft, movido: false, id: e.pointerId, desde: activa };
    });
    pista.addEventListener("pointermove", (e) => {
        if (!arrastre || e.pointerId !== arrastre.id) return;
        const dx = e.clientX - arrastre.x;
        if (!arrastre.movido && Math.abs(dx) > 6) {
            arrastre.movido = true;
            pista.setPointerCapture(e.pointerId);
            pista.classList.add("arrastrando");
        }
        if (arrastre.movido) pista.scrollLeft = arrastre.izquierda - dx;
    });
    const soltar = (e) => {
        if (!arrastre || e.pointerId !== arrastre.id) return;
        const { movido, desde } = arrastre;
        const dx = e.clientX - arrastre.x;
        arrastre = null;
        if (!movido) return;
        pista.classList.remove("arrastrando");
        acabaDeArrastrar = true;
        setTimeout(() => { acabaDeArrastrar = false; }, 0);
        // un tirón corto ya pasa a la vecina; uno largo se queda en la más centrada
        const lista = visibles();
        let meta = masCercana();
        if (meta === desde && Math.abs(dx) > 40) {
            const i = lista.indexOf(desde) + (dx < 0 ? 1 : -1);
            meta = lista[Math.max(0, Math.min(lista.length - 1, i))];
        }
        ir(meta);
    };
    pista.addEventListener("pointerup", soltar);
    pista.addEventListener("pointercancel", soltar);
    pista.addEventListener("click", (e) => { if (acabaDeArrastrar) { e.preventDefault(); e.stopPropagation(); } }, true);
    pista.addEventListener("dragstart", (e) => e.preventDefault());
    // un clic en una viñeta plegada la trae al centro (en lugar de abrir su enlace o su vídeo)
    pista.addEventListener("click", (e) => {
        const v = e.target.closest(".vineta");
        if (v && v !== activa) { e.preventDefault(); ir(v); }
    });

    // al cambiar el tamaño, la activa sigue centrada
    new ResizeObserver(() => { if (activa) pista.scrollTo({ left: scrollPara(activa), behavior: "auto" }); }).observe(pista);

    // ---------- estrella con estela ----------
    // Recorre el canto superior de la viñeta saliente hasta la esquina por la que se va y baja un poco
    // por el lateral. Como la viñeta también se desplaza, la estrella la sigue fotograma a fotograma.
    const estrella = capa.querySelector(".ve-estrella");
    const halo = capa.querySelector(".ve-halo");
    const rastro = capa.querySelector(".ve-rastro");
    const LARGO_RASTRO = 160; // ancho del .ve-rastro en css/vinetas.css
    const { gsap } = window;
    let vuelo = null;

    function lanzarEstela(panel, dir) {
        const marco = panel.querySelector(".vineta-marco") || panel;
        vuelo?.kill();
        const estado = { p: 0 };
        let previo = null;
        let largo = 0;
        const dibujar = () => {
            const caja = capa.getBoundingClientRect();
            const r = marco.getBoundingClientRect();
            const p = estado.p;
            const esquina = dir < 0 ? r.left : r.right;
            let x;
            let y;
            if (p < 0.62) {
                const q = p / 0.62;
                x = r.left + r.width / 2 + (esquina - (r.left + r.width / 2)) * q;
                y = r.top;
            } else {
                const q = (p - 0.62) / 0.38;
                x = esquina;
                y = r.top + r.height * 0.32 * q;
            }
            x -= caja.left;
            y -= caja.top;
            const vx = previo ? x - previo.x : 0;
            const vy = previo ? y - previo.y : 0;
            previo = { x, y };
            const velocidad = Math.hypot(vx, vy);
            largo += (Math.min(LARGO_RASTRO, Math.max(18, velocidad * 7)) - largo) * 0.35;
            const angulo = velocidad > 0.5 ? Math.atan2(vy, vx) : (dir < 0 ? Math.PI : 0);
            const brillo = p < 0.12 ? p / 0.12 : p > 0.8 ? (1 - p) / 0.2 : 1;
            estrella.style.transform = `translate3d(${x}px, ${y}px, 0) rotate(${p * 300 * -dir}deg) scale(${0.7 + brillo * 0.4})`;
            halo.style.transform = `translate3d(${x}px, ${y}px, 0) scale(${0.6 + brillo * 0.5})`;
            rastro.style.transform = `translate3d(${x - LARGO_RASTRO}px, ${y}px, 0) rotate(${angulo}rad) scaleX(${largo / LARGO_RASTRO})`;
            estrella.style.opacity = String(brillo);
            halo.style.opacity = String(brillo * 0.9);
            rastro.style.opacity = String(brillo * 0.95);
        };
        const apagar = () => {
            estrella.style.opacity = halo.style.opacity = rastro.style.opacity = "0";
            vuelo = null;
        };
        if (gsap) {
            vuelo = gsap.to(estado, { p: 1, duration: 0.8, ease: "power2.inOut", onUpdate: dibujar, onComplete: apagar });
        } else {
            // sin GSAP: mismo recorrido con requestAnimationFrame
            const t0 = performance.now();
            let id = 0;
            const curva = (t) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);
            const fotograma = (ahora) => {
                const t = Math.min(1, (ahora - t0) / 800);
                estado.p = curva(t);
                dibujar();
                if (t < 1) id = requestAnimationFrame(fotograma);
                else apagar();
            };
            id = requestAnimationFrame(fotograma);
            vuelo = { kill: () => cancelAnimationFrame(id) };
        }
    }

    function refrescar() {
        const lista = visibles();
        const v = lista.includes(activa) ? activa : lista[0];
        activa = null;
        destino = null;
        marcar(v, false);
        if (v) pista.scrollTo({ left: scrollPara(v), behavior: "auto" });
    }

    return { refrescar };
}
