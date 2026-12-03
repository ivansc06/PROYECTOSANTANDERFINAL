// usuario.js · menú de usuario del header, acordeón de la votación, aviso de acceso y «Ver contraseña».
// Script clásico con defer (se carga en header.php). No deja nada en window.
(function () {
    "use strict";

    var CLAVE_CONTRASTE = "feria-alto-contraste";
    var COOKIE_AVISO = "feria_aviso_voto";

    function leer(clave) {
        try { return window.localStorage.getItem(clave); } catch (e) { return null; }
    }
    function guardar(clave, valor) {
        try {
            if (valor === null) window.localStorage.removeItem(clave);
            else window.localStorage.setItem(clave, valor);
        } catch (e) { /* modo privado: la preferencia dura solo esta página */ }
    }

    /* ---------- Alto contraste (para todas las páginas, se recuerda en este navegador) ---------- */
    var raiz = document.documentElement;
    if (leer(CLAVE_CONTRASTE) === "1") raiz.classList.add("alto-contraste");

    /* ---------- Menú de usuario ---------- */
    function prepararMenu(caja) {
        var boton = caja.querySelector(".usuario-boton");
        var panel = caja.querySelector(".usuario-panel");
        var sinJs = caja.querySelector(".usuario-sinjs");
        if (!boton || !panel) return;
        boton.hidden = false;
        if (sinJs) sinJs.hidden = true;

        function abierto() { return boton.getAttribute("aria-expanded") === "true"; }
        function mostrar(si, devolverFoco) {
            boton.setAttribute("aria-expanded", si ? "true" : "false");
            panel.hidden = !si;
            caja.classList.toggle("abierto", si);
            if (si) {
                var primero = panel.querySelector("a, button");
                if (primero) primero.focus();
            } else if (devolverFoco) {
                boton.focus();
            }
        }

        boton.addEventListener("click", function () { mostrar(!abierto(), false); });
        caja.addEventListener("keydown", function (e) {
            if (e.key === "Escape" && abierto()) {
                e.preventDefault();
                e.stopPropagation();
                mostrar(false, true);
            }
        });
        // clic fuera o el foco se va a otra parte → se cierra
        document.addEventListener("click", function (e) {
            if (abierto() && !caja.contains(e.target)) mostrar(false, false);
        });
        caja.addEventListener("focusout", function (e) {
            if (abierto() && e.relatedTarget && !caja.contains(e.relatedTarget)) mostrar(false, false);
        });

        var contraste = panel.querySelector("[data-usuario-contraste]");
        if (contraste) {
            contraste.setAttribute("aria-pressed", raiz.classList.contains("alto-contraste") ? "true" : "false");
            contraste.addEventListener("click", function () {
                var activo = !raiz.classList.contains("alto-contraste");
                raiz.classList.toggle("alto-contraste", activo);
                contraste.setAttribute("aria-pressed", activo ? "true" : "false");
                guardar(CLAVE_CONTRASTE, activo ? "1" : null);
            });
        }

        var ayuda = panel.querySelector("[data-usuario-ayuda]");
        if (ayuda) {
            // el asistente pixel art (asistente.js) crea su botón «¿Te ayudo?»: se abre y se lleva el foco a su caja de texto
            var abrirAsistente = document.querySelector(".asistente-abrir");
            if (!abrirAsistente) {
                ayuda.closest("li").hidden = true;
            } else {
                ayuda.addEventListener("click", function () {
                    mostrar(false, false);
                    var panelAsistente = document.getElementById("asistente-panel");
                    if (!panelAsistente || panelAsistente.hidden) abrirAsistente.click();
                    var entrada = panelAsistente && panelAsistente.querySelector("input");
                    if (entrada) entrada.focus();
                });
            }
        }
    }

    /* ---------- Acordeón de la votación ---------- */
    function prepararAcordeon(lista) {
        lista.querySelectorAll(".voto-cat-boton").forEach(function (boton) {
            var panel = document.getElementById(boton.getAttribute("aria-controls"));
            if (!panel) return;
            boton.addEventListener("click", function () {
                var abrir = boton.getAttribute("aria-expanded") !== "true";
                boton.setAttribute("aria-expanded", abrir ? "true" : "false");
                panel.hidden = !abrir;
                if (abrir) avisarSinCuenta();
            });
        });
    }

    /* ---------- Aviso «Para votar, entra con tu cuenta» ---------- */
    var aviso = document.querySelector("[data-aviso-voto]");
    var avisoYaVisto = false;
    // al abrir un premio sin cuenta, el aviso se resalta una vez (no se repite ni se insiste)
    function avisarSinCuenta() {
        if (!aviso || aviso.hidden || avisoYaVisto) return;
        avisoYaVisto = true;
        aviso.classList.add("resaltado");
        aviso.scrollIntoView({ block: "nearest", behavior: matchMedia("(prefers-reduced-motion: reduce)").matches ? "auto" : "smooth" });
    }
    if (aviso) {
        var ocultar = aviso.querySelector("[data-aviso-ocultar]");
        var eco = document.querySelector("[data-aviso-eco]");
        if (ocultar) {
            ocultar.setAttribute("role", "button");
            ocultar.addEventListener("click", function (e) {
                e.preventDefault();
                document.cookie = COOKIE_AVISO + "=no; max-age=31536000; path=/; SameSite=Lax";
                aviso.hidden = true;
                if (eco) eco.textContent = "Hecho: no volveremos a mostrar este aviso.";
                var siguiente = document.querySelector(".voto-cat-boton");
                if (siguiente) siguiente.focus();
            });
        }
    }

    /* ---------- «Ver» contraseña ---------- */
    function prepararVerClave(boton) {
        var campo = document.getElementById(boton.getAttribute("data-ver-clave"));
        if (!campo) return;
        // botón de alternar: nombre fijo («Ver contraseña») y el estado en aria-pressed
        boton.hidden = false;
        boton.setAttribute("aria-label", "Ver contraseña");
        boton.addEventListener("click", function () {
            var ver = campo.type === "password";
            campo.type = ver ? "text" : "password";
            boton.setAttribute("aria-pressed", ver ? "true" : "false");
        });
    }

    function iniciar() {
        document.querySelectorAll("[data-usuario-menu]").forEach(prepararMenu);
        document.querySelectorAll("[data-acordeon]").forEach(prepararAcordeon);
        document.querySelectorAll("[data-ver-clave]").forEach(prepararVerClave);
    }
    // asistente.js va con defer en el footer (después de este): DOMContentLoaded llega cuando ya ha creado su botón.
    // Este script siempre se ejecuta antes de ese evento (defer en el <head>); si no, se inicia ya.
    if (document.readyState !== "complete") document.addEventListener("DOMContentLoaded", iniciar);
    else iniciar();
})();
