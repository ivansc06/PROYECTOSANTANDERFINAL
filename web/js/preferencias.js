// Preferencias del usuario y del aparato que usan todos los módulos.

const consulta = (q) => window.matchMedia(q);

// «Reducir movimiento» del sistema: sin animaciones, sin scroll suave, sin 3D.
export const menosMovimiento = () => consulta("(prefers-reduced-motion: reduce)").matches;

// Ratón o trackpad (no pantalla táctil).
export const punteroFino = () => consulta("(pointer: fine) and (hover: hover)").matches;

// Pantalla estrecha: escena 3D más ligera.
export const esMovil = () => consulta("(max-width: 767px)").matches;

// ¿Se puede usar WebGL2? Se crea un canvas de prueba y se libera enseguida.
export function hayWebGL() {
    if (new URLSearchParams(location.search).has("sin-webgl")) return false; // para probar la alternativa
    try {
        const c = document.createElement("canvas");
        const gl = c.getContext("webgl2");
        if (!gl) return false;
        gl.getExtension("WEBGL_lose_context")?.loseContext();
        return true;
    } catch {
        return false;
    }
}
