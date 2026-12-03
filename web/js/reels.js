// reels.js · capa «reels» (docs/ESTRATEGIAS_VISUALES.md, reglas R3, R7, R9, R11 y R12).
// Se carga en footer.php ANTES que main.js, como módulo. Todo es mejora progresiva:
// sin JS o con «reducir movimiento» el contenido se ve entero, en su sitio y con los números finales.
//
// Atributos (contrato, también en js/LEEME.md):
//   data-reel-cascada   en un contenedor: sus hijos entran en cascada de 60 ms al llegar con el scroll.
//   data-reel-contar=N  el número cuenta de 0 a N en 1200 ms (easeOutExpo) al entrar en pantalla.
//   data-reel-loop      la animación continua del elemento (deriva, robot) se pausa fuera de pantalla.

const calma = matchMedia("(prefers-reduced-motion: reduce)").matches;
const raiz = document.documentElement;
const CASCADA_MS = 60; // R7: un puesto cada 60 ms
const CUENTA_MS = 1200; // R9

if (!calma && "IntersectionObserver" in window) {
    raiz.classList.add("reel-listo");
    iniciarCascadas();
    iniciarContadores();
    iniciarLoops();
    iniciarVideos();
}

// ---------- cascadas: entrada escalonada al llegar (R7, R4) ----------
function iniciarCascadas() {
    const hijos = [];
    document.querySelectorAll("[data-reel-cascada]").forEach((c) => {
        [...c.children].forEach((h) => { if (h.tagName !== "SCRIPT") hijos.push(h); });
    });
    if (!hijos.length) return;
    hijos.forEach((h) => h.classList.add("reel-pieza"));

    const io = new IntersectionObserver((entradas) => {
        // los que llegan juntos se reparten el retraso en el orden del documento
        const nuevos = entradas.filter((e) => e.isIntersecting).map((e) => e.target);
        nuevos.sort((a, b) => (a.compareDocumentPosition(b) & Node.DOCUMENT_POSITION_FOLLOWING ? -1 : 1));
        nuevos.forEach((el, i) => {
            io.unobserve(el);
            el.style.setProperty("--reel-i", String(Math.min(i, 24)));
            el.classList.add("reel-visto");
            // al acabar se quita la animación: así no se repite al filtrar (display:none → visible)
            el.addEventListener("animationend", () => el.classList.add("reel-hecho"), { once: true });
            // por si la animación no llega a correr (pestaña oculta), a los 3 s queda fija
            setTimeout(() => el.classList.add("reel-hecho"), 600 + Math.min(i, 24) * CASCADA_MS + 2400);
        });
    }, { rootMargin: "0px 0px -8% 0px", threshold: 0.12 });
    hijos.forEach((h) => io.observe(h));
}

// ---------- números que cuentan (R9) ----------
function iniciarContadores() {
    const nums = document.querySelectorAll("[data-reel-contar]");
    if (!nums.length) return;
    const expoOut = (t) => (t >= 1 ? 1 : 1 - Math.pow(2, -10 * t));
    const formato = new Intl.NumberFormat("es-ES");
    const io = new IntersectionObserver((entradas) => {
        entradas.forEach((e) => {
            if (!e.isIntersecting) return;
            io.unobserve(e.target);
            const el = e.target;
            const hasta = parseInt(el.dataset.reelContar, 10) || 0;
            const t0 = performance.now();
            const paso = (ahora) => {
                const p = Math.min(1, (ahora - t0) / CUENTA_MS);
                el.textContent = formato.format(Math.round(hasta * expoOut(p)));
                if (p < 1) requestAnimationFrame(paso);
            };
            el.textContent = "0";
            requestAnimationFrame(paso);
        });
    }, { rootMargin: "0px 0px -15% 0px" }); // «top 85%»
    nums.forEach((n) => {
        // antes de llegar se ve el 0 (si el JS falla, queda el número real del HTML)
        const r = n.getBoundingClientRect();
        if (r.top > innerHeight * 0.85) n.textContent = "0";
        io.observe(n);
    });
}

// ---------- loops: fuera de pantalla se pausan (60 fps, R3) ----------
function iniciarLoops() {
    const loops = document.querySelectorAll("[data-reel-loop]");
    if (!loops.length) return;
    const io = new IntersectionObserver((entradas) => {
        entradas.forEach((e) => e.target.classList.toggle("reel-pausa", !e.isIntersecting));
    }, { rootMargin: "100px 0px" });
    loops.forEach((l) => io.observe(l));
    document.addEventListener("visibilitychange", () => raiz.classList.toggle("reel-oculta", document.hidden));
}

// ---------- concursos: póster con movimiento y botón de reproducir grande ----------
// El vídeo no se toca (se escalarían sus controles): encima va una capa con el póster que se mueve
// y un botón real. Al reproducir desaparecen y quedan los controles nativos.
function iniciarVideos() {
    document.querySelectorAll(".video-marco video").forEach((v) => {
        const marco = v.closest(".video-marco");
        const titulo = v.getAttribute("aria-label") || "vídeo";
        const poster = document.createElement("div");
        poster.className = "reel-poster";
        poster.setAttribute("aria-hidden", "true");
        if (v.poster) {
            const img = document.createElement("img");
            img.src = v.poster;
            img.alt = "";
            img.decoding = "async";
            poster.append(img);
        }
        const boton = document.createElement("button");
        boton.type = "button";
        boton.className = "rl-play";
        boton.setAttribute("aria-label", `Reproducir «${titulo}»`);
        boton.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M6 4l14 8-14 8z" fill="currentColor"/></svg>';
        v.after(poster, boton);

        const poner = () => {
            marco.classList.toggle("reproduciendo", !v.paused && !v.ended);
            if (v.ended) marco.classList.remove("empezado");
        };
        v.addEventListener("play", () => { marco.classList.add("empezado"); poner(); });
        v.addEventListener("pause", poner);
        v.addEventListener("ended", poner);
        boton.addEventListener("click", () => {
            v.play().then(() => v.focus()).catch(() => {});
        });
        // si el archivo falla, concursos.php enseña el respaldo: fuera la capa y el botón
        const quitar = () => { poster.remove(); boton.remove(); };
        v.addEventListener("error", quitar);
        v.querySelector("source")?.addEventListener("error", quitar);
    });
}
