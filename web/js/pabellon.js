// Pabellón 3D de la página Centros (three.js, sin modelos GLB: geometría propia).
// Los datos salen del JSON #datos-pabellon que escribe centros.php (los mismos centros que la lista).
// La lista de tarjetas sigue siendo el contenido; el 3D es una mejora que se abre con #abrir-pabellon.
//
// Rendimiento: todas las piezas iguales van en InstancedMesh (unas 6 llamadas de dibujo para 20 stands),
// los emblemas y rótulos comparten una sola textura (atlas) y solo se pinta cuando algo cambia.
// Al cerrar se libera todo (geometrías, materiales, texturas y el contexto WebGL).
import { hayWebGL, menosMovimiento } from "./preferencias.js";

const boton = document.querySelector("#abrir-pabellon");
const panel = document.querySelector("#pabellon");
const aviso = document.querySelector("#aviso-pabellon");
const datos = document.querySelector("#datos-pabellon");
let pabellon = null; // escena abierta (o null)

const COLORES = {
    suelo: "#faf8ec", blanco: "#ffffff", amarillo: "#ffd100", tinta: "#173c59",
    hojas: "#3f9d6b", apagado: "#d3dcdf", fondo: "#e6eff2",
};

// Medidas de cada stand (en metros «de juego»): 3,7 de ancho y 2,9 de fondo, mirando hacia +z.
const PASO_X = 4.4;
const PASO_Z = 4.7;
const PASILLO_CENTRAL = 2.4; // ancho extra del pasillo que parte el pabellón en dos bloques

// Piezas de cada modelo de stand. c: "color" (el del centro) o una clave de COLORES.
// g: caja | cil | arco. p: posición, s: escala (en los cilindros, [radio, alto, radio]).
const COMUNES = [
    { g: "caja", p: [0, 0.07, 0], s: [3.7, 0.14, 2.9], c: "suelo" },
    { g: "caja", p: [0.8, 0.52, 0.72], s: [1.4, 0.76, 0.55], c: "color" },
    { g: "caja", p: [0.8, 0.94, 0.72], s: [1.52, 0.08, 0.66], c: "blanco" },
    { g: "cil", p: [-1.45, 0.34, 1.05], s: [0.16, 0.4, 0.16], c: "tinta" },
    { g: "cil", p: [-1.45, 0.78, 1.05], s: [0.24, 0.5, 0.24], c: "hojas" },
];
const MODELOS = {
    clasico: {
        piezas: [
            { g: "caja", p: [0, 1.19, -1.22], s: [3.5, 2.1, 0.16], c: "color" },
            { g: "caja", p: [-1.67, 0.89, -0.6], s: [0.16, 1.5, 1.1], c: "color" },
            { g: "caja", p: [0, 2.5, -1.2], s: [3.5, 0.52, 0.12], c: "blanco" },
            { g: "caja", p: [0, 2.82, -1.0], s: [3.7, 0.12, 0.7], c: "amarillo" },
        ],
        emblema: { p: [0, 1.32, -1.135], t: 1.2 },
        rotulo: { p: [0, 2.5, -1.135], w: 3.36, h: 0.5 },
        alto: 2.9,
    },
    arco: {
        piezas: [
            { g: "caja", p: [0, 1.04, -1.22], s: [3.5, 1.8, 0.16], c: "color" },
            { g: "caja", p: [0, 2.2, -1.2], s: [3.5, 0.52, 0.12], c: "blanco" },
            { g: "cil", p: [-1.62, 0.84, 1.2], s: [0.09, 1.4, 0.09], c: "color" },
            { g: "cil", p: [1.62, 0.84, 1.2], s: [0.09, 1.4, 0.09], c: "color" },
            { g: "arco", p: [0, 1.54, 1.2], s: [1.62, 0.8, 1.62], c: "amarillo" },
        ],
        emblema: { p: [0, 1.12, -1.135], t: 1.1 },
        rotulo: { p: [0, 2.2, -1.135], w: 3.36, h: 0.5 },
        alto: 2.5,
    },
    mirador: {
        piezas: [
            { g: "caja", p: [0.45, 0.99, -1.22], s: [2.6, 1.7, 0.16], c: "color" },
            { g: "caja", p: [-1.3, 1.84, -0.95], s: [0.9, 3.4, 0.9], c: "color" },
            { g: "caja", p: [-1.3, 3.6, -0.95], s: [1.1, 0.12, 1.1], c: "amarillo" },
            { g: "caja", p: [-1.3, 2.9, -0.49], s: [0.6, 0.5, 0.04], c: "blanco" },
            { g: "caja", p: [0.45, 2.04, -1.2], s: [2.6, 0.4, 0.12], c: "blanco" },
        ],
        emblema: { p: [0.45, 1.05, -1.135], t: 1.05 },
        rotulo: { p: [0.45, 2.04, -1.135], w: 2.48, h: 0.37 },
        alto: 3.7,
    },
};

