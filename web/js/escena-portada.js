// Portada 3D: la estrella de La Salle (extruida desde img/estrella-lasalle.svg)
// flotando sobre un mar Cantábrico hecho con un shader propio de olas.
// Reacciona al ratón (la estrella se orienta y la cámara se desplaza) y al scroll
// (la cámara se aleja y la estrella gira y sube). El texto de la portada es HTML.
import * as THREE from "three";
import { SVGLoader } from "three/addons/loaders/SVGLoader.js";
import { esMovil } from "./preferencias.js";

const COLORES = {
    azul: new THREE.Color("#1f5faf"),
    turquesa: new THREE.Color("#12b5a5"),
    tinta: new THREE.Color("#0e2a3b"),
    horizonte: new THREE.Color("#dcefef"), // claro con un punto turquesa: al mezclarse con el azul no sale lila
    amarillo: new THREE.Color("#ffd100"),
};

// ---------- Shader del mar ----------
// Ruido simplex 3D (Ashima Arts / Stefan Gustavson, licencia MIT).
const RUIDO = /* glsl */ `
vec3 mod289(vec3 x){return x-floor(x*(1./289.))*289.;}
vec4 mod289(vec4 x){return x-floor(x*(1./289.))*289.;}
vec4 permute(vec4 x){return mod289(((x*34.)+10.)*x);}
vec4 taylorInvSqrt(vec4 r){return 1.79284291400159-.85373472095314*r;}
float snoise(vec3 v){
  const vec2 C=vec2(1./6.,1./3.);const vec4 D=vec4(0.,.5,1.,2.);
  vec3 i=floor(v+dot(v,C.yyy));vec3 x0=v-i+dot(i,C.xxx);
  vec3 g=step(x0.yzx,x0.xyz);vec3 l=1.-g;vec3 i1=min(g.xyz,l.zxy);vec3 i2=max(g.xyz,l.zxy);
  vec3 x1=x0-i1+C.xxx;vec3 x2=x0-i2+C.yyy;vec3 x3=x0-D.yyy;
  i=mod289(i);
  vec4 p=permute(permute(permute(i.z+vec4(0.,i1.z,i2.z,1.))+i.y+vec4(0.,i1.y,i2.y,1.))+i.x+vec4(0.,i1.x,i2.x,1.));
  float n_=.142857142857;vec3 ns=n_*D.wyz-D.xzx;
  vec4 j=p-49.*floor(p*ns.z*ns.z);vec4 x_=floor(j*ns.z);vec4 y_=floor(j-7.*x_);
  vec4 x=x_*ns.x+ns.yyyy;vec4 y=y_*ns.x+ns.yyyy;vec4 h=1.-abs(x)-abs(y);
  vec4 b0=vec4(x.xy,y.xy);vec4 b1=vec4(x.zw,y.zw);
  vec4 s0=floor(b0)*2.+1.;vec4 s1=floor(b1)*2.+1.;vec4 sh=-step(h,vec4(0.));
  vec4 a0=b0.xzyw+s0.xzyw*sh.xxyy;vec4 a1=b1.xzyw+s1.xzyw*sh.zzww;
  vec3 p0=vec3(a0.xy,h.x);vec3 p1=vec3(a0.zw,h.y);vec3 p2=vec3(a1.xy,h.z);vec3 p3=vec3(a1.zw,h.w);
  vec4 norm=taylorInvSqrt(vec4(dot(p0,p0),dot(p1,p1),dot(p2,p2),dot(p3,p3)));
  p0*=norm.x;p1*=norm.y;p2*=norm.z;p3*=norm.w;
  vec4 m=max(.5-vec4(dot(x0,x0),dot(x1,x1),dot(x2,x2),dot(x3,x3)),0.);m=m*m;
  return 105.*dot(m*m,vec4(dot(p0,x0),dot(p1,x1),dot(p2,x2),dot(p3,x3)));
}`;

