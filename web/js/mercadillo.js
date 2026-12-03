// Mercadillo isométrico de empresas (empresas.php y empresa.php).
// - Vista «Plaza» en escritorio: los puestos se colocan al tresbolillo, como en una plaza
//   vista en isométrico (fila par en columnas pares, fila impar en impares), con árboles,
//   una piscina con flotador y montones de monedas en los huecos.
// - Vista «Tarjetas» (la misma que sin JS) y lista en pantallas estrechas (solo CSS).
// - Buscador (sin importar tildes ni mayúsculas) y filtro por colegio. Acepta ?q= y ?centro=.
// - Las animaciones se pausan cuando el puesto no se ve.
// Todo el contenido es HTML del servidor: este archivo solo coloca y filtra.

const menosMovimiento = () => matchMedia("(prefers-reduced-motion: reduce)").matches;
const estrecho = matchMedia("(max-width: 767.98px)");
const ANCHO_MIN = 285; // ancho mínimo de una columna de la plaza
const CLAVE_VISTA = "mercadillo-vista";

document.documentElement.classList.add("mc-js");

// --- animaciones solo en pantalla (también en la ficha) ---
const puestosTodos = document.querySelectorAll(".puesto");
if ("IntersectionObserver" in window) {
    const io = new IntersectionObserver((entradas) => {
        entradas.forEach((e) => e.target.classList.toggle("vivo", e.isIntersecting));
    }, { rootMargin: "150px 0px" });
    puestosTodos.forEach((p) => io.observe(p));
} else {
    puestosTodos.forEach((p) => p.classList.add("vivo"));
}