if (boton && panel && datos && !matchMedia("(max-width: 700px)").matches && hayWebGL()) {
    boton.hidden = false;
    boton.addEventListener("click", alternar);
}

async function alternar() {
    if (!panel.hidden) {
        cerrar();
        aviso.textContent = "";
        return;
    }
    boton.disabled = true;
    panel.hidden = false;
    panel.setAttribute("aria-busy", "true");
    boton.setAttribute("aria-expanded", "true");
    boton.textContent = "Cerrar pabellón 3D";
    try {
        const THREE = await import("three");
        const stands = JSON.parse(datos.textContent || "[]");
        if (!stands.length) throw new Error("sin stands");
        pabellon = montarPabellon(THREE, stands);
        aviso.textContent = "Pabellón 3D abierto. Pulsa un stand para visitarlo, o usa Tab para recorrerlos. La lista sigue abajo.";
    } catch (e) {
        console.warn("[pabellon]", e);
        cerrar();
        boton.hidden = true;
        aviso.textContent = "La vista 3D no está disponible. Puedes visitar los stands desde la lista.";
    } finally {
        boton.disabled = false;
        panel.removeAttribute("aria-busy");
    }
}

function cerrar() {
    pabellon?.destruir();
    pabellon = null;
    panel.replaceChildren();
    panel.hidden = true;
    boton.setAttribute("aria-expanded", "false");
    boton.textContent = "Ver pabellón en 3D";
}

// ---------- Atlas: emblemas (256×256) y rótulos (512×76) de todos los stands en un canvas ----------
function crearAtlas(stands) {
    const n = stands.length;
    const E = 256, RW = 512, RH = 76;
    const colE = 8, colR = 4;
    const filasE = Math.ceil(n / colE), filasR = Math.ceil(n / colR);
    const W = 2048, H = filasE * E + filasR * RH;
    const lienzo = document.createElement("canvas");
    lienzo.width = W;
    lienzo.height = H;
    const ctx = lienzo.getContext("2d");
    const celdaE = (i) => ({ x: (i % colE) * E, y: Math.floor(i / colE) * E, w: E, h: E });
    const celdaR = (i) => ({ x: (i % colR) * RW, y: filasE * E + Math.floor(i / colR) * RH, w: RW, h: RH });
    // uv: [desplazamiento u, desplazamiento v, ancho, alto], con 3 px de margen para que no se mezclen celdas
    const uv = ({ x, y, w, h }) => [(x + 3) / W, 1 - (y + h - 3) / H, (w - 6) / W, (h - 6) / H];

    function pintarEmblema(i, imagen) {
        const s = stands[i], { x, y } = celdaE(i);
        ctx.fillStyle = "#fffdf6";
        ctx.fillRect(x, y, E, E);
        ctx.fillStyle = s.color;
        ctx.fillRect(x, y + E - 10, E, 10);
        if (imagen) {
            const ancho = imagen.naturalWidth || 1, alto = imagen.naturalHeight || 1;
            const k = Math.min(170 / ancho, 150 / alto);
            const w = ancho * k, h = alto * k;
            ctx.drawImage(imagen, x + (E - w) / 2, y + 14 + (150 - h) / 2, w, h);
            ctx.font = "800 44px Outfit, system-ui, sans-serif";
            ctx.textAlign = "center";
            ctx.textBaseline = "alphabetic";
            ctx.fillStyle = "#143850";
            ctx.fillText(s.siglas, x + E / 2, y + 220, E - 24);
        } else {
            ctx.font = "800 96px Outfit, system-ui, sans-serif";
            ctx.textAlign = "center";
            ctx.textBaseline = "middle";
            ctx.fillStyle = "#143850";
            ctx.fillText(s.siglas, x + E / 2, y + E / 2 - 4, E - 24);
        }
    }
    function pintarRotulo(i) {
        const { x, y } = celdaR(i);
        ctx.fillStyle = "#ffffff";
        ctx.fillRect(x, y, RW, RH);
        ctx.fillStyle = "#0e2a3b";
        ctx.textAlign = "center";
        ctx.textBaseline = "middle";
        let tam = 44;
        do {
            ctx.font = `700 ${tam}px Outfit, system-ui, sans-serif`;
            tam -= 2;
        } while (tam > 24 && ctx.measureText(stands[i].nombre).width > RW - 28);
        ctx.fillText(stands[i].nombre, x + RW / 2, y + RH / 2 + 2, RW - 24);
    }
    stands.forEach((_, i) => { pintarEmblema(i, null); pintarRotulo(i); });
    return { lienzo, uvEmblema: (i) => uv(celdaE(i)), uvRotulo: (i) => uv(celdaR(i)), pintarEmblema, pintarRotulo };
}

