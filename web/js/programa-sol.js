// programa-sol.js · «Viaje por el sol» del programa (programa.php).
// Una estrella-sol 3D con una ruta luminosa que une los actos del programa (en orden de hora).
// Cada acto es una «isla» con torre e icono; el robot guía con traje térmico camina de una a otra.
// - El contenido real sigue siendo la lista (.pm-acto); el panel clona su ficha.
// - Los rótulos son botones HTML proyectados desde 3D (accesibles con teclado y lector de pantalla).
// - Cámara continua: deriva lenta en reposo, zoom 1 → 1,6 en cada parada (900 ms), pausa de 1200 ms
//   y panel en 450 ms. El viaje acaba volviendo al primer acto (la ruta es un circuito cerrado).
// - Reducir movimiento: sin deriva ni animación de cámara; el viaje salta de acto en acto.
// - Rendimiento: píxel ratio limitado, pausa fuera de pantalla y con la pestaña oculta, y se libera todo al salir.
import * as THREE from "three";
import * as S from "./sol-shaders.js";
import { crearRobot } from "./sol-robot.js";

const R = 1; // radio del sol: la unidad de todo
const R_RUTA = 1.004;
// altura de la cámara sobre la superficie: zoom 1 → 1,6 entre viaje y parada (en el móvil, algo más lejos)
const ALT_ESCRITORIO = { parada: 0.32, viaje: 0.32 * 1.6, min: 0.17 };
const ALT_MOVIL = { parada: 0.5, viaje: 0.5 * 1.6, min: 0.2 };
const ESCALA_ROBOT = 0.05;
const ESCALA_ISLA = 0.72;
const LATS = [0.26, 0.02, 0.34, 0.08, -0.2, 0.12, 0.36, -0.06, -0.3, 0.0, 0.22, -0.14];
const VELOCIDAD = 0.3; // radios por segundo al andar

const limitar = (v, a, b) => Math.min(b, Math.max(a, v));
const suave = (t) => (t < 0.5 ? 4 * t * t * t : 1 - Math.pow(-2 * t + 2, 3) / 2);
const suaveSalida = (t) => 1 - Math.pow(1 - t, 3);
const smooth = (a, b, x) => {
    const t = limitar((x - a) / (b - a), 0, 1);
    return t * t * (3 - 2 * t);
};
const envolver = (a) => Math.atan2(Math.sin(a), Math.cos(a)); // ángulo en (-π, π]
const Y = new THREE.Vector3(0, 1, 0);

function esfera(lat, lon, r = 1) {
    return new THREE.Vector3(Math.cos(lat) * Math.sin(lon) * r, Math.sin(lat) * r, Math.cos(lat) * Math.cos(lon) * r);
}
function latLon(v) {
    const n = v.clone().normalize();
    return { lat: Math.asin(limitar(n.y, -1, 1)), lon: Math.atan2(n.x, n.z) };
}
// este y norte en un punto de la esfera (para orientar torres, robot y cámara)
function marco(v) {
    const arriba = v.clone().normalize();
    let este = new THREE.Vector3().crossVectors(Y, arriba);
    if (este.lengthSq() < 1e-6) este.set(1, 0, 0);
    este.normalize();
    const norte = new THREE.Vector3().crossVectors(arriba, este).normalize();
    return { arriba, este, norte };
}
function slerp(a, b, t) {
    const ang = Math.acos(limitar(a.dot(b), -1, 1));
    if (ang < 1e-5) return a.clone();
    const s = Math.sin(ang);
    return a.clone().multiplyScalar(Math.sin((1 - t) * ang) / s).add(b.clone().multiplyScalar(Math.sin(t * ang) / s));
}

