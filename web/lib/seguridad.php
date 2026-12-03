<?php
// Cabeceras de seguridad básicas. Lo incluye header.php, así que valen para todas las páginas.
// Tiene que ejecutarse antes de imprimir nada (si ya se ha enviado algo, no hace nada).
//
// CSP: qué se relaja y por qué
// - script-src 'unsafe-inline': header.php tiene un <script type="importmap"> y un script
//   inline de animación, e index.php, programa.php, empresas.php y concursos.php tienen <script>
//   inline. Con hashes o nonces habría que tocar todas esas páginas (y el 3D, que no es nuestro).
//   No se permite 'unsafe-eval' ni scripts de otros dominios: un XSS no puede cargar código de fuera.
// - style-src 'unsafe-inline': hay atributos style="" (avatares del pie) y GSAP anima con estilos inline.
// - img-src data: blob: → Bootstrap usa iconos SVG en data:, y three.js puede crear texturas con blob:.
// - media-src blob: → audio del asistente.
// Todo lo demás solo desde nuestro propio servidor ('self'); nada de iframes de fuera.

if (!headers_sent()) {
    header("X-Content-Type-Options: nosniff");
    header("Referrer-Policy: strict-origin-when-cross-origin");
    header("X-Frame-Options: SAMEORIGIN");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()");
    header("Content-Security-Policy: "
        . "default-src 'self'; "
        . "script-src 'self' 'unsafe-inline'; "
        . "style-src 'self' 'unsafe-inline'; "
        . "img-src 'self' data: blob:; "
        . "media-src 'self' blob:; "
        . "font-src 'self' data:; "
        . "connect-src 'self'; "
        . "worker-src 'self' blob:; "
        . "object-src 'none'; "
        . "base-uri 'self'; "
        . "form-action 'self'; "
        . "frame-ancestors 'self'");
}