// Carga una imagen (SVG del emblema o logo subido) sin bloquear; null si falla.
function cargarImagen(url) {
    return new Promise((resolver) => {
        if (!url) return resolver(null);
        const img = new Image();
        img.decoding = "async";
        img.onload = () => resolver(img);
        img.onerror = () => resolver(null);
        img.src = url;
    });
}

function montarPabellon(T, stands) {
    const quieto = menosMovimiento();
    const control = new AbortController();
    const { signal } = control;
    const liberar = []; // todo lo que hay que liberar al cerrar

    // ---------- DOM: lienzo, etiqueta, controles y enlaces para el teclado ----------
    const lienzoCaja = document.createElement("div");
    lienzoCaja.className = "pabellon-lienzo";
    const etiqueta = document.createElement("div");
    etiqueta.className = "pabellon-etiqueta";
    etiqueta.setAttribute("aria-hidden", "true"); // el nombre ya lo anuncia el enlace con foco
    etiqueta.hidden = true;
    const controles = document.createElement("div");
    controles.className = "pabellon-controles";
    controles.setAttribute("role", "group");
    controles.setAttribute("aria-label", "Mover la vista del pabellón");
    const BOTONES = [
        ["izquierda", "Girar a la izquierda", "↺"],
        ["derecha", "Girar a la derecha", "↻"],
        ["acercar", "Acercar", "+"],
        ["alejar", "Alejar", "−"],
        ["inicio", "Vista inicial", "⌂"],
    ];
    for (const [accion, texto, icono] of BOTONES) {
        const b = document.createElement("button");
        b.type = "button";
        b.dataset.accion = accion;
        b.setAttribute("aria-label", texto);
        b.title = texto;
        b.textContent = icono;
        controles.append(b);
    }
    const ayuda = document.createElement("p");
    ayuda.className = "pabellon-ayuda";
    ayuda.textContent = "Arrastra para girar · pulsa un stand para visitarlo · con el teclado, Tab recorre los stands";
    const navegacion = document.createElement("nav");
    navegacion.setAttribute("aria-label", "Stands del pabellón 3D");
    const listaEnlaces = document.createElement("ul");
    listaEnlaces.className = "pabellon-stands";
    const enlaces = stands.map((s, i) => {
        const li = document.createElement("li");
        const a = document.createElement("a");
        a.href = s.url;
        a.textContent = `Stand ${i + 1}: ${s.nombre}`;
        a.dataset.indice = String(i);
        li.append(a);
        listaEnlaces.append(li);
        return a;
    });
    navegacion.append(listaEnlaces);
    lienzoCaja.append(etiqueta, controles);
    panel.replaceChildren(lienzoCaja, navegacion, ayuda);

    // ---------- Render, escena, cámara y luces ----------
    const render = new T.WebGLRenderer({ antialias: true, powerPreference: "high-performance" });
    render.setPixelRatio(Math.min(window.devicePixelRatio, 1.75));
    render.shadowMap.enabled = true;
    render.shadowMap.type = T.PCFShadowMap;
    const canvas = render.domElement;
    canvas.setAttribute("aria-hidden", "true");
    lienzoCaja.prepend(canvas);

    const escena = new T.Scene();
    escena.background = new T.Color(COLORES.fondo);
    const camara = new T.PerspectiveCamera(34, 2, 0.5, 260);

    const columnas = Math.min(5, stands.length);
    const filas = Math.ceil(stands.length / columnas);
    const corte = filas >= 2 ? Math.ceil(filas / 2) : filas; // tras esta fila va el pasillo central
    const ancho = columnas * PASO_X;
    const fondo = filas * PASO_Z + (filas >= 2 ? PASILLO_CENTRAL : 0);
    const posiciones = stands.map((_, i) => {
        const f = Math.floor(i / columnas);
        const enFila = f === filas - 1 ? stands.length - f * columnas : columnas; // la última fila, centrada
        const x = ((i % columnas) - (enFila - 1) / 2) * PASO_X;
        const z = -fondo / 2 + PASO_Z / 2 + f * PASO_Z + (filas >= 2 && f >= corte ? PASILLO_CENTRAL : 0);
        return new T.Vector3(x, 0, z);
    });

    escena.add(new T.HemisphereLight(0xfffcf0, 0xb5c6e4, 2.2));
    const sol = new T.DirectionalLight(0xfff4dc, 2.1);
    sol.position.set(-ancho * 0.35, 22, fondo * 0.6 + 8);
    sol.castShadow = true;
    sol.shadow.mapSize.set(2048, 2048);
    const sombra = sol.shadow.camera;
    const radioSombra = Math.max(ancho, fondo) * 0.75;
    Object.assign(sombra, { left: -radioSombra, right: radioSombra, top: radioSombra, bottom: -radioSombra, near: 1, far: 80 });
    sombra.updateProjectionMatrix();
    sol.shadow.bias = -0.0006;
    sol.shadow.normalBias = 0.02;
    escena.add(sol);

    // ---------- Suelo del pabellón y pasillos ----------
    const geoCaja = new T.BoxGeometry(1, 1, 1);
    const geoCil = new T.CylinderGeometry(1, 1, 1, 18);
    const geoArco = new T.TorusGeometry(1, 0.07, 8, 32, Math.PI);
    const geoPlano = new T.PlaneGeometry(1, 1);
    liberar.push(geoCaja, geoCil, geoArco, geoPlano);

    const matSuelo = new T.MeshStandardMaterial({ color: "#d8e5e9", roughness: 0.95 });
    const suelo = new T.Mesh(geoCaja, matSuelo);
    suelo.scale.set(ancho + 2.2, 0.3, fondo + 2.2);
    suelo.position.y = -0.15;
    suelo.receiveShadow = true;
    escena.add(suelo);
    const matPasillo = new T.MeshStandardMaterial({ color: "#c3d8de", roughness: 1 });
    const matCentral = new T.MeshStandardMaterial({ color: "#9ed6cf", roughness: 1 });
    liberar.push(matSuelo, matPasillo, matCentral);
    for (let f = 0; f < filas; f++) {
        // pasillo delante de cada fila (los stands miran hacia +z)
        const z = posiciones[f * columnas].z + 1.45 + (PASO_Z - 2.9) / 2;
        const central = filas >= 2 && f === corte - 1;
        if (f === filas - 1) break;
        const pasillo = new T.Mesh(geoPlano, central ? matCentral : matPasillo);
        pasillo.rotation.x = -Math.PI / 2;
        pasillo.scale.set(ancho + 0.6, central ? PASO_Z - 2.9 + PASILLO_CENTRAL - 0.4 : PASO_Z - 3.3, 1);
        pasillo.position.set(0, 0.006, central ? z + PASILLO_CENTRAL / 2 : z);
        pasillo.receiveShadow = true;
        escena.add(pasillo);
    }

    // ---------- Stands: piezas instanciadas ----------
    const piezasPorTipo = { caja: [], cil: [], arco: [] };
    stands.forEach((s, i) => {
        const modelo = MODELOS[s.modelo] || MODELOS.clasico;
        for (const pieza of [...COMUNES, ...modelo.piezas]) {
            piezasPorTipo[pieza.g].push({ ...pieza, stand: i, hex: pieza.c === "color" ? s.color : COLORES[pieza.c] });
        }
    });
    const matPiezas = new T.MeshStandardMaterial({ roughness: 0.72, metalness: 0.02 });
    liberar.push(matPiezas);
    const geos = { caja: geoCaja, cil: geoCil, arco: geoArco };
    const auxiliar = new T.Object3D();
    const instancias = []; // { malla, piezas, base: Color[] }
    for (const [tipo, piezas] of Object.entries(piezasPorTipo)) {
        if (!piezas.length) continue;
        const malla = new T.InstancedMesh(geos[tipo], matPiezas, piezas.length);
        malla.castShadow = true;
        malla.receiveShadow = true;
        const base = piezas.map((pieza, k) => {
            const o = posiciones[pieza.stand];
            auxiliar.position.set(o.x + pieza.p[0], pieza.p[1], o.z + pieza.p[2]);
            auxiliar.scale.set(...pieza.s);
            auxiliar.updateMatrix();
            malla.setMatrixAt(k, auxiliar.matrix);
            const color = new T.Color(pieza.hex);
            malla.setColorAt(k, color);
            return color;
        });
        malla.instanceMatrix.needsUpdate = true;
        malla.computeBoundingSphere();
        escena.add(malla);
        instancias.push({ malla, piezas, base });
    }

    // ---------- Emblemas y rótulos: planos instanciados que leen su celda del atlas ----------
    const atlas = crearAtlas(stands);
    const textura = new T.CanvasTexture(atlas.lienzo);
    textura.colorSpace = T.SRGBColorSpace;
    textura.anisotropy = Math.min(8, render.capabilities.getMaxAnisotropy());
    liberar.push(textura);
    const conCelda = (material) => {
        material.onBeforeCompile = (sh) => {
            sh.vertexShader = sh.vertexShader
                .replace("#include <common>", "#include <common>\nattribute vec4 aCelda;")
                .replace("#include <uv_vertex>", "#include <uv_vertex>\n#ifdef USE_MAP\nvMapUv = vMapUv * aCelda.zw + aCelda.xy;\n#endif");
        };
        return material;
    };
    const matCartel = conCelda(new T.MeshBasicMaterial({ map: textura }));
    liberar.push(matCartel);
    const carteles = [];
    for (const tipo of ["emblema", "rotulo"]) {
        const geo = geoPlano.clone();
        const celdas = new Float32Array(stands.length * 4);
        const malla = new T.InstancedMesh(geo, matCartel, stands.length);
        stands.forEach((s, i) => {
            const m = (MODELOS[s.modelo] || MODELOS.clasico)[tipo];
            const o = posiciones[i];
            auxiliar.position.set(o.x + m.p[0], m.p[1], o.z + m.p[2]);
            auxiliar.scale.set(m.t ?? m.w, m.t ?? m.h, 1);
            auxiliar.updateMatrix();
            malla.setMatrixAt(i, auxiliar.matrix);
            malla.setColorAt(i, new T.Color(1, 1, 1));
            celdas.set(tipo === "emblema" ? atlas.uvEmblema(i) : atlas.uvRotulo(i), i * 4);
        });
        geo.setAttribute("aCelda", new T.InstancedBufferAttribute(celdas, 4));
        malla.instanceMatrix.needsUpdate = true;
        malla.computeBoundingSphere();
        escena.add(malla);
        carteles.push(malla);
        liberar.push(geo);
    }

    // Marco amarillo bajo el stand señalado
    const matMarco = new T.MeshStandardMaterial({ color: COLORES.amarillo, roughness: 0.5, emissive: "#6b5200", emissiveIntensity: 0.4 });
    liberar.push(matMarco);
    const marco = new T.Mesh(geoCaja, matMarco);
    marco.scale.set(4.05, 0.1, 3.25);
    marco.position.y = 0.05;
    marco.visible = false;
    escena.add(marco);

    // ---------- Cámara orbital limitada (sin OrbitControls: no está en vendor/) ----------
    const centro = new T.Vector3(0, 0.9, 0);
    const radioEscena = Math.hypot(ancho / 2 + 1, fondo / 2 + 1, 2);
    const LIM = { giro: 0.75, polarMin: 0.5, polarMax: 1.12 };
    const inicial = { giro: 0.18, polar: 0.92, zoom: 1, x: 0, z: 0 };
    const objetivo = { ...inicial };
    const actual = { ...inicial };
    let distanciaAjuste = 30;

    function ajustarTamano() {
        const w = lienzoCaja.clientWidth;
        if (!w) return;
        const h = Math.round(Math.min(560, Math.max(340, w * 0.52)));
        render.setSize(w, h);
        camara.aspect = w / h;
        const vfov = T.MathUtils.degToRad(camara.fov);
        const hfov = 2 * Math.atan(Math.tan(vfov / 2) * camara.aspect);
        distanciaAjuste = (radioEscena / Math.sin(Math.min(vfov, hfov) / 2)) * 0.6;
        camara.updateProjectionMatrix();
        pedirFotograma();
    }
    function colocarCamara() {
        const d = distanciaAjuste * actual.zoom;
        const sp = Math.sin(actual.polar);
        centro.set(actual.x, 0.9, actual.z);
        camara.position.set(
            centro.x + d * sp * Math.sin(actual.giro),
            centro.y + d * Math.cos(actual.polar),
            centro.z + d * sp * Math.cos(actual.giro),
        );
        camara.lookAt(centro);
    }
    function limitar() {
        objetivo.giro = T.MathUtils.clamp(objetivo.giro, -LIM.giro, LIM.giro);
        objetivo.polar = T.MathUtils.clamp(objetivo.polar, LIM.polarMin, LIM.polarMax);
        objetivo.zoom = T.MathUtils.clamp(objetivo.zoom, 0.42, 1.15);
        objetivo.x = T.MathUtils.clamp(objetivo.x, -ancho / 2, ancho / 2);
        objetivo.z = T.MathUtils.clamp(objetivo.z, -fondo / 2, fondo / 2);
    }

    // ---------- Estado: señalado (ratón o teclado) y filtrados por el buscador ----------
    let senalado = -1;
    let conTeclado = false;
    const ocultos = new Set();
    const tarjetas = new Map([...document.querySelectorAll(".stand-tarjeta[data-id]")].map((t) => [Number(t.dataset.id), t]));
    const blanco = new T.Color(1, 1, 1);
    const apagado = new T.Color(COLORES.apagado);
    const tmp = new T.Color();

    function aplicarColores() {
        for (const { malla, piezas, base } of instancias) {
            piezas.forEach((pieza, k) => {
                tmp.copy(base[k]);
                if (ocultos.has(pieza.stand)) tmp.lerp(apagado, 0.8);
                else if (pieza.stand === senalado) tmp.lerp(blanco, 0.22);
                malla.setColorAt(k, tmp);
            });
            malla.instanceColor.needsUpdate = true;
        }
        for (const malla of carteles) {
            stands.forEach((_, i) => malla.setColorAt(i, tmp.setScalar(ocultos.has(i) ? 0.5 : 1)));
            malla.instanceColor.needsUpdate = true;
        }
    }
    function senalar(i, teclado = false, tactil = false) {
        if (i !== -1 && ocultos.has(i)) i = -1;
        conTeclado = teclado && i !== -1;
        etiqueta.classList.toggle("con-foco", conTeclado);
        canvas.style.cursor = i === -1 ? "" : "pointer";
        if (i === senalado) return pedirFotograma();
        senalado = i;
        marco.visible = i !== -1;
        if (i !== -1) {
            marco.position.x = posiciones[i].x;
            marco.position.z = posiciones[i].z;
            etiqueta.replaceChildren();
            const nombre = document.createElement("strong");
            nombre.textContent = stands[i].nombre;
            const accion = document.createElement("span");
            accion.textContent = teclado ? "Intro para visitar el stand"
                : tactil ? "Toca otra vez para visitarlo" : "Clic para visitar el stand";
            etiqueta.append(nombre, accion);
        }
        etiqueta.hidden = i === -1;
        aplicarColores();
        pedirFotograma();
    }
    function leerFiltro() {
        ocultos.clear();
        stands.forEach((s, i) => {
            const t = tarjetas.get(s.id);
            const fuera = !!t && t.hidden;
            if (fuera) ocultos.add(i);
            enlaces[i].parentElement.hidden = fuera;
        });
        if (ocultos.has(senalado)) senalar(-1);
        aplicarColores();
        pedirFotograma();
    }
    const lista = document.querySelector(".stands-lista");
    const observador = new MutationObserver(leerFiltro);
    if (lista) observador.observe(lista, { subtree: true, attributes: true, attributeFilter: ["hidden"] });

    // ---------- Ratón y toque: arrastrar gira; clic sin arrastrar visita ----------
    const rayos = new T.Raycaster();
    const puntero = new T.Vector2();
    const piezasRaycast = [...instancias.map((x) => x.malla), ...carteles];
    function standEn(clienteX, clienteY) {
        const caja = canvas.getBoundingClientRect();
        puntero.set(((clienteX - caja.left) / caja.width) * 2 - 1, 1 - ((clienteY - caja.top) / caja.height) * 2);
        rayos.setFromCamera(puntero, camara);
        const [impacto] = rayos.intersectObjects(piezasRaycast, false);
        if (!impacto || impacto.instanceId === undefined) return -1;
        const grupo = instancias.find((x) => x.malla === impacto.object);
        const i = grupo ? grupo.piezas[impacto.instanceId].stand : impacto.instanceId;
        return ocultos.has(i) ? -1 : i;
    }
    let arrastre = null;
    canvas.addEventListener("pointerdown", (e) => {
        if (e.button !== 0) return;
        arrastre = { x: e.clientX, y: e.clientY, giro: objetivo.giro, polar: objetivo.polar, movido: false, id: e.pointerId };
        canvas.setPointerCapture(e.pointerId);
    }, { signal });
    canvas.addEventListener("pointermove", (e) => {
        if (arrastre && arrastre.id === e.pointerId) {
            const dx = e.clientX - arrastre.x, dy = e.clientY - arrastre.y;
            if (!arrastre.movido && Math.hypot(dx, dy) > 6) arrastre.movido = true;
            if (arrastre.movido) {
                objetivo.giro = arrastre.giro - dx * 0.006;
                objetivo.polar = arrastre.polar - dy * 0.005;
                limitar();
                pedirFotograma();
                return;
            }
        }
        if (e.pointerType === "mouse" && !arrastre) senalar(standEn(e.clientX, e.clientY));
    }, { signal });
    canvas.addEventListener("pointerup", (e) => {
        if (!arrastre || arrastre.id !== e.pointerId) return;
        const fueClic = !arrastre.movido;
        arrastre = null;
        if (!fueClic) return;
        const i = standEn(e.clientX, e.clientY);
        if (i === -1) return senalar(-1);
        // con el dedo: el primer toque enseña el nombre y el segundo entra
        if (e.pointerType !== "mouse" && senalado !== i) return senalar(i, false, true);
        window.location.assign(stands[i].url);
    }, { signal });
    canvas.addEventListener("pointercancel", () => { arrastre = null; }, { signal });
    canvas.addEventListener("pointerleave", (e) => { if (e.pointerType === "mouse" && !arrastre && !conTeclado) senalar(-1); }, { signal });

    // ---------- Teclado: los enlaces ocultos recorren los stands con Tab ----------
    listaEnlaces.addEventListener("focusin", (e) => {
        const i = Number(e.target.dataset?.indice);
        if (Number.isNaN(i)) return;
        senalar(i, true);
        // si el stand queda fuera de la vista, la cámara se acerca a él
        const p = posiciones[i].clone().setY(1.5).project(camara);
        if (Math.abs(p.x) > 0.85 || Math.abs(p.y) > 0.85) {
            objetivo.x = posiciones[i].x * 0.6;
            objetivo.z = posiciones[i].z * 0.6;
            limitar();
            pedirFotograma();
        }
    }, { signal });
    listaEnlaces.addEventListener("focusout", (e) => {
        if (!listaEnlaces.contains(e.relatedTarget)) senalar(-1);
    }, { signal });
    controles.addEventListener("click", (e) => {
        const accion = e.target.closest("button")?.dataset.accion;
        if (!accion) return;
        if (accion === "izquierda") objetivo.giro -= 0.3;
        if (accion === "derecha") objetivo.giro += 0.3;
        if (accion === "acercar") objetivo.zoom *= 0.8;
        if (accion === "alejar") objetivo.zoom /= 0.8;
        if (accion === "inicio") Object.assign(objetivo, inicial);
        limitar();
        pedirFotograma();
    }, { signal });

    // ---------- Bucle: solo se pinta cuando algo cambia, y nunca con la pestaña oculta ----------
    let fotograma = 0;
    let ultimo = 0;
    function pedirFotograma() {
        if (!fotograma && !document.hidden && render) fotograma = requestAnimationFrame(pintar);
    }
    function pintar(t) {
        fotograma = 0;
        const dt = ultimo ? Math.min(0.05, (t - ultimo) / 1000) : 1 / 60;
        ultimo = t;
        const k = quieto ? 1 : 1 - Math.exp(-dt * 9);
        let moviendo = false;
        for (const clave of Object.keys(objetivo)) {
            const dif = objetivo[clave] - actual[clave];
            if (Math.abs(dif) > 1e-4) {
                actual[clave] += dif * k;
                moviendo = true;
            } else actual[clave] = objetivo[clave];
        }
        colocarCamara();
        render.render(escena, camara);
        colocarEtiqueta();
        if (moviendo) pedirFotograma();
        else ultimo = 0;
    }
    const punto = new T.Vector3();
    function colocarEtiqueta() {
        if (senalado === -1) return;
        const modelo = MODELOS[stands[senalado].modelo] || MODELOS.clasico;
        punto.copy(posiciones[senalado]).setY(modelo.alto + 0.25).project(camara);
        const w = canvas.clientWidth, h = canvas.clientHeight;
        const x = T.MathUtils.clamp((punto.x * 0.5 + 0.5) * w, 90, w - 90);
        const y = T.MathUtils.clamp((0.5 - punto.y * 0.5) * h, 64, h - 8);
        etiqueta.style.transform = `translate(${x.toFixed(1)}px, ${y.toFixed(1)}px) translate(-50%, -100%)`;
    }
    document.addEventListener("visibilitychange", () => { if (!document.hidden) pedirFotograma(); }, { signal });
    const redimension = new ResizeObserver(ajustarTamano);
    redimension.observe(lienzoCaja);

    // estado inicial: filtro aplicado, tamaño y primer fotograma
    leerFiltro();
    ajustarTamano();

    // Emblemas: se pintan en el atlas cuando llegan (el stand ya se ve con sus siglas mientras tanto).
    const fuentes = document.fonts?.load ? document.fonts.load("800 40px Outfit").catch(() => null) : Promise.resolve();
    fuentes.then(() => {
        if (signal.aborted) return;
        stands.forEach((_, i) => { atlas.pintarEmblema(i, null); atlas.pintarRotulo(i); });
        textura.needsUpdate = true;
        pedirFotograma();
        return Promise.all(stands.map((s, i) => cargarImagen(s.emblema).then((img) => {
            if (signal.aborted || !img) return;
            atlas.pintarEmblema(i, img);
            textura.needsUpdate = true;
            pedirFotograma();
        })));
    });

    // para las pruebas desde la consola: __pabellon.stands, __pabellon.puntoDe(i)
    window.__pabellon = {
        stands: stands.length,
        llamadas: () => render.info.render.calls,
        puntoDe(i) {
            const caja = canvas.getBoundingClientRect();
            const m = MODELOS[stands[i].modelo] || MODELOS.clasico;
            const p = posiciones[i].clone().add(new T.Vector3(m.emblema.p[0], m.emblema.p[1], m.emblema.p[2])).project(camara);
            return { x: caja.left + (p.x * 0.5 + 0.5) * caja.width, y: caja.top + (0.5 - p.y * 0.5) * caja.height };
        },
    };

    return {
        destruir() {
            control.abort();
            cancelAnimationFrame(fotograma);
            fotograma = 0;
            observador.disconnect();
            redimension.disconnect();
            for (const { malla } of instancias) malla.dispose();
            for (const malla of carteles) malla.dispose();
            for (const recurso of liberar) recurso.dispose();
            render.dispose();
            render.forceContextLoss();
            delete window.__pabellon;
        },
    };
}