const MAR_VERTEX = /* glsl */ `
uniform float uTiempo;
varying vec3 vPos;
varying vec3 vNormal;
varying float vAlt;
${RUIDO}
float olas(vec2 p){
  float t=uTiempo;
  float h=0.;
  h+=sin(dot(p,vec2(.8,.6))*.85+t*1.0)*.16;
  h+=sin(dot(p,vec2(-.55,.84))*1.5+t*1.4)*.08;
  h+=sin(dot(p,vec2(.3,-.95))*2.6+t*2.0)*.035;
  h+=snoise(vec3(p*.32,t*.22))*.22;
  h+=snoise(vec3(p*1.25,t*.45))*.045;
  return h;
}
void main(){
  vec3 p=(modelMatrix*vec4(position,1.)).xyz;
  float e=.08;
  float h=olas(p.xz);
  float hx=olas(p.xz+vec2(e,0.));
  float hz=olas(p.xz+vec2(0.,e));
  p.y+=h;
  vNormal=normalize(vec3(h-hx,e,h-hz));
  vAlt=h;
  vPos=p;
  gl_Position=projectionMatrix*viewMatrix*vec4(p,1.);
}`;

const MAR_FRAGMENT = /* glsl */ `
uniform float uTiempo;
uniform vec3 uAzul, uTurquesa, uTinta, uHorizonte, uAmarillo;
uniform vec3 uEstrella;
uniform vec3 uLuz;
varying vec3 vPos;
varying vec3 vNormal;
varying float vAlt;
${RUIDO}
void main(){
  vec3 n=normalize(vNormal);
  vec3 v=normalize(cameraPosition-vPos);
  vec3 l=normalize(uLuz);
  float dist=length(cameraPosition.xz-vPos.xz);

  // degradado Cantábrico: valles azules y oscuros, crestas turquesa
  vec3 col=mix(uAzul,uTurquesa,smoothstep(-.12,.34,vAlt));
  col=mix(col,uTinta,smoothstep(.02,.32,-vAlt)*.6);
  col=mix(col,uTurquesa,.12); // un poco más de verde mar en todo

  float dif=max(dot(n,l),0.)*.5+.62;
  col*=dif;

  // espuma solo en lo alto de las crestas, rota con ruido
  float r=snoise(vec3(vPos.xz*2.4,uTiempo*.6))*.5+.5;
  float espuma=smoothstep(.3,.42,vAlt+r*.1-.04);
  col=mix(col,vec3(.96,.99,1.),espuma*.6);

  // reflejo del cielo según el ángulo (Fresnel) y brillo del sol
  float fres=pow(1.-max(dot(n,v),0.),5.);
  col=mix(col,mix(uHorizonte,uTurquesa,.25),fres*.35);
  float esp=pow(max(dot(reflect(-l,n),v),0.),80.);
  col+=esp*.6;

  // reflejo dorado de la estrella sobre el agua
  float d=length(vPos.xz-uEstrella.xz);
  col+=uAmarillo*exp(-d*d*.5)*(.18+esp*.8)*smoothstep(.0,.25,vAlt+.2);

  // a lo lejos se funde con el cielo de la página
  float niebla=smoothstep(12.,38.,dist);
  col=mix(col,uHorizonte,niebla*.8);
  float alfa=1.-smoothstep(28.,44.,dist);
  gl_FragColor=vec4(col,alfa);
  #include <colorspace_fragment>
}`;

// ---------- Partículas: gotas de espuma y destellos ----------
const PUNTOS_VERTEX = /* glsl */ `
uniform float uTiempo;
uniform float uPixel;
attribute float aSemilla;
varying float vBrillo;
void main(){
  vec3 p=position;
  float t=uTiempo*.25+aSemilla*10.;
  p.y=mod(p.y+uTiempo*.12*(0.4+aSemilla),3.2);
  p.x+=sin(t)*.25;
  p.z+=cos(t*.8)*.25;
  vec4 mv=modelViewMatrix*vec4(p,1.);
  gl_Position=projectionMatrix*mv;
  gl_PointSize=(2.2+aSemilla*2.5)*uPixel*(6./-mv.z);
  vBrillo=sin(p.y/3.2*3.1416);
}`;
const PUNTOS_FRAGMENT = /* glsl */ `
uniform vec3 uColor;
varying float vBrillo;
void main(){
  float d=length(gl_PointCoord-.5);
  float a=smoothstep(.5,.1,d)*vBrillo*.55;
  if(a<.01) discard;
  gl_FragColor=vec4(uColor,a);
}`;

