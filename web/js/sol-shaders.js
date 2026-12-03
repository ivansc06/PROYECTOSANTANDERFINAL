// Shaders GLSL propios del «viaje por el sol» (programa.php).
// - SOL: superficie de plasma procedural (flujo, granulación, manchas, fáculas y llamaradas).
// - CORONA: halo con rayos que late cada 3000 ms (billboard detrás del sol).
// - ERUPCION: arcos de plasma (protuberancias) que parpadean.
// - RUTA: la línea roja/coral del viaje, con pulsos que avanzan y el tramo recorrido en amarillo.
// - ESTRELLAS y FONDO: cielo con dos capas de estrellas (paralaje) y nebulosa azul Cantábrico.

// Ruido simplex 3D (Ashima Arts / Stefan Gustavson, licencia MIT). El mismo que la portada.
export const RUIDO = /* glsl */ `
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

// ---------- superficie del sol ----------
export const SOL_VERTEX = /* glsl */ `
varying vec3 vObj;
varying vec3 vNormalW;
varying vec3 vPosW;
void main(){
  vObj = position;
  vec4 w = modelMatrix * vec4(position, 1.);
  vPosW = w.xyz;
  vNormalW = normalize(mat3(modelMatrix) * normal);
  gl_Position = projectionMatrix * viewMatrix * w;
}`;

// OCTAVAS se define desde JS (4 en escritorio, 3 en el móvil)
export const SOL_FRAGMENT = /* glsl */ `
uniform float uTiempo;
uniform float uCerca;      // 0 = desde el espacio, 1 = pegado a la superficie (más detalle fino)
uniform float uExposicion; // baja un poco el brillo de cerca para que se lean el robot y la ruta
varying vec3 vObj;
varying vec3 vNormalW;
varying vec3 vPosW;
${RUIDO}
float fbm(vec3 p){
  float a = .5, s = 0.;
  for (int i = 0; i < OCTAVAS; i++) { s += a * snoise(p); p = p * 2.03 + 17.1; a *= .5; }
  return s;
}
void main(){
  vec3 p = normalize(vObj);
  float t = uTiempo;
  // corrientes lentas de plasma
  float flujo = fbm(p * 2.6 + vec3(0., t * .025, t * .012));
  // granulación: celdas brillantes con bordes oscuros (ruido «ridged»)
  float g1 = 1. - abs(snoise(p * 34. + flujo * 1.6 + vec3(t * .11, 0., -t * .07)));
  float g2 = 1. - abs(snoise(p * 92. + vec3(-t * .19, t * .14, 0.)));
  float gran = pow(g1, 2.4) * .7 + pow(g2, 2.) * .3 * uCerca;
  // manchas solares (umbra y penumbra) que se desplazan muy despacio
  float m = snoise(p * 2.1 + vec3(4.1, 0., t * .008));
  float umbra = smoothstep(.72, .84, m);
  float penumbra = smoothstep(.58, .74, m);
  // fáculas y llamaradas
  float fac = smoothstep(.5, .92, snoise(p * 6.5 + vec3(0., t * .05, 1.7)));
  float lla = pow(max(0., snoise(p * 3.4 + vec3(t * .07, 2.3, 0.))), 7.) * (.65 + .35 * sin(t * 1.7));
  float calor = .5 + .32 * flujo + .34 * gran + .22 * fac;
  // de cerca las manchas se suavizan (si no, se ven como borrones)
  calor *= 1. - (.5 * penumbra + .38 * umbra) * (1. - .65 * uCerca);
  // oscurecimiento hacia el borde (como el sol de verdad)
  vec3 V = normalize(cameraPosition - vPosW);
  float mu = clamp(dot(normalize(vNormalW), V), 0., 1.);
  calor *= .42 + .58 * pow(mu, .5);
  calor *= uExposicion;
  // paleta: rojo profundo → coral #ff6b4a → naranja → amarillo #ffd100 → crema
  vec3 rojo = vec3(.5, .07, .04);
  vec3 coral = vec3(1., .42, .29);
  vec3 naranja = vec3(1., .58, .1);
  vec3 amarillo = vec3(1., .82, 0.);
  vec3 crema = vec3(1., .95, .74);
  vec3 c = mix(rojo, coral, smoothstep(.08, .36, calor));
  c = mix(c, naranja, smoothstep(.32, .56, calor));
  c = mix(c, amarillo, smoothstep(.52, .8, calor));
  c = mix(c, crema, smoothstep(.84, 1.08, calor));
  c += vec3(1., .86, .55) * lla * .9;
  // cerco coral en el limbo
  c = mix(c, coral * .95, pow(1. - mu, 3.) * .55);
  gl_FragColor = vec4(c, 1.);
}`;

// ---------- corona (plano que mira a la cámara, centrado en el sol) ----------
export const CORONA_VERTEX = /* glsl */ `
varying vec2 vUv;
void main(){ vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.); }`;

export const CORONA_FRAGMENT = /* glsl */ `
uniform float uTiempo;
uniform float uLimbo;   // radio aparente del borde del sol en el plano (en radios solares)
uniform float uEscala;  // tamaño del plano (en radios solares)
uniform float uHalo;    // late de .8 a 1 cada 3000 ms
varying vec2 vUv;
${RUIDO}
void main(){
  vec2 p = (vUv - .5) * uEscala;
  float r = length(p);
  float a = atan(p.y, p.x);
  float d = max(r - uLimbo, 0.);
  float brillo = exp(-d * 2.6) * .55 + exp(-d * 11.) * .9;
  float rayos = snoise(vec3(cos(a) * 3., sin(a) * 3., uTiempo * .12 - d * 1.4)) * .5 + .5;
  rayos = pow(rayos, 2.5) * exp(-d * 1.6);
  float borde = smoothstep(uEscala * .5, uEscala * .36, r);
  float alfa = (brillo + rayos * .65) * uHalo * borde * smoothstep(uLimbo - .03, uLimbo + .02, r);
  vec3 col = mix(vec3(1., .42, .29), vec3(1., .84, .2), exp(-d * 5.));
  gl_FragColor = vec4(col * alfa, alfa);
}`;

// ---------- erupciones (arcos de plasma) ----------
export const ERUPCION_VERTEX = /* glsl */ `
varying vec2 vUv;
varying vec3 vNormalW;
varying vec3 vPosW;
void main(){
  vUv = uv;
  vec4 w = modelMatrix * vec4(position, 1.);
  vPosW = w.xyz;
  vNormalW = normalize(mat3(modelMatrix) * normal);
  gl_Position = projectionMatrix * viewMatrix * w;
}`;

export const ERUPCION_FRAGMENT = /* glsl */ `
uniform float uTiempo;
uniform float uFase;
varying vec2 vUv;
varying vec3 vNormalW;
varying vec3 vPosW;
${RUIDO}
void main(){
  vec3 V = normalize(cameraPosition - vPosW);
  float fres = pow(1. - abs(dot(normalize(vNormalW), V)), 1.4);
  float hilos = snoise(vec3(vUv.x * 9. - uTiempo * .6, vUv.y * 3., uFase)) * .5 + .5;
  float vida = .55 + .45 * sin(uTiempo * .9 + uFase * 6.28);
  float puntas = smoothstep(0., .12, vUv.x) * smoothstep(1., .88, vUv.x);
  float alfa = (.3 + .7 * hilos) * (.45 + .55 * fres) * vida * puntas * .75;
  vec3 col = mix(vec3(1., .22, .08), vec3(1., .55, .12), hilos * hilos);
  gl_FragColor = vec4(col * alfa, alfa);
}`;

// ---------- ruta (tubo a lo largo del recorrido) ----------
export const RUTA_VERTEX = /* glsl */ `
varying vec2 vUv;
void main(){ vUv = uv; gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.); }`;

export const RUTA_FRAGMENT = /* glsl */ `
uniform float uTiempo;
uniform float uHecho;  // fracción de la ruta ya recorrida (0..1)
uniform float uLargo;  // largo total en radios solares
uniform float uMover;  // 0 = pulsos quietos (reducir movimiento)
varying vec2 vUv;
void main(){
  float s = vUv.x;
  float pulso = pow(max(0., sin(s * uLargo * 22. - uTiempo * 3.2 * uMover)), 10.);
  vec3 coral = vec3(1., .25, .16);
  vec3 hecho = vec3(1., .82, 0.);
  vec3 c = mix(coral, hecho, step(s, uHecho));
  c = mix(c, vec3(1., .97, .9), pulso * .85);
  gl_FragColor = vec4(c, 1.);
}`;

// ---------- estrellas ----------
export const ESTRELLAS_VERTEX = /* glsl */ `
attribute float aTam;
attribute float aSemilla;
uniform float uTiempo;
uniform float uPixel;
varying float vBrillo;
varying float vSemilla;
void main(){
  vSemilla = aSemilla;
  vBrillo = .55 + .45 * sin(uTiempo * (.6 + aSemilla * 1.8) + aSemilla * 40.);
  gl_PointSize = aTam * uPixel;
  gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.);
}`;

export const ESTRELLAS_FRAGMENT = /* glsl */ `
varying float vBrillo;
varying float vSemilla;
void main(){
  vec2 c = gl_PointCoord - .5;
  float d = length(c);
  float a = smoothstep(.5, 0., d);
  a = a * a * vBrillo;
  vec3 col = vSemilla < .2 ? vec3(.62, .82, 1.) : (vSemilla > .9 ? vec3(1., .9, .6) : vec3(1.));
  gl_FragColor = vec4(col * a, a);
}`;

// ---------- fondo: espacio con nebulosa azul Cantábrico ----------
export const FONDO_VERTEX = /* glsl */ `
varying vec3 vDir;
void main(){ vDir = normalize(position); gl_Position = projectionMatrix * modelViewMatrix * vec4(position, 1.); }`;

export const FONDO_FRAGMENT = /* glsl */ `
varying vec3 vDir;
${RUIDO}
void main(){
  vec3 d = normalize(vDir);
  float n1 = snoise(d * 1.6) * .5 + .5;
  float n2 = snoise(d * 3.7 + 5.) * .5 + .5;
  vec3 fondo = vec3(.016, .04, .075);
  vec3 azul = vec3(.12, .37, .69);   // #1f5faf
  vec3 turq = vec3(.07, .71, .65);   // #12b5a5
  vec3 c = fondo;
  c += azul * pow(n1, 3.) * .32;
  c += turq * pow(n2 * n1, 4.) * .2;
  gl_FragColor = vec4(c, 1.);
}`;
