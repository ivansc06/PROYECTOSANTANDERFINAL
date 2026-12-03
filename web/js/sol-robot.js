// Robot guía del programa con TRAJE TÉRMICO (anticalor), hecho solo con geometrías de three.js.
// Casco plateado con visor dorado reflectante, traje aluminizado con franjas amarillas,
// guantes y botas gruesas, y mochila refrigerante con tubos azules. Es el mismo robot de la web
// (antena con luz coral, ojos turquesa), vestido para la superficie de la estrella.
// El modelo mira hacia +Z y tiene los pies en y = 0; mide unas 1,4 unidades de alto.
import * as THREE from "three";

export function crearRobot({ detalle = 1 } = {}) {
    const seg = detalle >= 1 ? 20 : 12;
    const mat = {
        traje: new THREE.MeshStandardMaterial({ color: 0xe3e7ec, metalness: 0.82, roughness: 0.3 }),
        franja: new THREE.MeshStandardMaterial({ color: 0xffd100, metalness: 0.15, roughness: 0.45, emissive: 0x5a4400, emissiveIntensity: 0.5 }),
        grueso: new THREE.MeshStandardMaterial({ color: 0x2c3a48, metalness: 0.25, roughness: 0.7 }),
        suela: new THREE.MeshStandardMaterial({ color: 0x0e2a3b, metalness: 0.1, roughness: 0.85 }),
        visor: new THREE.MeshStandardMaterial({ color: 0xf0b02a, metalness: 1, roughness: 0.1, emissive: 0x3a2200, emissiveIntensity: 0.35 }),
        mochila: new THREE.MeshStandardMaterial({ color: 0x1f5faf, metalness: 0.35, roughness: 0.42 }),
        bidon: new THREE.MeshStandardMaterial({ color: 0xcfe8ff, metalness: 0.7, roughness: 0.25 }),
        tubo: new THREE.MeshStandardMaterial({ color: 0x3fb8ff, metalness: 0.2, roughness: 0.35, emissive: 0x0a5b96, emissiveIntensity: 0.9 }),
        ojo: new THREE.MeshBasicMaterial({ color: 0x5fe8da }),
        luz: new THREE.MeshBasicMaterial({ color: 0xff6b4a }),
        nucleo: new THREE.MeshBasicMaterial({ color: 0x5fe8da }),
        llama: new THREE.MeshBasicMaterial({ color: 0xffb347, transparent: true, opacity: 0.9, blending: THREE.AdditiveBlending, depthWrite: false }),
        sombra: new THREE.MeshBasicMaterial({ color: 0x3a0a00, transparent: true, opacity: 0.45, depthWrite: false }),
    };
    const robot = new THREE.Group();
    robot.name = "robot";
    const add = (padre, geo, m, x = 0, y = 0, z = 0) => {
        const malla = new THREE.Mesh(geo, m);
        malla.position.set(x, y, z);
        padre.add(malla);
        return malla;
    };
    // anillo (franja) alrededor de un cilindro o cápsula
    const anillo = (padre, radio, y, alto = 0.045) => add(padre, new THREE.CylinderGeometry(radio, radio, alto, seg, 1, true), mat.franja, 0, y, 0);

    // sombra en el suelo (el plasma de debajo)
    const sombra = add(robot, new THREE.CircleGeometry(0.34, seg), mat.sombra, 0, 0.004, 0);
    sombra.rotation.x = -Math.PI / 2;
    sombra.scale.set(1, 0.8, 1);

    // cuerpo que sube y baja al andar
    const cuerpo = new THREE.Group();
    robot.add(cuerpo);

    // ---- piernas (pivote en la cadera) con botas gruesas ----
    const piernas = [];
    for (const lado of [-1, 1]) {
        const cadera = new THREE.Group();
        cadera.position.set(lado * 0.12, 0.42, 0);
        cuerpo.add(cadera);
        add(cadera, new THREE.CapsuleGeometry(0.08, 0.16, 6, seg), mat.traje, 0, -0.16, 0);
        anillo(cadera, 0.083, -0.12);
        // bota: caña gruesa + puntera redondeada + suela
        add(cadera, new THREE.CylinderGeometry(0.1, 0.11, 0.14, seg), mat.grueso, 0, -0.31, 0);
        const puntera = add(cadera, new THREE.CapsuleGeometry(0.095, 0.1, 6, seg), mat.grueso, 0, -0.355, 0.05);
        puntera.rotation.x = Math.PI / 2;
        add(cadera, new THREE.BoxGeometry(0.22, 0.045, 0.34), mat.suela, 0, -0.4, 0.04);
        piernas.push(cadera);
    }

    // ---- torso aluminizado con franjas ----
    const torso = add(cuerpo, new THREE.CapsuleGeometry(0.21, 0.2, 8, seg), mat.traje, 0, 0.62, 0);
    torso.scale.set(1, 1, 0.82);
    for (const y of [0.52, 0.7]) {
        const f = anillo(cuerpo, 0.212, y, 0.05);
        f.scale.set(1, 1, 0.82);
    }
    // panel del pecho con el núcleo turquesa (como el robot de la web)
    add(cuerpo, new THREE.BoxGeometry(0.15, 0.1, 0.03), mat.grueso, 0, 0.615, 0.17);
    const nucleo = add(cuerpo, new THREE.CircleGeometry(0.03, seg), mat.nucleo, 0, 0.615, 0.187);

    // ---- brazos (pivote en el hombro) con guantes gruesos ----
    const brazos = [];
    for (const lado of [-1, 1]) {
        const hombro = new THREE.Group();
        hombro.position.set(lado * 0.27, 0.74, 0);
        cuerpo.add(hombro);
        add(hombro, new THREE.SphereGeometry(0.075, seg, 10), mat.traje, 0, 0, 0);
        add(hombro, new THREE.CapsuleGeometry(0.062, 0.2, 6, seg), mat.traje, 0, -0.16, 0);
        anillo(hombro, 0.065, -0.15, 0.04);
        // manguito y guante
        add(hombro, new THREE.CylinderGeometry(0.08, 0.072, 0.07, seg), mat.grueso, 0, -0.29, 0);
        const guante = add(hombro, new THREE.SphereGeometry(0.085, seg, 12), mat.grueso, 0, -0.36, 0.01);
        guante.scale.set(1, 1.1, 0.9);
        brazos.push(hombro);
    }

    // ---- casco con visor dorado ----
    const cabeza = new THREE.Group();
    cabeza.position.set(0, 1.02, 0);
    cuerpo.add(cabeza);
    anillo(cuerpo, 0.15, 0.86, 0.06); // junta del cuello (amarilla)
    add(cabeza, new THREE.SphereGeometry(0.23, seg + 8, seg), mat.traje, 0, 0, 0);
    // visor: casquete de esfera por delante (phi = π/2 apunta a +Z)
    add(cabeza, new THREE.SphereGeometry(0.236, seg + 8, seg, Math.PI / 2 - 0.95, 1.9, 0.98, 0.95), mat.visor, 0, 0, 0);
    // ojos que brillan a través del visor
    for (const lado of [-1, 1]) {
        const ojo = add(cabeza, new THREE.CapsuleGeometry(0.022, 0.04, 4, 8), mat.ojo, lado * 0.075, 0.0, 0.232);
        ojo.scale.set(1, 1, 0.4);
    }
    // tomas de refrigeración a los lados (las «orejas» turquesa del robot de la web)
    for (const lado of [-1, 1]) {
        const toma = add(cabeza, new THREE.CylinderGeometry(0.06, 0.06, 0.06, seg), mat.mochila, lado * 0.235, -0.01, -0.01);
        toma.rotation.z = Math.PI / 2;
    }
    // antena con luz coral
    add(cabeza, new THREE.CylinderGeometry(0.012, 0.012, 0.17, 6), mat.grueso, 0.06, 0.3, -0.02);
    const luz = add(cabeza, new THREE.SphereGeometry(0.035, 12, 8), mat.luz, 0.06, 0.4, -0.02);

    // ---- mochila refrigerante: depósito, dos bidones y tubos azules al casco ----
    add(cuerpo, new THREE.BoxGeometry(0.32, 0.36, 0.14), mat.mochila, 0, 0.66, -0.24);
    for (const lado of [-1, 1]) {
        add(cuerpo, new THREE.CylinderGeometry(0.055, 0.055, 0.32, seg), mat.bidon, lado * 0.1, 0.66, -0.33);
        add(cuerpo, new THREE.CylinderGeometry(0.058, 0.058, 0.035, seg), mat.franja, lado * 0.1, 0.66, -0.33);
        const curva = new THREE.CatmullRomCurve3([
            new THREE.Vector3(lado * 0.13, 0.84, -0.26),
            new THREE.Vector3(lado * 0.22, 0.95, -0.2),
            new THREE.Vector3(lado * 0.27, 1.0, -0.06),
            new THREE.Vector3(lado * 0.255, 1.01, -0.01),
        ]);
        add(cuerpo, new THREE.TubeGeometry(curva, 16, 0.022, 8, false), mat.tubo);
    }
    // llama del propulsor (solo se ve al saltar de una parada a otra)
    const llama = add(cuerpo, new THREE.ConeGeometry(0.07, 0.3, 12), mat.llama, 0, 0.32, -0.25);
    llama.rotation.x = Math.PI;
    llama.visible = false;

    // ---------- animación ----------
    const estado = { fase: 0, saludo: 0, fiesta: 0, salto: 0 };
    /**
     * @param dt segundos desde el último cuadro
     * @param t tiempo total
     * @param opciones { andar: 0..1, volar: bool, quieto: bool (reducir movimiento) }
     */
    function animar(dt, t, { andar = 0, volar = false, quieto = false } = {}) {
        if (quieto) {
            piernas.forEach((p) => (p.rotation.x = 0));
            brazos.forEach((b) => b.rotation.set(0, 0, 0));
            cuerpo.position.y = 0;
            llama.visible = false;
            return;
        }
        estado.fase += dt * 9 * andar;
        const s = Math.sin(estado.fase);
        piernas[0].rotation.x = s * 0.55 * andar;
        piernas[1].rotation.x = -s * 0.55 * andar;
        brazos[0].rotation.x = -s * 0.45 * andar;
        brazos[1].rotation.x = s * 0.45 * andar;
        // respira cuando está quieto, rebota al andar
        cuerpo.position.y = Math.abs(Math.cos(estado.fase)) * 0.035 * andar + Math.sin(t * 2.2) * 0.012 * (1 - andar);
        cabeza.rotation.y = Math.sin(t * 0.7) * 0.18 * (1 - andar);
        // saludo con el brazo derecho al llegar a una parada
        if (estado.saludo > 0) {
            estado.saludo = Math.max(0, estado.saludo - dt);
            const k = Math.min(1, estado.saludo * 3, (1.6 - estado.saludo) * 4);
            brazos[1].rotation.z = 2.5 * k;
            brazos[1].rotation.x = Math.sin(t * 12) * 0.25 * k;
        } else {
            brazos[1].rotation.z *= 0.85;
        }
        brazos[0].rotation.z = 0;
        // fiesta al terminar el viaje: saltitos
        if (estado.fiesta > 0) {
            estado.fiesta = Math.max(0, estado.fiesta - dt);
            cuerpo.position.y += Math.abs(Math.sin(estado.fiesta * 9)) * 0.22;
            brazos[0].rotation.z = -2.3;
            brazos[1].rotation.z = 2.3;
        }
        // propulsor
        llama.visible = volar;
        if (volar) llama.scale.set(1, 0.75 + Math.random() * 0.5, 1);
        // luz de la antena parpadea
        luz.visible = Math.sin(t * 5) > -0.6;
        nucleo.scale.setScalar(0.85 + Math.sin(t * 3) * 0.15);
    }

    return {
        grupo: robot,
        animar,
        saludar() { estado.saludo = 1.6; },
        celebrar() { estado.fiesta = 1.6; },
        liberar() {
            robot.traverse((o) => o.geometry?.dispose());
            Object.values(mat).forEach((m) => m.dispose());
        },
    };
}
