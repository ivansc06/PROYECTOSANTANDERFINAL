// Robot mascota (robot-guia.php → robot_mascota(); estilos en css/inmersion.css).
// - Portada: al deslizar, el robot crece en la esquina y dice «¡Elige un puesto y entra!».
// - Páginas del menú: se asoma por el tejado del colegio del título (o por la esquina de arriba si la
//   página no tiene ese título) sin poder pulsarse. Al bajar unos 2 golpes de rueda (240 px) salta a la
//   esquina, saluda con la frase de la página y la web entra «en su mundo» (<body class="inmersion">).
// - Al pulsarlo (ratón, Enter o Espacio) se amplía y abre el menú de páginas. Escape lo cierra y devuelve
//   el foco; las flechas recorren los enlaces; al salir con Tab o pulsar fuera, se cierra solo.
// Con «reducir movimiento» hace lo mismo pero sin desplazamientos. Sin JS no se ve (el menú de arriba basta).

const caja = document.querySelector(".robot-mascota");
if (caja) iniciar(caja);

function iniciar(caja) {
    const modo = caja.dataset.modo;
    const boton = caja.querySelector(".rm-boton");
    const menu = caja.querySelector(".rm-menu");
    const bocadillo = caja.querySelector(".rm-bocadillo");
    const robot = caja.querySelector(".rm-robot");
    const quieto = matchMedia("(prefers-reduced-motion: reduce)").matches;
    const curva = "cubic-bezier(.22, 1, .36, 1)";
    let visible = false;
    let temporizadorHabla = 0;
    const robotPortada = modo === "portada" ? document.querySelector(".robot-portada") : null;

    // la frase de la página la deja robot_guia() cuando el robot vive en el título
    const frasePagina = document.querySelector(".robot-frase");
    if (frasePagina && frasePagina.dataset.frase) caja.dataset.frase = frasePagina.dataset.frase;
    bocadillo.textContent = caja.dataset.frase || "";

    caja.hidden = false;
    interactivo(false);

    // ---------- menú ----------
    const enlaces = () => Array.from(menu.querySelectorAll("a"));

    function abrir() {
        if (!visible) mostrar();
        menu.hidden = false;
        caja.classList.add("rm-abierto");
        caja.classList.remove("rm-habla");
        boton.setAttribute("aria-expanded", "true");
        const primero = menu.querySelector('a:not([aria-current])') || enlaces()[0];
        if (primero) primero.focus({ preventScroll: true });
    }

    function cerrar(devolverFoco) {
        if (menu.hidden) return;
        menu.hidden = true;
        caja.classList.remove("rm-abierto");
        boton.setAttribute("aria-expanded", "false");
        if (devolverFoco) boton.focus({ preventScroll: true });
    }

    boton.addEventListener("click", () => (menu.hidden ? abrir() : cerrar(true)));
    caja.addEventListener("keydown", (e) => {
        if (e.key === "Escape" && !menu.hidden) {
            e.preventDefault();
            cerrar(true);
            return;
        }
        if ((e.key === "ArrowDown" || e.key === "ArrowUp") && !menu.hidden) {
            const lista = enlaces();
            const i = lista.indexOf(document.activeElement);
            const siguiente = e.key === "ArrowDown" ? (i + 1) % lista.length : (i - 1 + lista.length) % lista.length;
            e.preventDefault();
            lista[siguiente].focus();
        }
    });
    // salir con Tab cierra el menú (un clic fuera lo resuelve el pointerdown de abajo)
    caja.addEventListener("focusout", (e) => {
        if (e.relatedTarget && !caja.contains(e.relatedTarget)) cerrar(false);
    });
    document.addEventListener("pointerdown", (e) => {
        if (!menu.hidden && !caja.contains(e.target) && !(robotPortada && robotPortada.contains(e.target))) cerrar(false);
    });

    // ---------- estados ----------
    function interactivo(si) {
        caja.inert = !si;
        if (si) caja.removeAttribute("aria-hidden");
        else caja.setAttribute("aria-hidden", "true");
    }

    function hablar(texto, ms) {
        bocadillo.textContent = texto;
        caja.classList.add("rm-habla");
        clearTimeout(temporizadorHabla);
        temporizadorHabla = setTimeout(() => {
            caja.classList.remove("rm-habla");
            bocadillo.textContent = caja.dataset.frase || "";
        }, ms);
    }

    // vuela desde el rectángulo «origen» hasta su sitio en la esquina (técnica FLIP: solo transform)
    function volarDesde(origen, duracion) {
        if (quieto || !origen || !robot.animate) return;
        const destino = robot.getBoundingClientRect();
        if (!destino.width || !origen.width) return;
        const dx = origen.left + origen.width / 2 - (destino.left + destino.width / 2);
        const dy = origen.top + origen.height / 2 - (destino.top + destino.height / 2);
        const s = Math.max(0.3, Math.min(2.5, origen.width / destino.width));
        robot.animate(
            [
                { transform: `translate(${dx}px, ${dy}px) scale(${s})` },
                { transform: `translate(${dx * 0.45}px, ${dy * 0.45 - 60}px) scale(${(s + 1) / 2}) rotate(-8deg)`, offset: 0.55 },
                { transform: "none" },
            ],
            { duration: duracion, easing: curva }
        );
    }

    function mostrar() {
        if (visible) return;
        visible = true;
        caja.classList.remove("rm-asoma");
        caja.classList.add("rm-visible");
        interactivo(true);
    }

    function ocultar() {
        if (!visible) return;
        cerrar(false);
        visible = false;
        caja.classList.remove("rm-visible", "rm-habla");
        interactivo(false);
    }

    // ---------- portada: crece al deslizar ----------
    if (modo === "portada") {
        const portada = document.querySelector(".portada-3d");
        const umbral = () => (portada ? portada.offsetHeight : innerHeight) * 0.45;
        let pendiente = false;
        const revisar = () => {
            pendiente = false;
            const y = scrollY;
            if (y > umbral() && !visible) {
                const origen = robotPortada ? robotPortada.querySelector("svg").getBoundingClientRect() : null;
                mostrar();
                if (origen && origen.bottom > 0) volarDesde(origen, 800);
                else if (!quieto && robot.animate) robot.animate([{ transform: "scale(.35)", opacity: 0 }, { transform: "none", opacity: 1 }], { duration: 600, easing: curva });
                hablar(caja.dataset.frase, 4500);
            } else if (y < umbral() * 0.6 && visible) {
                ocultar();
            }
        };
        addEventListener("scroll", () => { if (!pendiente) { pendiente = true; requestAnimationFrame(revisar); } }, { passive: true });
        revisar();
        // el robot de la portada también abre el menú al pulsarlo (con teclado: el de la esquina)
        if (robotPortada) {
            robotPortada.classList.add("rm-pulsable");
            robotPortada.addEventListener("click", () => {
                if (!menu.hidden) return cerrar(false);
                mostrar();
                abrir();
            });
        }
        return;
    }

    // ---------- páginas del menú: se asoma, aparece y abre la inmersión ----------
    const tituloRobot = document.querySelector(".titulo-inmersion .ti-robot");
    if (!tituloRobot) {
        // sin título de inmersión: se asoma por la esquina de arriba, junto al menú
        const nav = document.querySelector(".navbar-feria");
        if (nav) caja.style.setProperty("--rm-arriba", Math.round(nav.getBoundingClientRect().bottom) + "px");
        caja.classList.add("rm-asoma");
    }

    let activado = false;
    function activar() {
        if (activado) return;
        activado = true;
        removeEventListener("scroll", alDeslizar);
        const origen = (tituloRobot ? tituloRobot.querySelector("svg") : robot).getBoundingClientRect();
        document.body.classList.add("inmersion");
        if (tituloRobot) tituloRobot.classList.add("ti-robot-fuera");
        mostrar();
        volarDesde(origen, 900);
        caja.classList.add("rm-saluda");
        setTimeout(() => caja.classList.remove("rm-saluda"), 2000);
        setTimeout(() => hablar("¡Hola! " + (caja.dataset.frase || ""), 4200), quieto ? 0 : 650);
    }

    // «unos 2 scrolls»: 240 px (dos golpes de rueda). En páginas cortas, la mitad de lo que se pueda bajar;
    // si no se puede bajar nada, aparece solo a los 2,5 s.
    const maximo = document.documentElement.scrollHeight - innerHeight;
    const umbral = maximo < 300 ? Math.max(40, maximo * 0.5) : 240;
    let pendiente = false;
    function alDeslizar() {
        if (pendiente) return;
        pendiente = true;
        requestAnimationFrame(() => {
            pendiente = false;
            if (scrollY >= umbral) activar();
        });
    }
    if (maximo < 40) setTimeout(activar, 2500);
    else if (scrollY >= umbral) activar(); // al volver atrás con la página ya bajada
    else addEventListener("scroll", alDeslizar, { passive: true });
}