function iniciarMercado(mercado) {
    const puestos = [...mercado.querySelectorAll(".puesto")];
    const buscador = document.getElementById("buscador");
    const filtroCentro = document.getElementById("filtro-centro");
    const resultados = document.getElementById("resultados");
    const sinResultados = document.getElementById("sin-resultados");
    const grupoVistas = document.querySelector(".mc-vistas");
    const botonesVista = grupoVistas ? [...grupoVistas.querySelectorAll("[data-vista]")] : [];

    // suelo que deriva despacio (regla R3 de docs/ESTRATEGIAS_VISUALES.md; estilos en mercadillo.css)
    if (!menosMovimiento() && !mercado.querySelector(".mc-suelo")) {
        const suelo = document.createElement("div");
        suelo.className = "mc-suelo";
        suelo.setAttribute("aria-hidden", "true");
        suelo.append(document.createElement("i"));
        mercado.prepend(suelo);
        mercado.classList.add("mc-con-suelo");
    }

    // texto de búsqueda de cada puesto, preparado una vez
    const quitarTildes = (s) => s.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
    puestos.forEach((p) => {
        p._texto = quitarTildes(`${p.dataset.nombre} ${p.dataset.sector} ${p.dataset.info} ${p.dataset.centro}`);
    });

    // vista elegida: la guardada, o «tarjetas» si se pide menos movimiento, o «plaza»
    let vista = menosMovimiento() ? "tarjetas" : "plaza";
    try {
        const guardada = localStorage.getItem(CLAVE_VISTA);
        if (guardada === "plaza" || guardada === "tarjetas") vista = guardada;
    } catch { /* sin almacenamiento: no pasa nada */ }

    // --- filtrar ---
    function filtrar() {
        const texto = quitarTildes(buscador.value.trim());
        const centro = filtroCentro.value;
        let visibles = 0;
        puestos.forEach((p) => {
            const coincide = p._texto.includes(texto) && (centro === "" || p.dataset.centro === centro);
            if (coincide && p.hidden) p.classList.add("recien");
            p.hidden = !coincide;
            if (coincide) visibles++;
        });
        resultados.textContent = visibles + (visibles === 1 ? " empresa" : " empresas");
        sinResultados.hidden = visibles !== 0;
        mercado.hidden = visibles === 0;
        colocar();
        setTimeout(() => puestos.forEach((p) => p.classList.remove("recien")), 500);
    }

    // --- colocar la plaza ---
    function colocar() {
        mercado.querySelectorAll(".mc-decor").forEach((d) => d.remove());
        const plaza = vista === "plaza" && !estrecho.matches;
        mercado.classList.toggle("modo-plaza", plaza);
        if (!plaza) {
            mercado.style.height = "";
            puestos.forEach((p) => {
                p.style.removeProperty("--x");
                p.style.removeProperty("--y");
                p.style.zIndex = "";
            });
            return;
        }
        const visibles = puestos.filter((p) => !p.hidden);
        if (!visibles.length) {
            mercado.style.height = "";
            return;
        }
        const estilo = getComputedStyle(mercado);
        const relleno = parseFloat(estilo.paddingLeft) || 0;
        const ancho = mercado.clientWidth - relleno * 2;
        const columnas = Math.max(2, Math.min(5, Math.floor(ancho / ANCHO_MIN)));
        const cw = ancho / columnas;
        mercado.style.setProperty("--cw", `${cw}px`);

        // alto del puesto más alto (con su ancho ya puesto)
        const alto = Math.max(...visibles.map((p) => p.offsetHeight));
        const paso = alto / 2 + 18;

        // huecos al tresbolillo: en la fila r, columnas con (c + r) par
        let fila = 0;
        let i = 0;
        const usados = [];
        while (i < visibles.length) {
            for (let c = 0; c < columnas && i < visibles.length; c++) {
                if ((c + fila) % 2) continue;
                const p = visibles[i++];
                p.style.setProperty("--x", `${relleno + c * cw}px`);
                p.style.setProperty("--y", `${relleno + fila * paso}px`);
                p.style.zIndex = String(fila + 1);
                usados.push(`${fila},${c}`);
            }
            if (i < visibles.length) fila++;
        }
        const ultima = fila;

        // decoración: arriba, en las columnas que la primera fila deja libres
        let n = 0;
        for (let c = 1; c < columnas; c += 2) {
            decorar(c % 4 === 3 ? "flores" : "arbol", relleno + c * cw, relleno, cw, paso - 10, n++);
        }
        // en los huecos de la última fila, piscina y monedas
        for (let c = 0; c < columnas; c++) {
            if ((c + ultima) % 2 || usados.includes(`${ultima},${c}`)) continue;
            decorar(n % 2 ? "monedas" : "piscina", relleno + c * cw, relleno + ultima * paso + alto * 0.18, cw, alto * 0.62, n++);
        }
        // abajo, en las columnas que la última fila deja libres (debajo de la penúltima)
        const yAbajo = relleno + (ultima - 1) * paso + alto + 12;
        for (let c = 0; c < columnas; c++) {
            if (!((c + ultima) % 2)) continue;
            if (ultima === 0) break;
            decorar(n % 3 === 0 ? "flores" : "arbol", relleno + c * cw, yAbajo, cw, paso - 20, n++);
        }
        const altoTotal = Math.max(relleno + ultima * paso + alto, ultima > 0 ? yAbajo + paso - 20 : 0) + relleno;
        mercado.style.height = `${Math.ceil(altoTotal)}px`;

        // tras la primera colocación, los cambios se animan
        if (!mercado.classList.contains("colocado") && !menosMovimiento()) {
            requestAnimationFrame(() => requestAnimationFrame(() => mercado.classList.add("colocado")));
        }
    }

    // dibujos de relleno (decorativos)
    function decorar(tipo, x, y, ancho, alto, n) {
        const d = document.createElement("div");
        d.className = "mc-decor";
        d.setAttribute("aria-hidden", "true");
        const lado = Math.min(ancho * 0.8, alto);
        let w = lado;
        if (tipo === "piscina") w = Math.min(ancho * 0.9, alto * 1.6);
        d.style.width = `${w}px`;
        d.style.transform = `translate(${x + (ancho - w) / 2}px, ${y + Math.max(0, alto - w * PROPORCION[tipo])}px)`;
        d.innerHTML = DIBUJOS[tipo](n);
        mercado.appendChild(d);
    }

    // --- vista Plaza / Tarjetas ---
    function ponerVista(nueva, guardar) {
        vista = nueva;
        botonesVista.forEach((b) => b.setAttribute("aria-pressed", String(b.dataset.vista === vista)));
        mercado.classList.remove("colocado");
        colocar();
        if (guardar) {
            try { localStorage.setItem(CLAVE_VISTA, vista); } catch { /* nada */ }
        }
    }
    if (grupoVistas) {
        grupoVistas.hidden = false;
        botonesVista.forEach((b) => b.addEventListener("click", () => ponerVista(b.dataset.vista, true)));
    }

    // pulsar el dibujo del puesto lleva a su ficha (con teclado se usa el enlace del nombre)
    puestos.forEach((p) => {
        const enlace = p.querySelector(".puesto-nombre a");
        p.querySelector(".puesto-escena")?.addEventListener("click", () => enlace && (location.href = enlace.href));
    });

    // filtros desde la dirección: empresas.php?centro=...&q=...
    const params = new URLSearchParams(location.search);
    if (params.get("q")) buscador.value = params.get("q");
    if (params.get("centro")) {
        const opcion = [...filtroCentro.options].find((o) => o.value === params.get("centro"));
        if (opcion) filtroCentro.value = opcion.value;
    }

    buscador.addEventListener("input", filtrar);
    filtroCentro.addEventListener("change", filtrar);
    estrecho.addEventListener("change", () => colocar());

    // recolocar si cambia el ancho (no el alto, que lo pone colocar())
    let anchoAnterior = mercado.clientWidth;
    let pedido = 0;
    new ResizeObserver(() => {
        if (mercado.clientWidth === anchoAnterior) return;
        anchoAnterior = mercado.clientWidth;
        cancelAnimationFrame(pedido);
        pedido = requestAnimationFrame(colocar);
    }).observe(mercado);
    // las fuentes pueden cambiar el alto de las placas
    document.fonts?.ready.then(() => colocar());
    window.addEventListener("load", () => colocar(), { once: true });

    ponerVista(vista, false);
    if (buscador.value || filtroCentro.value) filtrar();

}