// ---------- Entorno para el metal: cielo claro, horizonte blanco y un sol cálido ----------
function crearEntorno(renderer) {
    const escena = new THREE.Scene();
    const cielo = new THREE.Mesh(
        new THREE.SphereGeometry(10, 32, 16),
        new THREE.ShaderMaterial({
            side: THREE.BackSide,
            uniforms: {},
            vertexShader: "varying vec3 vDir; void main(){ vDir=normalize(position); gl_Position=projectionMatrix*modelViewMatrix*vec4(position,1.); }",
            fragmentShader: `varying vec3 vDir;
            void main(){
              float y=vDir.y;
              // contraste fuerte para que el metal se lea como metal: cielo, banda clara y mar oscuro
              vec3 arriba=vec3(.32,.5,.78), horiz=vec3(1.,.98,.94), abajo=vec3(.02,.09,.18);
              vec3 c=y>0.?mix(horiz,arriba,pow(y,.35)):mix(horiz,abajo,pow(-y,.25));
              float sol=pow(max(dot(vDir,normalize(vec3(.6,.55,.6))),0.),24.);
              c+=vec3(1.,.88,.55)*sol*4.;
              // dos paneles de luz laterales (como un estudio de foto)
              c+=vec3(1.)*smoothstep(.93,.97,dot(vDir,normalize(vec3(-1.,.3,.4))))*2.;
              c+=vec3(.75,.95,.95)*smoothstep(.9,.96,dot(vDir,normalize(vec3(1.,.1,-.8))))*.6;
              gl_FragColor=vec4(c,1.);
            }`,
        })
    );
    escena.add(cielo);
    const pmrem = new THREE.PMREMGenerator(renderer);
    const rt = pmrem.fromScene(escena, 0.03);
    pmrem.dispose();
    cielo.geometry.dispose();
    cielo.material.dispose();
    return rt;
}

// ---------- Estrella: SVG oficial vectorizado -> forma -> extrusión con bisel ----------
function crearEstrella(datosSvg, movil) {
    const svg = new SVGLoader().parse(datosSvg);
    const formas = [];
    svg.paths.forEach((p) => formas.push(...p.toShapes()));
    const geo = new THREE.ExtrudeGeometry(formas, {
        depth: 34,
        bevelEnabled: true,
        bevelThickness: 9,
        bevelSize: 5,
        bevelOffset: -3,
        bevelSegments: movil ? 3 : 6,
        curveSegments: movil ? 6 : 12,
    });
    geo.computeBoundingBox();
    const caja = geo.boundingBox;
    const centro = caja.getCenter(new THREE.Vector3());
    geo.translate(-centro.x, -centro.y, -centro.z);
    const alto = caja.max.y - caja.min.y;
    const escala = 2.3 / alto;
    geo.scale(escala, escala, escala);
    geo.computeVertexNormals();

    const material = new THREE.MeshStandardMaterial({
        color: COLORES.amarillo,
        metalness: 1,
        roughness: 0.24,
        emissive: new THREE.Color("#4a3000"),
        emissiveIntensity: 0.25,
        envMapIntensity: 1.1,
    });
    const malla = new THREE.Mesh(geo, material);
    // el eje Y del SVG va hacia abajo: se da la vuelta girando (no escalando, para no invertir caras)
    malla.rotation.x = Math.PI;
    const grupo = new THREE.Group();
    grupo.add(malla);
    return grupo;
}

// Encuadre según la forma de la pantalla: estrella a la derecha en horizontal,
// abajo y centrada en vertical (el texto va arriba).
function encuadre(aspecto) {
    if (aspecto >= 1.05) {
        return { fov: 34, cam: new THREE.Vector3(0, 1.05, 8.2), mira: new THREE.Vector3(0, 1.75, 0), estrella: new THREE.Vector3(Math.min(2.2, 1.15 * aspecto), 1.65, 0.2), escala: 1 };
    }
    return { fov: 46, cam: new THREE.Vector3(0, 1.0, 8.2), mira: new THREE.Vector3(0, 2.55, 0), estrella: new THREE.Vector3(0, 0.95, 0.4), escala: 0.72 };
}