export async function iniciarSol(raiz, { reducido = false, movil = false } = {}) {
    const sol = raiz.querySelector(".pm-sol");
    const escena3d = sol.querySelector("[data-sol-escena]");
    const visor = escena3d.querySelector(".pm-sol-visor");
    const rotulos = [...escena3d.querySelectorAll(".pm-rotulo")];
    const itemsRotulo = rotulos.map((b) => b.closest("li"));
    const actos = [...raiz.querySelectorAll(".pm-acto")];
    const bocadillo = escena3d.querySelector(".pm-bocadillo");
    const aviso = escena3d.querySelector(".pm-sol-aviso");
    const panel = escena3d.querySelector("#pm-panel");
    const panelCuerpo = panel.querySelector(".pm-panel-cuerpo");
    const panelPaso = panel.querySelector(".pm-panel-paso");
    const panelProgreso = panel.querySelector(".pm-panel-progreso");
    const barraProgreso = panelProgreso.querySelector("span");
    const btnAnterior = panel.querySelector('[data-ir="-1"]');
    const btnSiguienteActo = panel.querySelector('[data-ir="1"]');
    const btnTour = escena3d.querySelector("#pm-tour-iniciar");
    const mandosTour = escena3d.querySelector(".pm-tour-mandos");
    const btnPausa = escena3d.querySelector("#pm-tour-pausa");
    const btnSiguiente = escena3d.querySelector("#pm-tour-siguiente");
    const btnDetener = escena3d.querySelector("#pm-tour-detener");
    const anuncio = sol.querySelector("#pm-anuncio");
    const N = rotulos.length;
    if (!N) return null;
    const ALT = movil ? ALT_MOVIL : ALT_ESCRITORIO;
    let reloj = 0; // segundos de animación
    let sucio = true; // hay que volver a pintar (con «reducir movimiento» solo se pinta al cambiar algo)
    const pedirCuadro = () => { sucio = true; };

    // ---------- renderer ----------
    const pixeles = Math.min(window.devicePixelRatio || 1, movil ? 1.5 : 1.75);
    const renderer = new THREE.WebGLRenderer({ antialias: !movil, alpha: false, powerPreference: "high-performance" });
    renderer.setPixelRatio(pixeles);
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.0;
    renderer.setClearColor(0x040b16, 1);
    const lienzo = renderer.domElement;
    lienzo.setAttribute("aria-hidden", "true");
    lienzo.className = "pm-sol-canvas";
    visor.appendChild(lienzo);

    const escena = new THREE.Scene();
    const camara = new THREE.PerspectiveCamera(38, 1, 0.008, 140);

    // ---------- fondo: nebulosa y dos capas de estrellas (paralaje) ----------
    const fondo = new THREE.Mesh(
        new THREE.SphereGeometry(70, 24, 16),
        new THREE.ShaderMaterial({ vertexShader: S.FONDO_VERTEX, fragmentShader: S.FONDO_FRAGMENT, side: THREE.BackSide, depthWrite: false })
    );
    escena.add(fondo);
    const estrellasMat = new THREE.ShaderMaterial({
        vertexShader: S.ESTRELLAS_VERTEX,
        fragmentShader: S.ESTRELLAS_FRAGMENT,
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        uniforms: { uTiempo: { value: 0 }, uPixel: { value: pixeles } },
    });
    function capaEstrellas(cuantas, r0, r1, t0, t1) {
        const pos = new Float32Array(cuantas * 3);
        const tam = new Float32Array(cuantas);
        const sem = new Float32Array(cuantas);
        for (let i = 0; i < cuantas; i++) {
            const v = new THREE.Vector3().randomDirection().multiplyScalar(r0 + Math.random() * (r1 - r0));
            pos.set([v.x, v.y, v.z], i * 3);
            tam[i] = t0 + Math.pow(Math.random(), 3) * (t1 - t0);
            sem[i] = Math.random();
        }
        const g = new THREE.BufferGeometry();
        g.setAttribute("position", new THREE.BufferAttribute(pos, 3));
        g.setAttribute("aTam", new THREE.BufferAttribute(tam, 1));
        g.setAttribute("aSemilla", new THREE.BufferAttribute(sem, 1));
        const p = new THREE.Points(g, estrellasMat);
        p.frustumCulled = false;
        escena.add(p);
    }
    capaEstrellas(movil ? 520 : 1500, 40, 60, 1, 2.6);
    capaEstrellas(movil ? 140 : 380, 9, 14, 1.4, 3.2); // capa cercana: se mueve más al girar

    // ---------- sol ----------
    const solMat = new THREE.ShaderMaterial({
        vertexShader: S.SOL_VERTEX,
        fragmentShader: S.SOL_FRAGMENT,
        defines: { OCTAVAS: movil ? 3 : 4 },
        uniforms: { uTiempo: { value: 0 }, uCerca: { value: 0 }, uExposicion: { value: 1 } },
    });
    const solMalla = new THREE.Mesh(new THREE.SphereGeometry(R, movil ? 72 : 144, movil ? 48 : 96), solMat);
    escena.add(solMalla);

    // corona: plano detrás del sol que siempre mira a la cámara
    const coronaMat = new THREE.ShaderMaterial({
        vertexShader: S.CORONA_VERTEX,
        fragmentShader: S.CORONA_FRAGMENT,
        transparent: true,
        depthWrite: false,
        blending: THREE.AdditiveBlending,
        uniforms: { uTiempo: { value: 0 }, uLimbo: { value: 1 }, uEscala: { value: 3.4 }, uHalo: { value: 1 } },
    });
    const corona = new THREE.Mesh(new THREE.PlaneGeometry(1, 1), coronaMat);
    corona.renderOrder = 2;
    escena.add(corona);

    // ---------- paradas: posición de cada acto sobre la superficie ----------
    const paso = (Math.PI * 2) / (N + 0.6); // el tramo de vuelta es algo más largo: se ve que es un circuito
    const paradas = [];
    for (let i = 0; i < N; i++) {
        const dir = esfera(LATS[i % LATS.length], -0.4 + i * paso);
        const m = marco(dir);
        const aparca = dir.clone().addScaledVector(m.este, -0.04).addScaledVector(m.norte, -0.035).normalize();
        const encuadre = dir.clone().addScaledVector(m.este, -0.02).addScaledVector(m.norte, -0.012).normalize();
        paradas.push({ dir, ...m, aparca, encuadre, s: 0 });
    }

    // ---------- ruta: circuito cerrado que pasa por las paradas ----------
    const puntos = [];
    const PASOS_TRAMO = movil ? 40 : 64;
    for (let i = 0; i < N; i++) {
        const a = paradas[i].dir;
        const b = paradas[(i + 1) % N].dir;
        const lado = new THREE.Vector3().crossVectors(a, b).normalize();
        const onda = (i % 2 ? 1 : -1) * 0.05;
        for (let k = 0; k < PASOS_TRAMO; k++) {
            const t = k / PASOS_TRAMO;
            const v = slerp(a, b, t).addScaledVector(lado, Math.sin(Math.PI * t) * onda).normalize();
            puntos.push(v);
        }
    }
    const acum = [0];
    for (let k = 1; k <= puntos.length; k++) acum[k] = acum[k - 1] + puntos[k - 1].distanceTo(puntos[k % puntos.length]);
    const L = acum[puntos.length];
    for (let i = 0; i < N; i++) paradas[i].s = acum[i * PASOS_TRAMO];

    function puntoRuta(s) {
        s = ((s % L) + L) % L;
        let lo = 0;
        let hi = puntos.length;
        while (hi - lo > 1) {
            const m = (lo + hi) >> 1;
            if (acum[m] <= s) lo = m;
            else hi = m;
        }
        const t = (s - acum[lo]) / (acum[lo + 1] - acum[lo] || 1);
        return puntos[lo].clone().lerp(puntos[(lo + 1) % puntos.length], t).normalize();
    }
    // cerca de una parada el robot se aparta a su sitio (delante y a la izquierda de la torre)
    function cercania(s) {
        let mejor = 0;
        let cual = 0;
        for (let i = 0; i < N; i++) {
            let d = Math.abs(((s - paradas[i].s) % L + L) % L);
            d = Math.min(d, L - d);
            const b = 1 - smooth(0, 0.15, d);
            if (b > mejor) { mejor = b; cual = i; }
        }
        return { b: mejor, i: cual };
    }
    function dirRobotEnRuta(s) {
        const base = puntoRuta(s);
        const { b, i } = cercania(s);
        if (b > 0) base.addScaledVector(paradas[i].este, -0.04 * b).addScaledVector(paradas[i].norte, -0.035 * b).normalize();
        return { dir: base, b, i };
    }

    const rutaMat = new THREE.ShaderMaterial({
        vertexShader: S.RUTA_VERTEX,
        fragmentShader: S.RUTA_FRAGMENT,
        uniforms: { uTiempo: { value: 0 }, uHecho: { value: 0 }, uLargo: { value: L }, uMover: { value: reducido ? 0 : 1 } },
        transparent: true, // va en la pasada transparente, después del borde oscuro
        depthWrite: false,
    });
    const curva = new THREE.CatmullRomCurve3(puntos.map((p) => p.clone().multiplyScalar(R_RUTA)), true, "centripetal");
    const segRuta = movil ? 700 : 1400;
    const ruta = new THREE.Mesh(new THREE.TubeGeometry(curva, segRuta, 0.0032, 6, true), rutaMat);
    ruta.renderOrder = 1;
    // borde oscuro y resplandor: así la ruta coral se lee sobre el amarillo del sol
    const rutaBorde = new THREE.Mesh(
        new THREE.TubeGeometry(curva, segRuta, 0.0048, 6, true),
        new THREE.MeshBasicMaterial({ color: 0x3a0705, transparent: true, opacity: 0.75, depthWrite: false })
    );
    rutaBorde.renderOrder = 0.5;
    const rutaBrillo = new THREE.Mesh(
        new THREE.TubeGeometry(curva, Math.round(segRuta / 2), 0.011, 6, true),
        new THREE.MeshBasicMaterial({ color: 0xff3b22, transparent: true, opacity: 0.3, depthWrite: false, blending: THREE.AdditiveBlending })
    );
    rutaBrillo.renderOrder = 0.4;
    escena.add(rutaBrillo, rutaBorde, ruta);

    // ---------- erupciones: arcos de plasma lejos de la ruta ----------
    const erupMats = [];
    const sitiosErupcion = [[0.78, 0.3], [-0.72, 1.6], [0.66, 2.9], [-0.66, 4.2], [0.82, 5.3], [-0.85, 0.2]];
    sitiosErupcion.slice(0, movil ? 3 : 6).forEach(([lat, lon], k) => {
        const a = esfera(lat, lon - 0.08);
        const b = esfera(lat + 0.03, lon + 0.08);
        const alto = 0.1 + (k % 3) * 0.035;
        const ctrl = a.clone().add(b).normalize().multiplyScalar(1 + alto * 2);
        const arco = new THREE.QuadraticBezierCurve3(a.multiplyScalar(0.995), ctrl, b.multiplyScalar(0.995));
        const m = new THREE.ShaderMaterial({
            vertexShader: S.ERUPCION_VERTEX,
            fragmentShader: S.ERUPCION_FRAGMENT,
            transparent: true,
            depthWrite: false,
            blending: THREE.AdditiveBlending,
            uniforms: { uTiempo: { value: 0 }, uFase: { value: k * 0.37 } },
        });
        erupMats.push(m);
        escena.add(new THREE.Mesh(new THREE.TubeGeometry(arco, 48, 0.018 + (k % 2) * 0.007, 10, false), m));
    });

    // ---------- islas con torre e icono (una por acto) ----------
    const texturas = {};
    function texturaIcono(id) {
        if (texturas[id]) return texturas[id];
        const c = document.createElement("canvas");
        c.width = c.height = 128;
        const tex = new THREE.CanvasTexture(c);
        tex.colorSpace = THREE.SRGBColorSpace;
        tex.anisotropy = 4;
        texturas[id] = tex;
        const simbolo = document.getElementById(id);
        if (simbolo) {
            const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="-3 -3 30 30" width="128" height="128" color="#ffd100">${simbolo.innerHTML}</svg>`;
            const img = new Image();
            img.onload = () => {
                const g = c.getContext("2d");
                g.clearRect(0, 0, 128, 128);
                g.drawImage(img, 0, 0, 128, 128);
                tex.needsUpdate = true;
                pedirCuadro();
            };
            img.src = "data:image/svg+xml;charset=utf-8," + encodeURIComponent(svg);
        }
        return tex;
    }
    const geo = {
        base: new THREE.CylinderGeometry(0.032, 0.04, 0.01, 6),
        aro: new THREE.RingGeometry(0.041, 0.047, 6),
        torre: new THREE.CylinderGeometry(0.008, 0.013, 0.045, 6),
        chip: new THREE.CylinderGeometry(0.026, 0.026, 0.008, 6),
        onda: new THREE.RingGeometry(0.034, 0.038, 40),
        toque: new THREE.SphereGeometry(0.06, 8, 6),
    };
    const matBase = new THREE.MeshStandardMaterial({ color: 0x163447, roughness: 0.75, metalness: 0.2, emissive: 0x0a1c28, emissiveIntensity: 0.6 });
    const matTorre = new THREE.MeshStandardMaterial({ color: 0xd8e2ea, roughness: 0.3, metalness: 0.8 });
    const matChip = new THREE.MeshStandardMaterial({ color: 0x0e2a3b, roughness: 0.5, metalness: 0.3, emissive: 0x0e2a3b, emissiveIntensity: 0.5 });
    const matToque = new THREE.MeshBasicMaterial({ visible: false });
    const COLOR_ESTADO = { proximamente: 0x12b5a5, emision: 0xffd100, finalizada: 0x5fd6ca };
    const islas = paradas.map((p, i) => {
        const g = new THREE.Group();
        g.scale.setScalar(ESCALA_ISLA);
        const base = new THREE.Matrix4().makeBasis(p.este, p.arriba, p.norte.clone().negate());
        g.quaternion.setFromRotationMatrix(base);
        g.position.copy(p.dir).multiplyScalar(R * 0.998);
        const aroMat = new THREE.MeshBasicMaterial({ color: COLOR_ESTADO.proximamente, side: THREE.DoubleSide });
        const ondaMat = new THREE.MeshBasicMaterial({ color: 0xffd100, transparent: true, opacity: 0, side: THREE.DoubleSide, depthWrite: false });
        const add = (geom, m, y, rotX = 0) => {
            const malla = new THREE.Mesh(geom, m);
            malla.position.y = y;
            malla.rotation.x = rotX;
            g.add(malla);
            return malla;
        };
        add(geo.base, matBase, 0.005);
        add(geo.aro, aroMat, 0.0105, -Math.PI / 2).rotation.z = Math.PI / 6;
        add(geo.torre, matTorre, 0.032);
        const chip = add(geo.chip, matChip, 0.058);
        // icono flotando encima de la torre, siempre de cara a la cámara (como un holograma)
        const icono = new THREE.SpriteMaterial({ map: texturaIcono(rotulos[i].querySelector("use")?.getAttribute("href")?.slice(1) || "pm-i-micro"), transparent: true, depthWrite: false });
        const sprite = new THREE.Sprite(icono);
        sprite.scale.setScalar(0.04);
        sprite.position.y = 0.088;
        g.add(sprite);
        const onda = add(geo.onda, ondaMat, 0.012, -Math.PI / 2);
        const toque = add(geo.toque, matToque, 0.03);
        toque.userData.indice = i;
        escena.add(g);
        return { grupo: g, aroMat, ondaMat, iconoMat: icono, onda, toque, chip, estado: "proximamente" };
    });

    // ---------- robot ----------
    const robot = crearRobot({ detalle: movil ? 0 : 1 });
    robot.grupo.scale.setScalar(ESCALA_ROBOT);
    escena.add(robot.grupo);
    // entorno para los reflejos del visor y el traje: abajo plasma naranja, arriba espacio azul
    const entorno = (() => {
        const e = new THREE.Scene();
        e.add(new THREE.Mesh(
            new THREE.SphereGeometry(10, 32, 16),
            new THREE.ShaderMaterial({
                side: THREE.BackSide,
                vertexShader: "varying vec3 vDir; void main(){ vDir=normalize(position); gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.); }",
                fragmentShader: `varying vec3 vDir;
                void main(){
                  float y=vDir.y;
                  vec3 suelo=vec3(1.,.62,.16), horiz=vec3(1.,.9,.6), cielo=vec3(.05,.12,.25);
                  vec3 c=y<0.?mix(horiz,suelo,pow(-y,.4))*1.6:mix(horiz,cielo,pow(y,.3));
                  c+=vec3(.9,.95,1.)*smoothstep(.92,.97,dot(vDir,normalize(vec3(-.6,.7,.5))))*2.;
                  gl_FragColor=vec4(c,1.);
                }`,
            })
        ));
        const pmrem = new THREE.PMREMGenerator(renderer);
        const rt = pmrem.fromScene(e, 0.04);
        pmrem.dispose();
        e.traverse((o) => { o.geometry?.dispose(); o.material?.dispose(); });
        return rt;
    })();
    const matsRobot = [];
    robot.grupo.traverse((o) => {
        if (o.material?.isMeshStandardMaterial && !matsRobot.includes(o.material)) {
            o.material.envMap = entorno.texture;
            o.material.envMapIntensity = 1.2;
            matsRobot.push(o.material);
        }
    });

    // luces: ambiente suave, luz clave desde la cámara y luz cálida que sube del plasma
    escena.add(new THREE.AmbientLight(0x9fb4c8, 0.55));
    const luzClave = new THREE.DirectionalLight(0xffffff, 1.7);
    const luzPlasma = new THREE.DirectionalLight(0xffa040, 1.6);
    escena.add(luzClave, luzClave.target, luzPlasma, luzPlasma.target);

    // estado del robot
    const rob = {
        modo: "parado", // parado | ruta | salto
        i: 0,
        s: 0,
        dir: paradas[0].aparca.clone(),
        adelante: paradas[0].norte.clone().negate(),
        salto: null,
        andar: 0,
    };
    const tmp = new THREE.Vector3();
    const tmp2 = new THREE.Vector3();
    const qTmp = new THREE.Quaternion();
    const mTmp = new THREE.Matrix4();
    const eTmp = new THREE.Euler();

    function colocarRobot(dt) {
        let dir;
        let objetivo;
        let altura = 0;
        let volar = false;
        if (rob.modo === "ruta") {
            const r = dirRobotEnRuta(rob.s);
            dir = r.dir;
            const delante = dirRobotEnRuta(rob.s + 0.012).dir.sub(dirRobotEnRuta(rob.s - 0.012).dir);
            objetivo = delante.lerp(paradas[r.i].norte.clone().negate(), r.b * r.b);
        } else if (rob.modo === "salto") {
            const sa = rob.salto;
            const p = limitar(sa.t / sa.dur, 0, 1);
            const e = suave(p);
            dir = slerp(sa.de, sa.a, e);
            altura = sa.alto * Math.sin(Math.PI * p);
            objetivo = sa.a.clone().sub(sa.de);
            volar = p < 0.96;
        } else {
            dir = paradas[rob.i].aparca.clone();
            objetivo = paradas[rob.i].norte.clone().negate(); // de cara a la cámara
        }
        rob.dir.copy(dir);
        const arriba = dir.clone().normalize();
        // la dirección hacia la que mira se suaviza (giros sin saltos)
        objetivo.addScaledVector(arriba, -objetivo.dot(arriba));
        if (objetivo.lengthSq() > 1e-10) {
            objetivo.normalize();
            rob.adelante.lerp(objetivo, reducido ? 1 : 1 - Math.exp(-dt * 8));
        }
        rob.adelante.addScaledVector(arriba, -rob.adelante.dot(arriba)).normalize();
        const derecha = tmp.crossVectors(arriba, rob.adelante).normalize();
        mTmp.makeBasis(derecha, arriba, rob.adelante);
        robot.grupo.quaternion.setFromRotationMatrix(mTmp);
        robot.grupo.position.copy(arriba).multiplyScalar(R * 0.999 + altura);
        // el entorno se gira con el robot: el plasma siempre «abajo» en los reflejos
        qTmp.setFromUnitVectors(arriba, Y);
        eTmp.setFromQuaternion(qTmp);
        for (const m of matsRobot) m.envMapRotation.copy(eTmp);
        // luces
        luzPlasma.position.copy(robot.grupo.position).addScaledVector(arriba, -1);
        luzPlasma.target.position.copy(robot.grupo.position);
        return volar;
    }
    function saltarA(i, dur) {
        const destino = paradas[i].aparca.clone();
        const ang = rob.dir.angleTo(destino);
        rob.i = i;
        if (reducido || ang < 0.01) {
            rob.modo = "parado";
            return;
        }
        rob.salto = { de: rob.dir.clone(), a: destino, t: 0, dur: dur ?? limitar(650 + ang * 520, 650, 1500), alto: 0.04 + ang * 0.1 };
        rob.modo = "salto";
    }

    // ---------- cámara: punto sobre la esfera (lat, lon) + altura ----------
    const cam = { lat: 0.18, lon: paradas[0] ? latLon(paradas[0].dir).lon + 0.7 : 0, alt: 3 };
    let camModo = "libre"; // libre | tween | seguir
    let camT = null;
    let altVista = 2.4;
    let altMax = 3;
    const vel = { lat: 0, lon: 0 };
    let ultimaInteraccion = -1e9;
    let w = 1;
    let h = 1;
    const offset = { x: 0, y: 0, ox: 0, oy: 0 };

    function poseParada(i, alt) {
        return { ...latLon(paradas[i].encuadre), alt };
    }
    function poseVista() {
        return { lat: 0.18, lon: cam.lon, alt: altVista };
    }
    function irA(destino, ms, { salto = 0, alFin = null } = {}) {
        if (reducido || ms <= 0) {
            cam.lat = destino.lat;
            cam.lon = destino.lon;
            cam.alt = destino.alt;
            camT = null;
            camModo = "libre";
            pedirCuadro();
            alFin?.();
            return;
        }
        const de = { ...cam };
        camT = { de, a: { lat: destino.lat, lon: de.lon + envolver(destino.lon - de.lon), alt: destino.alt }, t: 0, ms, salto, alFin };
        camModo = "tween";
    }
    function anguloHasta(destino) {
        return esfera(cam.lat, cam.lon).angleTo(esfera(destino.lat, destino.lon));
    }

    // pose final (con deriva) → posición, mirada y «arriba» de la cámara
    const deriva = { lat: 0, lon: 0, alt: 1 };
    function aplicarCamara(t) {
        if (!reducido) {
            deriva.lon = Math.sin((t * Math.PI * 2) / 12) * 0.022;
            deriva.lat = Math.sin((t * Math.PI * 2) / 9.5) * 0.012;
            deriva.alt = 1 + Math.sin((t * Math.PI * 2) / 11) * 0.035;
        }
        const lat = limitar(cam.lat + deriva.lat, -1.3, 1.3);
        const alt = cam.alt * deriva.alt;
        const G = esfera(lat, cam.lon + deriva.lon);
        const { norte } = marco(G);
        const cerca = smooth(1.7, 0.45, alt);
        const pos = G.clone().multiplyScalar(R + alt).addScaledVector(norte, -alt * 0.95 * cerca);
        camara.position.copy(pos);
        camara.up.copy(norte);
        camara.lookAt(tmp2.copy(G).multiplyScalar(R * cerca));
        camara.updateMatrixWorld();
        return { cerca, alt };
    }

    // ---------- tamaño ----------
    function medir() {
        w = escena3d.clientWidth || 1;
        h = escena3d.clientHeight || 1;
        renderer.setSize(w, h, false);
        lienzo.style.width = "100%";
        lienzo.style.height = "100%";
        const aspecto = w / h;
        camara.fov = aspecto < 1 ? 52 : 38;
        camara.aspect = aspecto;
        const tanV = Math.tan(THREE.MathUtils.degToRad(camara.fov / 2));
        const dist = 1.22 / Math.min(tanV, tanV * aspecto);
        altVista = dist - R;
        altMax = altVista * 1.35;
        actualizarOffset(true);
        pedirCuadro();
    }
    function actualizarOffset(inmediato) {
        let ox = 0;
        let oy = 0;
        if (!panel.hidden || panelPrevisto) {
            if (w >= 768) ox = ((panel.hidden ? Math.min(390, w - 28) : panel.offsetWidth) + 24) / 2;
            else oy = ((panel.hidden ? h * 0.52 : panel.offsetHeight) + 12 - (tour.activo ? 64 : 0)) / 2; // en el viaje los mandos van arriba
        }
        offset.ox = ox;
        offset.oy = oy;
        if (inmediato || reducido) {
            offset.x = ox;
            offset.y = oy;
        }
    }

    // ---------- panel del acto ----------
    let actual = -1;
    let panelPrevisto = false;
    function marcarActivo(i) {
        rotulos.forEach((b, j) => {
            b.classList.toggle("pm-rotulo--activo", i === j);
            b.setAttribute("aria-pressed", String(i === j));
        });
    }
    function abrirPanel(i, { foco = false } = {}) {
        const habia = !panel.hidden;
        actual = i;
        const ficha = actos[i].querySelector(".pm-acto-cuerpo").cloneNode(true);
        ficha.querySelectorAll("[id]").forEach((el) => el.removeAttribute("id"));
        panelCuerpo.replaceChildren(...ficha.childNodes);
        panel.dataset.inicio = actos[i].dataset.inicio;
        panel.dataset.fin = actos[i].dataset.fin;
        panelPaso.textContent = "Parada " + (i + 1) + " de " + N;
        btnAnterior.disabled = false;
        btnSiguienteActo.disabled = false;
        panel.hidden = false;
        sol.classList.add("pm-sol--ficha");
        panelPrevisto = false;
        if (!habia && !reducido) {
            panel.classList.remove("pm-panel--entra");
            void panel.offsetWidth;
            panel.classList.add("pm-panel--entra");
        }
        marcarActivo(i);
        raiz.dispatchEvent(new CustomEvent("pm:refrescar"));
        actualizarOffset(false);
        if (foco) panel.focus({ preventScroll: true });
        pedirCuadro();
    }
    function cerrarPanel(devolverFoco = false) {
        panelPrevisto = false;
        if (panel.hidden) return;
        panel.hidden = true;
        sol.classList.remove("pm-sol--ficha");
        const antes = actual;
        actual = -1;
        marcarActivo(-1);
        actualizarOffset(false);
        if (devolverFoco && antes >= 0) rotulos[antes].focus({ preventScroll: true });
        pedirCuadro();
    }

    // seleccionar una parada a mano (rótulo, torre, panel o teclado)
    function seleccionar(i, { foco = false } = {}) {
        i = ((i % N) + N) % N;
        if (tour.activo) detenerViaje(false);
        marcarActivo(i);
        panelPrevisto = true;
        if (!panel.hidden && actual !== i) panel.hidden = true;
        actualizarOffset(false);
        saltarA(i);
        const destino = poseParada(i, ALT.parada);
        const ang = anguloHasta(destino);
        const ms = limitar(900 + ang * 450, 900, 1600);
        irA(destino, ms, { salto: ang > 0.5 ? ang * 0.35 : 0, alFin: () => abrirPanel(i, { foco }) });
        decir("Parada " + (i + 1) + " · " + rotulos[i].querySelector(".pm-rotulo-hora").textContent.trim());
        anunciar("Parada " + (i + 1) + " de " + N + ": " + textoActo(i) + ".");
    }
    function textoActo(i) {
        const titulo = actos[i].querySelector(".pm-acto-titulo").textContent.replace(/\s+/g, " ").trim();
        const hora = actos[i].querySelector("time")?.textContent.trim() ?? "";
        return hora + ". " + titulo;
    }

    panel.querySelector(".pm-panel-cerrar").addEventListener("click", () => {
        if (tour.activo) detenerViaje(false);
        cerrarPanel(true);
    });
    panel.querySelector(".pm-panel-nav").addEventListener("click", (e) => {
        const b = e.target.closest("[data-ir]");
        if (!b || b.disabled) return;
        seleccionar((actual < 0 ? rob.i : actual) + Number(b.dataset.ir), { foco: true });
    });
    panel.addEventListener("keydown", (e) => {
        if (e.key === "Escape") {
            e.preventDefault();
            if (tour.activo) detenerViaje(false);
            cerrarPanel(true);
        }
    });
    rotulos.forEach((b, i) => b.addEventListener("click", () => seleccionar(i, { foco: true })));

    // ---------- bocadillo del robot (frases de 8 palabras o menos) ----------
    let bocadilloHasta = 0;
    let anchoBocadillo = 200;
    function decir(texto, ms = 4200) {
        bocadillo.textContent = texto;
        anchoBocadillo = bocadillo.offsetWidth;
        bocadilloHasta = reloj + ms / 1000;
        pedirCuadro();
    }

    // ---------- viaje guiado ----------
    const T = reducido
        ? { despegue: 0, zoom: 0, espera: 0, lectura: 6500, final: 0 }
        : { despegue: 1700, zoom: 900, espera: 1200, lectura: 5200, final: 2400 };
    const tour = { activo: false, pausado: false, fase: "", t: 0, i: 0, s0: 0, s1: 0, dur: 0 };

    function iniciarViaje() {
        cerrarPanel(false);
        Object.assign(tour, { activo: true, pausado: false, i: 0 });
        btnTour.hidden = true;
        mandosTour.hidden = false;
        ponerPausa(false);
        sol.classList.add("pm-sol--viaje");
        btnPausa.focus({ preventScroll: true });
        anunciar("Empieza el viaje por los " + N + " actos.");
        fase("despegue");
    }
    function fase(f) {
        tour.fase = f;
        tour.t = 0;
        const i = tour.i;
        if (f === "despegue") {
            saltarA(i, 1300);
            const destino = poseParada(i, ALT.viaje);
            irA(destino, T.despegue, { salto: anguloHasta(destino) > 0.6 ? 0.4 : 0 });
            decir("¡Allá vamos! Primera parada", 2600);
        } else if (f === "zoom") {
            rob.modo = "parado";
            rob.i = i;
            irA(poseParada(i, ALT.parada), T.zoom);
            robot.saludar();
            marcarActivo(i);
            panelPrevisto = true;
            actualizarOffset(false);
            decir("Parada " + (i + 1) + " · " + rotulos[i].querySelector(".pm-rotulo-hora").textContent.trim(), T.zoom + T.espera + T.lectura);
            anunciar("Parada " + (i + 1) + " de " + N + ": " + textoActo(i) + ".");
        } else if (f === "lectura") {
            abrirPanel(i);
            panelProgreso.hidden = false;
            barraProgreso.style.transform = "scaleX(0)";
        } else if (f === "salida") {
            cerrarPanel(false);
            panelProgreso.hidden = true;
            const siguiente = (i + 1) % N;
            if (reducido) {
                tour.i = siguiente;
                rob.i = siguiente;
                rob.modo = "parado";
                if (siguiente === 0) fase("final");
                else fase("zoom");
                return;
            }
            tour.s0 = paradas[i].s;
            tour.s1 = siguiente === 0 ? L : paradas[siguiente].s;
            tour.dur = limitar(((tour.s1 - tour.s0) / VELOCIDAD) * 1000, 1800, 3600);
            rob.modo = "ruta";
            rob.s = tour.s0;
            camModo = "seguir";
            camT = null;
            marcarActivo(-1);
            decir(siguiente === 0 ? "Volvemos al primer acto" : "Siguiente parada: " + rotulos[siguiente].querySelector(".pm-rotulo-hora").textContent.trim(), 2200);
            tour.fase = "camino";
        } else if (f === "final") {
            rob.modo = "parado";
            rob.i = 0;
            robot.celebrar();
            decir("¡Vuelta completa! Hasta el 3 de febrero", 5000);
            irA(poseVista(), T.final);
            anunciar("Viaje completado: el robot ha vuelto al primer acto.");
            terminarViaje();
        }
    }
    function avanzarViaje(dtMs) {
        if (!tour.activo || tour.pausado) return;
        tour.t += dtMs;
        const f = tour.fase;
        if (f === "despegue" && tour.t >= T.despegue) fase("zoom");
        else if (f === "zoom" && tour.t >= T.zoom) fase("espera");
        else if (f === "espera" && tour.t >= T.espera) fase("lectura");
        else if (f === "lectura") {
            const p = Math.min(1, tour.t / T.lectura);
            barraProgreso.style.transform = `scaleX(${p.toFixed(3)})`;
            if (p >= 1) fase("salida");
        } else if (f === "camino") {
            const p = Math.min(1, tour.t / tour.dur);
            rob.s = tour.s0 + (tour.s1 - tour.s0) * suave(p);
            rob.andar = Math.min(1, p * 6, (1 - p) * 6);
            if (p >= 1) {
                rob.andar = 0;
                tour.i = (tour.i + 1) % N;
                rob.i = tour.i;
                rob.modo = "parado";
                fase(tour.i === 0 ? "final" : "zoom");
            }
        }
    }
    function ponerPausa(pausado) {
        tour.pausado = pausado;
        btnPausa.setAttribute("aria-pressed", String(pausado));
        btnPausa.querySelector("span").textContent = pausado ? "Seguir" : "Pausa";
        btnPausa.querySelector("use").setAttribute("href", pausado ? "#pm-i-play" : "#pm-i-pausa");
        sol.classList.toggle("pm-sol--pausa", pausado);
    }
    function pausarViaje(forzar) {
        if (!tour.activo) return;
        const nuevo = forzar === undefined ? !tour.pausado : forzar;
        if (nuevo === tour.pausado) return;
        ponerPausa(nuevo);
        anunciar(nuevo ? "Viaje en pausa." : "Viaje reanudado.");
        if (!nuevo) {
            // al seguir, la cámara vuelve a donde va el viaje
            if (tour.fase === "camino") camModo = "seguir";
            else if (tour.fase !== "despegue") irA(poseParada(tour.i, ALT.parada), 600);
        } else rob.andar = 0;
    }
    function siguienteViaje() {
        if (!tour.activo) return;
        if (tour.pausado) ponerPausa(false);
        if (tour.fase === "camino") tour.t = tour.dur;
        else if (tour.fase === "despegue") fase("zoom");
        else fase("salida");
    }
    function terminarViaje() {
        const enfocado = mandosTour.contains(document.activeElement);
        tour.activo = false;
        mandosTour.hidden = true;
        btnTour.hidden = false;
        btnTour.querySelector("span").textContent = "Repetir viaje";
        panelProgreso.hidden = true;
        sol.classList.remove("pm-sol--viaje", "pm-sol--pausa");
        if (enfocado) btnTour.focus({ preventScroll: true });
    }
    function detenerViaje(anunciarlo = true) {
        if (!tour.activo) return;
        if (tour.fase === "camino") {
            rob.modo = "parado";
            rob.andar = 0;
            rob.i = cercania(rob.s).i;
        }
        terminarViaje();
        btnTour.querySelector("span").textContent = "Iniciar viaje";
        if (camModo === "seguir") camModo = "libre";
        if (anunciarlo) {
            cerrarPanel(false);
            irA(poseVista(), 1200);
            anunciar("Viaje detenido.");
        }
    }
    btnTour.addEventListener("click", iniciarViaje);
    btnPausa.addEventListener("click", () => pausarViaje());
    btnSiguiente.addEventListener("click", siguienteViaje);
    btnDetener.addEventListener("click", () => detenerViaje(true));

    // ---------- interacción: arrastre, rueda, pellizco y teclado ----------
    const usuarioMueve = () => {
        ultimaInteraccion = reloj;
        if (camModo !== "libre") {
            camModo = "libre";
            camT = null;
        }
        if (tour.activo) pausarViaje(true);
    };
    const gradosPorPixel = () => (2 * Math.tan(THREE.MathUtils.degToRad(camara.fov / 2)) * Math.min(cam.alt, 2.2) * 0.9) / h;
    function girar(dx, dy) {
        const k = gradosPorPixel();
        cam.lon -= (dx * k) / Math.max(0.35, Math.cos(cam.lat));
        cam.lat = limitar(cam.lat + dy * k, -1.2, 1.2);
        pedirCuadro();
    }
    function zoom(factor) {
        cam.alt = limitar(cam.alt * factor, ALT.min, altMax);
        pedirCuadro();
    }

    let activa = false; // la rueda solo hace zoom después de pulsar la estrella (si no, la página se desplaza)
    let avisoTimer = 0;
    escena3d.addEventListener("pointerleave", () => { activa = false; });
    escena3d.addEventListener(
        "wheel",
        (e) => {
            if (e.target.closest(".pm-panel")) return;
            if (!activa && !e.ctrlKey && document.activeElement !== visor) {
                // deja pasar el scroll de la página y explica cómo hacer zoom
                aviso.classList.add("pm-sol-aviso--ver");
                clearTimeout(avisoTimer);
                avisoTimer = setTimeout(() => aviso.classList.remove("pm-sol-aviso--ver"), 1600);
                return;
            }
            e.preventDefault();
            usuarioMueve();
            let dy = e.deltaY;
            if (e.deltaMode === 1) dy *= 16;
            else if (e.deltaMode === 2) dy *= h;
            zoom(Math.exp(dy * (e.ctrlKey ? 0.01 : 0.0015)));
        },
        { passive: false }
    );

    const punteros = new Map();
    let gesto = null;
    let arrastrado = false;
    const UMBRAL = 6;
    const local = (e) => {
        const r = escena3d.getBoundingClientRect();
        return { x: e.clientX - r.left, y: e.clientY - r.top };
    };
    visor.addEventListener("pointerdown", (e) => {
        if (e.pointerType === "mouse" && e.button !== 0) return;
        activa = true;
        punteros.set(e.pointerId, local(e));
        vel.lat = vel.lon = 0;
        if (punteros.size === 1) {
            arrastrado = false;
            const p = punteros.get(e.pointerId);
            gesto = { tipo: "girar", id: e.pointerId, x: p.x, y: p.y, tocar: e.pointerType !== "mouse" };
        } else if (punteros.size === 2) {
            arrastrado = true;
            usuarioMueve();
            const [a, b] = [...punteros.values()];
            gesto = { tipo: "pellizco", d0: Math.hypot(b.x - a.x, b.y - a.y) || 1, alt0: cam.alt, my: (a.y + b.y) / 2 };
            for (const id of punteros.keys()) {
                try { visor.setPointerCapture(id); } catch { /* puntero ya liberado */ }
            }
        }
    });
    visor.addEventListener("pointermove", (e) => {
        if (!punteros.has(e.pointerId) || !gesto) return;
        const p = local(e);
        const antes = punteros.get(e.pointerId);
        punteros.set(e.pointerId, p);
        if (gesto.tipo === "girar" && e.pointerId === gesto.id) {
            if (!arrastrado && Math.hypot(p.x - gesto.x, p.y - gesto.y) > UMBRAL) {
                arrastrado = true;
                usuarioMueve();
                visor.classList.add("pm-arrastrando");
                try { visor.setPointerCapture(e.pointerId); } catch { /* nada */ }
            }
            if (arrastrado) {
                const dx = p.x - antes.x;
                // en pantallas táctiles el gesto vertical desplaza la página (touch-action: pan-y)
                const dy = gesto.tocar ? 0 : p.y - antes.y;
                girar(dx, dy);
                vel.lon = dx;
                vel.lat = dy;
                ultimaInteraccion = reloj;
            }
        } else if (gesto.tipo === "pellizco" && punteros.size >= 2) {
            const [a, b] = [...punteros.values()];
            const d = Math.hypot(b.x - a.x, b.y - a.y) || 1;
            cam.alt = limitar(gesto.alt0 * (gesto.d0 / d), ALT.min, altMax);
            const my = (a.y + b.y) / 2;
            girar(0, my - gesto.my);
            gesto.my = my;
            ultimaInteraccion = reloj;
        }
    });
    function soltar(e) {
        if (!punteros.has(e.pointerId)) return;
        const p = punteros.get(e.pointerId);
        punteros.delete(e.pointerId);
        if (punteros.size === 0) {
            if (!arrastrado && e.type === "pointerup") tocarTorre(p);
            gesto = null;
            visor.classList.remove("pm-arrastrando");
            if (e.type === "pointercancel") vel.lat = vel.lon = 0;
            arrastrado = false;
        } else if (punteros.size === 1) {
            const [id, q] = [...punteros.entries()][0];
            gesto = { tipo: "girar", id, x: q.x, y: q.y, tocar: e.pointerType !== "mouse" };
            arrastrado = true;
        }
    }
    visor.addEventListener("pointerup", soltar);
    visor.addEventListener("pointercancel", soltar);
    visor.addEventListener("lostpointercapture", (e) => {
        if (punteros.has(e.pointerId) && e.pointerType !== "mouse") soltar(e);
    });
    // clic en una torre 3D
    const rayo = new THREE.Raycaster();
    const toques = islas.map((x) => x.toque);
    function tocarTorre(p) {
        rayo.setFromCamera(new THREE.Vector2((p.x / w) * 2 - 1, -(p.y / h) * 2 + 1), camara);
        const golpe = rayo.intersectObjects(toques, false)[0];
        if (!golpe) return;
        const i = golpe.object.userData.indice;
        if (visible[i] > 0.3) seleccionar(i, { foco: true });
    }

    visor.addEventListener("keydown", (e) => {
        if (e.ctrlKey || e.metaKey || e.altKey) return;
        const k = e.key;
        const paso = 0.12 * Math.min(1, cam.alt);
        const acciones = {
            ArrowLeft: () => { cam.lon -= paso; },
            ArrowRight: () => { cam.lon += paso; },
            ArrowUp: () => { cam.lat = limitar(cam.lat + paso, -1.2, 1.2); },
            ArrowDown: () => { cam.lat = limitar(cam.lat - paso, -1.2, 1.2); },
            "+": () => zoom(0.8),
            "=": () => zoom(0.8),
            "-": () => zoom(1.25),
            _: () => zoom(1.25),
            0: () => verTodo(),
            Escape: () => cerrarPanel(false),
        };
        if (!acciones[k]) return;
        e.preventDefault();
        if (k !== "Escape" && k !== "0") usuarioMueve();
        acciones[k]();
        pedirCuadro();
    });
    // con Tab a un rótulo que está detrás del sol: la estrella gira hasta enseñarlo
    escena3d.querySelector(".pm-rotulos").addEventListener("focusin", (e) => {
        const b = e.target.closest(".pm-rotulo");
        if (!b) return;
        const i = Number(b.dataset.indice);
        if (visible[i] < 0.6 && !tour.activo) {
            ultimaInteraccion = reloj;
            irA({ ...latLon(paradas[i].encuadre), alt: Math.min(cam.alt, altVista * 0.75) }, 700);
        }
    });

    function verTodo() {
        if (tour.activo) detenerViaje(false);
        cerrarPanel(false);
        irA(poseVista(), 1100);
    }
    escena3d.querySelector("#pm-acercar").addEventListener("click", () => { usuarioMueve(); zoom(0.72); });
    escena3d.querySelector("#pm-alejar").addEventListener("click", () => { usuarioMueve(); zoom(1 / 0.72); });
    escena3d.querySelector("#pm-reiniciar").addEventListener("click", verTodo);

    // ---------- estados en directo (los calcula mapa-programa.js) ----------
    function leerEstados() {
        let hecho = 0;
        rotulos.forEach((b, i) => {
            const estado = b.dataset.estado || "proximamente";
            const isla = islas[i];
            isla.estado = estado;
            isla.aroMat.color.setHex(COLOR_ESTADO[estado] ?? COLOR_ESTADO.proximamente);
            isla.iconoMat.color.setHex(estado === "finalizada" ? 0x9fd9d2 : 0xffffff);
            if (estado !== "proximamente") hecho = Math.max(hecho, paradas[i].s / L);
        });
        rutaMat.uniforms.uHecho.value = hecho;
        estadoHecho = hecho;
        pedirCuadro();
    }
    let estadoHecho = 0;
    raiz.addEventListener("pm:estados", leerEstados);
    leerEstados();

    // ---------- rótulos y bocadillo (HTML proyectado desde 3D) ----------
    const visible = new Array(N).fill(1);
    const estadoRotulo = rotulos.map(() => ({ x: -1, y: -1, o: -1, abierto: null, z: -1, ancho: 120, cola: 0 }));
    const vProj = new THREE.Vector3();
    const haciaCam = new THREE.Vector3();
    function colocarRotulos(alt) {
        const abiertos = alt < 0.95;
        for (let i = 0; i < N; i++) {
            const p = paradas[i];
            vProj.copy(p.dir).multiplyScalar(R + 0.085);
            haciaCam.copy(camara.position).sub(vProj).normalize();
            const cara = p.dir.dot(haciaCam);
            vProj.project(camara);
            const x = (vProj.x * 0.5 + 0.5) * w;
            const y = (-vProj.y * 0.5 + 0.5) * h;
            const dentro = vProj.z < 1 && x > -40 && x < w + 40 && y > -20 && y < h + 120;
            const o = dentro ? smooth(0.0, 0.22, cara) : 0;
            visible[i] = o;
            const st = estadoRotulo[i];
            const li = itemsRotulo[i];
            // en el móvil, con la ficha abierta, el rótulo va compacto (el título ya está en la ficha)
            const ab = (abiertos || i === actual) && !(w < 768 && !panel.hidden);
            if (ab !== st.abierto) {
                rotulos[i].classList.toggle("pm-rotulo--abierto", ab);
                st.abierto = ab;
                st.ancho = rotulos[i].offsetWidth || st.ancho;
            }
            // el rótulo no se sale por los lados: se desplaza y su punta sigue señalando la torre
            const mitad = st.ancho / 2;
            const xc = w > st.ancho + 16 ? limitar(x, mitad + 8, w - mitad - 8) : x;
            const cola = Math.round(limitar(x - xc, -mitad + 16, mitad - 16));
            if (cola !== st.cola) {
                rotulos[i].style.setProperty("--cola", cola + "px");
                st.cola = cola;
            }
            if (Math.abs(st.x - xc) > 0.2 || Math.abs(st.y - y) > 0.2) {
                li.style.transform = `translate3d(${xc.toFixed(1)}px, ${y.toFixed(1)}px, 0)`;
                st.x = xc;
                st.y = y;
            }
            const oo = Math.round(o * 20) / 20;
            if (oo !== st.o) {
                li.style.opacity = String(oo);
                li.classList.toggle("pm-rotulo-oculto", oo < 0.3);
                st.o = oo;
            }
            const z = Math.round(cara * 50) + (i === actual ? 100 : 0);
            if (z !== st.z) {
                li.style.zIndex = String(50 + z);
                st.z = z;
            }
        }
        // bocadillo a la izquierda del robot (el oeste queda a la izquierda: la cámara tiene el norte arriba);
        // si no cabe, a la derecha
        const esteR = marco(rob.dir).este;
        vProj.copy(rob.dir).addScaledVector(esteR, -0.024).normalize().multiplyScalar(R + 0.04);
        haciaCam.copy(camara.position).sub(vProj).normalize();
        const caraR = rob.dir.dot(haciaCam);
        vProj.project(camara);
        let bx = (vProj.x * 0.5 + 0.5) * w;
        let by = (-vProj.y * 0.5 + 0.5) * h;
        const derecha = bx - anchoBocadillo - 18 < 6;
        if (derecha) {
            vProj.copy(rob.dir).addScaledVector(esteR, 0.024).normalize().multiplyScalar(R + 0.04).project(camara);
            bx = (vProj.x * 0.5 + 0.5) * w;
            by = (-vProj.y * 0.5 + 0.5) * h;
        }
        bocadillo.classList.toggle("pm-bocadillo--derecha", derecha);
        const verB = reloj < bocadilloHasta && caraR > 0.15 && !(w < 768 && alt > 1.2) && vProj.z < 1 && bx > 0 && bx < w && by > 40 && by < h;
        bocadillo.style.transform = `translate3d(${bx.toFixed(1)}px, ${by.toFixed(1)}px, 0)`;
        bocadillo.classList.toggle("pm-bocadillo--ver", verB);
    }

    // ---------- bucle ----------
    let anterior = performance.now();
    const medidor = { fps: 0, cuadros: 0, desde: performance.now(), lentos: 0, muestras: 0 };

    function cuadro(ahora) {
        const dt = Math.min(0.05, (ahora - anterior) / 1000);
        anterior = ahora;
        reloj += dt;
        avanzarViaje(dt * 1000);

        // cámara
        if (camModo === "tween" && camT) {
            camT.t += dt * 1000;
            const p = Math.min(1, camT.t / camT.ms);
            const e = suave(p);
            cam.lat = camT.de.lat + (camT.a.lat - camT.de.lat) * e;
            cam.lon = camT.de.lon + (camT.a.lon - camT.de.lon) * e;
            cam.alt = Math.exp(Math.log(camT.de.alt) + (Math.log(camT.a.alt) - Math.log(camT.de.alt)) * e) + camT.salto * Math.sin(Math.PI * p);
            if (p >= 1) {
                const fin = camT.alFin;
                camT = null;
                camModo = "libre";
                fin?.();
            }
            sucio = true;
        } else if (camModo === "seguir") {
            const k = 1 - Math.exp(-dt * 2.6);
            const objetivo = latLon(rob.dir);
            cam.lat += (objetivo.lat - cam.lat) * k;
            cam.lon += envolver(objetivo.lon - cam.lon) * k;
            cam.alt += (ALT.viaje - cam.alt) * k;
            sucio = true;
        } else if (!reducido) {
            // inercia del arrastre
            if (!gesto && (Math.abs(vel.lon) > 0.05 || Math.abs(vel.lat) > 0.05)) {
                girar(vel.lon, vel.lat);
                vel.lon *= Math.pow(0.002, dt);
                vel.lat *= Math.pow(0.002, dt);
            }
            // en reposo (sin viaje ni ficha abierta) la estrella gira despacio
            const quieto = reloj - ultimaInteraccion > 3 && !gesto && panel.hidden && !panelPrevisto && !tour.activo;
            if (quieto) cam.lon += dt * 0.05 * smooth(0.5, 1.6, cam.alt);
        }
        cam.alt = limitar(cam.alt, ALT.min, Math.max(altMax, cam.alt));

        // offset del panel (se suaviza)
        if (!reducido) {
            const k = 1 - Math.exp(-dt * 6);
            offset.x += (offset.ox - offset.x) * k;
            offset.y += (offset.oy - offset.y) * k;
        }

        // robot
        let volar = false;
        if (rob.modo === "salto") {
            rob.salto.t += dt * 1000;
            if (rob.salto.t >= rob.salto.dur) rob.modo = "parado";
        }
        if (rob.modo !== "ruta") rob.andar = 0;

        const animar = !reducido;
        if (!animar && reloj >= bocadilloHasta && bocadillo.classList.contains("pm-bocadillo--ver")) sucio = true;
        if (!animar && !sucio) {
            contar(ahora);
            return;
        }
        volar = colocarRobot(dt);
        robot.animar(dt, reloj, { andar: rob.andar, volar, quieto: reducido });

        if (Math.abs(offset.x) > 0.5 || Math.abs(offset.y) > 0.5) camara.setViewOffset(w, h, offset.x, offset.y, w, h);
        else camara.clearViewOffset();
        const { cerca, alt } = aplicarCamara(reloj);

        // uniformes
        const t = reducido ? 14 : reloj;
        solMat.uniforms.uTiempo.value = t;
        solMat.uniforms.uCerca.value = cerca;
        solMat.uniforms.uExposicion.value = 1 - 0.16 * cerca;
        coronaMat.uniforms.uTiempo.value = t;
        const D = camara.position.length();
        const limbo = (R * D) / Math.sqrt(Math.max(1e-4, D * D - R * R));
        const escala = Math.max(3.4, limbo * 2 * 1.7);
        coronaMat.uniforms.uLimbo.value = limbo;
        coronaMat.uniforms.uEscala.value = escala;
        coronaMat.uniforms.uHalo.value = reducido ? 1 : 0.8 + 0.2 * (0.5 + 0.5 * Math.sin((reloj * Math.PI) / 3)); // 3000 ms en cada sentido
        corona.scale.setScalar(escala);
        // el plano mira a la cámara desde el centro: así el borde del sol coincide con el anillo de la corona
        corona.lookAt(camara.position);
        for (const m of erupMats) m.uniforms.uTiempo.value = t;
        estrellasMat.uniforms.uTiempo.value = t;
        rutaMat.uniforms.uTiempo.value = t;
        rutaMat.uniforms.uHecho.value = tour.activo && (tour.fase === "camino" || tour.i > 0)
            ? Math.max(estadoHecho, (tour.fase === "camino" ? rob.s : paradas[tour.i].s) / L)
            : estadoHecho;

        // islas: la onda de «En emisión» y el chip activo
        islas.forEach((isla, i) => {
            const emision = isla.estado === "emision";
            if (emision && animar) {
                const f = (reloj * 0.6 + i * 0.13) % 1;
                isla.onda.scale.setScalar(1 + f * 1.4);
                isla.ondaMat.opacity = (1 - f) * 0.9;
            } else {
                isla.onda.scale.setScalar(1.15);
                isla.ondaMat.opacity = emision ? 0.8 : 0;
            }
            isla.chip.scale.setScalar(i === actual || (tour.activo && i === tour.i && tour.fase !== "camino") ? 1.18 : 1);
        });

        // luz clave desde arriba-izquierda de la cámara
        luzClave.position.copy(camara.position).addScaledVector(camara.up, 0.6).add(tmp.set(-0.3, 0, 0).applyQuaternion(camara.quaternion));
        luzClave.target.position.copy(robot.grupo.position);

        renderer.render(escena, camara);
        colocarRotulos(alt);
        sucio = false;
        if (!listo) {
            listo = true;
            sol.classList.remove("pm-sol--cargando");
            sol.classList.add("pm-sol--lista");
        }
        contar(ahora);
    }
    let listo = false;
    function contar(ahora) {
        medidor.cuadros++;
        if (ahora - medidor.desde >= 1000) {
            medidor.fps = Math.round((medidor.cuadros * 1000) / (ahora - medidor.desde));
            medidor.cuadros = 0;
            medidor.desde = ahora;
            // móvil: si no llega a 30 fps durante 4 s seguidos, se quita la escena (queda la lista)
            if (movil && !reducido && document.visibilityState === "visible") {
                medidor.muestras++;
                medidor.lentos = medidor.fps < 30 ? medidor.lentos + 1 : 0;
                if (medidor.lentos >= 4 && medidor.muestras < 20) {
                    console.info("[programa-sol] el móvil no llega a 30 fps: se deja solo la lista");
                    liberar();
                    sol.hidden = true;
                }
            }
        }
    }

    // ---------- pausa: fuera de pantalla o pestaña oculta ----------
    let enPantalla = true;
    let enMarcha = false;
    function actualizarMarcha() {
        const debe = enPantalla && !document.hidden;
        if (debe === enMarcha) return;
        enMarcha = debe;
        if (debe) {
            anterior = performance.now();
            medidor.desde = anterior;
            medidor.cuadros = 0;
            sucio = true;
            renderer.setAnimationLoop(cuadro);
        } else {
            renderer.setAnimationLoop(null);
        }
    }
    const io = new IntersectionObserver((e) => {
        enPantalla = e[0].isIntersecting;
        actualizarMarcha();
    });
    io.observe(escena3d);
    const ro = new ResizeObserver(medir);
    ro.observe(escena3d);
    document.addEventListener("visibilitychange", actualizarMarcha);

    // ---------- limpieza ----------
    let liberado = false;
    function liberar() {
        if (liberado) return;
        liberado = true;
        renderer.setAnimationLoop(null);
        io.disconnect();
        ro.disconnect();
        document.removeEventListener("visibilitychange", actualizarMarcha);
        escena.traverse((o) => {
            o.geometry?.dispose();
            if (o.material) [].concat(o.material).forEach((m) => m.dispose());
        });
        Object.values(geo).forEach((g) => g.dispose());
        Object.values(texturas).forEach((t) => t.dispose());
        robot.liberar();
        entorno.dispose();
        renderer.dispose();
        lienzo.remove();
    }
    const alOcultar = (e) => {
        if (e.persisted) {
            enPantalla = false;
            actualizarMarcha();
        } else liberar();
    };
    const alMostrar = (e) => {
        if (e.persisted && !liberado) {
            enPantalla = true;
            actualizarMarcha();
        }
    };
    window.addEventListener("pagehide", alOcultar);
    window.addEventListener("pageshow", alMostrar);

    function anunciar(texto) {
        anuncio.textContent = "";
        setTimeout(() => { anuncio.textContent = texto; }, 30);
    }

    // ---------- arranque: la cámara ya se mueve desde el primer cuadro (se acerca desde el espacio) ----------
    medir();
    cam.alt = reducido ? altVista : altVista * 1.45;
    if (!reducido) irA(poseVista(), 1800);
    setTimeout(() => decir("Sigue la ruta de los actos", 6000), reducido ? 0 : 1000);
    actualizarMarcha();

    // si se entra con #parada-N, se abre esa parada
    const ancla = /^#parada-(\d+)$/.exec(location.hash);
    if (ancla) {
        const i = Number(ancla[1]) - 1;
        if (i >= 0 && i < N) setTimeout(() => seleccionar(i), reducido ? 0 : 400);
    }

    const api = {
        get fps() { return medidor.fps; },
        get enMarcha() { return enMarcha; },
        get estado() {
            return { tour: { ...tour }, robot: { modo: rob.modo, i: rob.i }, camara: { ...cam, modo: camModo }, actual, altVista };
        },
        viaje: iniciarViaje,
        siguiente: siguienteViaje,
        pausa: () => pausarViaje(),
        detener: () => detenerViaje(true),
        seleccionar: (i) => seleccionar(i, { foco: true }),
        vista: verTodo,
        liberar,
    };
    return api;
}