// alto / ancho de cada dibujo de relleno
const PROPORCION = { arbol: 1.25, flores: 0.7, piscina: 0.62, monedas: 0.7 };

const DIBUJOS = {
    arbol: (n) => {
        const hojas = ["#7fd8aa", "#9fe2c0", "#6fcf9c"][n % 3];
        return `<svg viewBox="0 0 120 150"><ellipse cx="60" cy="140" rx="34" ry="9" fill="rgba(14,42,59,.16)"/>
<rect x="53" y="88" width="14" height="52" rx="6" fill="#c98b5e"/><rect x="60" y="88" width="7" height="52" rx="3" fill="#b0744a"/>
<circle cx="60" cy="64" r="44" fill="${hojas}"/><circle cx="74" cy="80" r="26" fill="#3fae7a" opacity=".35"/>
<circle cx="44" cy="46" r="15" fill="#fff" opacity=".35"/><circle cx="84" cy="40" r="5" fill="#ff9cc6"/><circle cx="36" cy="78" r="5" fill="#ffd100"/></svg>`;
    },
    flores: () => `<svg viewBox="0 0 160 112"><ellipse cx="80" cy="100" rx="66" ry="11" fill="rgba(14,42,59,.14)"/>
<circle cx="45" cy="70" r="30" fill="#7fd8aa"/><circle cx="85" cy="62" r="36" fill="#6fcf9c"/><circle cx="122" cy="74" r="26" fill="#9fe2c0"/>
<circle cx="40" cy="58" r="6" fill="#ff9cc6"/><circle cx="72" cy="44" r="6" fill="#ffd100"/><circle cx="98" cy="58" r="6" fill="#ff9cc6"/>
<circle cx="120" cy="66" r="6" fill="#b39bff"/><circle cx="60" cy="78" r="5" fill="#fff"/><circle cx="104" cy="82" r="5" fill="#ffad72"/></svg>`,
    piscina: () => `<svg viewBox="0 0 220 136"><polygon points="110,18 206,72 110,126 14,72" fill="rgba(14,42,59,.12)" transform="translate(0,6)"/>
<polygon points="110,10 210,66 110,122 10,66" fill="#fff"/><polygon points="110,10 210,66 210,74 110,130 10,74 10,66" fill="#e8eef3"/>
<polygon points="110,10 210,66 110,122 10,66" fill="#fff"/><polygon points="110,24 184,66 110,108 36,66" fill="#7cc8ff"/>
<polygon points="110,24 184,66 170,66 110,32 50,66 36,66" fill="#4fa9f0"/>
<path d="M70 70 q8 -4 16 0 M120 86 q8 -4 16 0 M132 58 q6 -3 12 0" stroke="#fff" stroke-width="3" fill="none" stroke-linecap="round" opacity=".8"/></svg>
<span class="mc-flotador mc-decor-anim"></span>`,
    monedas: () => {
        const moneda = (x, y) => `<ellipse cx="${x}" cy="${y + 5}" rx="22" ry="11" fill="#c48f00"/><ellipse cx="${x}" cy="${y}" rx="22" ry="11" fill="#ffd100"/><ellipse cx="${x}" cy="${y}" rx="14" ry="6.5" fill="none" stroke="#e9b200" stroke-width="2.5"/>`;
        let s = `<svg viewBox="0 0 160 112"><ellipse cx="80" cy="100" rx="64" ry="11" fill="rgba(14,42,59,.15)"/>`;
        [[58, 88], [58, 79], [58, 70], [58, 61], [100, 90], [100, 81], [100, 72], [80, 96], [80, 87], [80, 78], [80, 69], [80, 60], [80, 51]].forEach(([x, y]) => (s += moneda(x, y)));
        return s + "</svg>";
    },
};

// arranque (al final: usa PROPORCION y DIBUJOS, declarados arriba)
const mercado = document.querySelector("[data-mercado]");
if (mercado) iniciarMercado(mercado);