export async function iniciarEscena(contenedor) {
    const movil = esMovil();
    const pixeles = Math.min(window.devicePixelRatio || 1, movil ? 1.5 : 2);

    const renderer = new THREE.WebGLRenderer({ antialias: !movil, alpha: true, powerPreference: "high-performance" });
    renderer.setPixelRatio(pixeles);
    renderer.setClearColor(0x000000, 0);
    // Neutral (no ACES): ACES vuelve lila el azul y apaga el amarillo de la estrella
    renderer.toneMapping = THREE.NeutralToneMapping;
    renderer.toneMappingExposure = 1.0;
    renderer.domElement.setAttribute("aria-hidden", "true");
    contenedor.appendChild(renderer.domElement);

    const escena = new THREE.Scene();
    const camara = new THREE.PerspectiveCamera(34, 1, 0.1, 80);
    const entorno = crearEntorno(renderer);
    escena.environment = entorno.texture;

    // luces suaves: cielo/mar, sol cálido y un contraluz turquesa
    escena.add(new THREE.HemisphereLight(0xdfeefa, 0x1f5faf, 0.9));
    const sol = new THREE.DirectionalLight(0xfff1cc, 2.2);
    sol.position.set(4, 6, 5);
    escena.add(sol);
    const contra = new THREE.DirectionalLight(0x12b5a5, 0.7);
    contra.position.set(-5, 2, -4);
    escena.add(contra);

    // mar
    const segmentos = movil ? 110 : 220;
    const marGeo = new THREE.PlaneGeometry(90, 70, segmentos, segmentos);
    marGeo.rotateX(-Math.PI / 2);
    marGeo.translate(0, 0, -22);
    const marMat = new THREE.ShaderMaterial({
        vertexShader: MAR_VERTEX,
        fragmentShader: MAR_FRAGMENT,
        transparent: true,
        uniforms: {
            uTiempo: { value: 0 },
            uAzul: { value: COLORES.azul },
            uTurquesa: { value: COLORES.turquesa },
            uTinta: { value: COLORES.tinta },
            uHorizonte: { value: COLORES.horizonte },
            uAmarillo: { value: COLORES.amarillo },
            uEstrella: { value: new THREE.Vector3() },
            uLuz: { value: new THREE.Vector3(0.4, 0.8, 0.3) },
        },
    });
    const mar = new THREE.Mesh(marGeo, marMat);
    escena.add(mar);

    // estrella
    const datosSvg = await fetch("img/estrella-lasalle.svg").then((r) => {
        if (!r.ok) throw new Error("No se encuentra img/estrella-lasalle.svg");
        return r.text();
    });
    const estrella = crearEstrella(datosSvg, movil);
    escena.add(estrella);

    // partículas
    const N = movil ? 70 : 160;
    const pos = new Float32Array(N * 3);
    const semilla = new Float32Array(N);
    for (let i = 0; i < N; i++) {
        pos[i * 3] = (Math.random() - 0.5) * 12;
        pos[i * 3 + 1] = Math.random() * 3.2;
        pos[i * 3 + 2] = (Math.random() - 0.5) * 6 - 1;
        semilla[i] = Math.random();
    }
    const puntosGeo = new THREE.BufferGeometry();
    puntosGeo.setAttribute("position", new THREE.BufferAttribute(pos, 3));
    puntosGeo.setAttribute("aSemilla", new THREE.BufferAttribute(semilla, 1));
    const puntosMat = new THREE.ShaderMaterial({
        vertexShader: PUNTOS_VERTEX,
        fragmentShader: PUNTOS_FRAGMENT,
        transparent: true,
        depthWrite: false,
        uniforms: { uTiempo: { value: 0 }, uPixel: { value: pixeles }, uColor: { value: new THREE.Color("#fff6cf") } },
    });
    const puntos = new THREE.Points(puntosGeo, puntosMat);
    escena.add(puntos);

    // ---------- tamaño y encuadre ----------
    let cuadro = encuadre(1.6);
    function ajustar() {
        const w = contenedor.clientWidth || 1;
        const h = contenedor.clientHeight || 1;
        renderer.setSize(w, h, false);
        camara.aspect = w / h;
        cuadro = encuadre(camara.aspect);
        camara.fov = cuadro.fov;
        camara.updateProjectionMatrix();
        estrella.scale.setScalar(cuadro.escala);
    }
    ajustar();
    const ro = new ResizeObserver(ajustar);
    ro.observe(contenedor);

    // ---------- ratón y scroll ----------
    const raton = { x: 0, y: 0 };
    const suave = { x: 0, y: 0, scroll: 0 };
    const alMover = (e) => {
        raton.x = (e.clientX / window.innerWidth) * 2 - 1;
        raton.y = (e.clientY / window.innerHeight) * 2 - 1;
    };
    window.addEventListener("pointermove", alMover, { passive: true });
    const progresoScroll = () => Math.min(1, Math.max(0, window.scrollY / Math.max(1, contenedor.offsetHeight)));

    // ---------- bucle ----------
    let tiempo = 0;
    let anterior = performance.now();
    const medidor = { fps: 0, cuadros: 0, desde: performance.now() };
    const objetivoCam = new THREE.Vector3();
    const objetivoMira = new THREE.Vector3();
    let primero = true;

    function cuadroAnimacion(ahora) {
        const dt = Math.min(0.05, (ahora - anterior) / 1000); // sin saltos al volver de una pausa
        anterior = ahora;
        tiempo += dt;
        const k = 1 - Math.pow(0.001, dt); // suavizado independiente de los fps

        suave.x += (raton.x - suave.x) * k * 0.6;
        suave.y += (raton.y - suave.y) * k * 0.6;
        suave.scroll += (progresoScroll() - suave.scroll) * k;
        const s = suave.scroll;

        // estrella: flota, mira al ratón, gira y sube con el scroll
        const base = cuadro.estrella;
        estrella.position.set(base.x, base.y + Math.sin(tiempo * 1.1) * 0.09 + s * 1.3, base.z);
        estrella.rotation.y = Math.sin(tiempo * 0.45) * 0.22 + suave.x * 0.55 + s * Math.PI * 1.25;
        estrella.rotation.x = suave.y * 0.3 + Math.sin(tiempo * 0.7) * 0.05;
        estrella.rotation.z = Math.sin(tiempo * 0.9) * 0.04;

        // cámara: paralaje con el ratón y se aleja con el scroll
        objetivoCam.copy(cuadro.cam).add({ x: suave.x * 0.55, y: -suave.y * 0.25 + s * 0.9, z: s * 3.2 });
        camara.position.copy(objetivoCam);
        objetivoMira.copy(cuadro.mira).add({ x: suave.x * 0.15, y: s * 0.5, z: 0 });
        camara.lookAt(objetivoMira);

        marMat.uniforms.uTiempo.value = tiempo;
        marMat.uniforms.uEstrella.value.copy(estrella.position);
        puntosMat.uniforms.uTiempo.value = tiempo;
        puntos.position.x = base.x * 0.6;

        renderer.render(escena, camara);

        if (primero) {
            primero = false;
            contenedor.classList.add("escena-lista");
        }
        medidor.cuadros++;
        if (ahora - medidor.desde >= 1000) {
            medidor.fps = Math.round((medidor.cuadros * 1000) / (ahora - medidor.desde));
            medidor.cuadros = 0;
            medidor.desde = ahora;
        }
    }

    // ---------- pausa: fuera de pantalla o pestaña oculta ----------
    let visible = true;
    let enMarcha = false;
    function actualizarMarcha() {
        const debe = visible && !document.hidden;
        if (debe === enMarcha) return;
        enMarcha = debe;
        if (debe) {
            anterior = performance.now();
            medidor.desde = anterior;
            medidor.cuadros = 0;
            renderer.setAnimationLoop(cuadroAnimacion);
        } else {
            renderer.setAnimationLoop(null);
        }
    }
    const io = new IntersectionObserver((entradas) => {
        visible = entradas[0].isIntersecting;
        actualizarMarcha();
    });
    io.observe(contenedor);
    document.addEventListener("visibilitychange", actualizarMarcha);
    actualizarMarcha();

    // ---------- limpieza ----------
    function liberar() {
        renderer.setAnimationLoop(null);
        io.disconnect();
        ro.disconnect();
        document.removeEventListener("visibilitychange", actualizarMarcha);
        window.removeEventListener("pointermove", alMover);
        escena.traverse((o) => {
            o.geometry?.dispose();
            if (o.material) [].concat(o.material).forEach((m) => m.dispose());
        });
        entorno.dispose();
        renderer.dispose();
        renderer.domElement.remove();
        contenedor.classList.remove("escena-lista");
    }
    window.addEventListener("pagehide", (e) => {
        if (e.persisted) {
            // va a la caché de «Atrás»: solo se pausa
            visible = false;
            actualizarMarcha();
        } else {
            liberar();
        }
    });
    window.addEventListener("pageshow", (e) => {
        if (e.persisted) {
            visible = true;
            actualizarMarcha();
        }
    });

    // para las pruebas (fps y captura de la imagen fija)
    window.__escena = {
        get fps() { return medidor.fps; },
        get enMarcha() { return enMarcha; },
        captura(tipo = "image/png") {
            renderer.render(escena, camara);
            return renderer.domElement.toDataURL(tipo);
        },
        liberar,
    };
}
