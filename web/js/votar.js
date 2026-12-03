/* Página de votación (votar.php): resumen que se actualiza al elegir, botón «Enviar mis votos» desactivado hasta
   tener las 3 elecciones y ventana de confirmación (<dialog>). Sin JavaScript (o sin <dialog>), el formulario se
   envía tal cual y el servidor enseña la página de confirmación equivalente. Sin librerías. */
(function () {
    "use strict";
    var formulario = document.querySelector("[data-voto-form]");
    if (!formulario) return;

    var premios = formulario.querySelectorAll("[data-premio]");
    var boton = formulario.querySelector("[data-voto-enviar]");
    var estado = formulario.querySelector("[data-voto-estado]");
    var dialogo = document.querySelector("[data-voto-dialogo]");
    var admiteDialogo = dialogo && typeof dialogo.showModal === "function";

    // Nombre de la empresa marcada en un premio, o null si no hay ninguna
    function eleccion(premio) {
        var marcada = premio.querySelector("input[type=radio]:checked");
        if (!marcada) return null;
        var nombre = marcada.labels && marcada.labels[0] ? marcada.labels[0].querySelector(".voto-nombre") : null;
        return nombre ? nombre.textContent : marcada.value;
    }

    function actualizar() {
        var faltan = 0;
        premios.forEach(function (premio) {
            var elegido = eleccion(premio);
            var fila = formulario.querySelector('[data-resumen="' + premio.getAttribute("data-premio") + '"]');
            if (fila) {
                fila.querySelector("strong").textContent = elegido || "Sin elegir";
                fila.classList.toggle("hecho", !!elegido);
            }
            if (!elegido) faltan++;
        });
        if (boton) boton.disabled = faltan > 0;
        if (estado) {
            estado.textContent = faltan === 0 ? "Tienes los tres votos elegidos: ya puedes enviarlos."
                : faltan === 1 ? "Te falta elegir 1 premio para poder enviar."
                : "Te faltan por elegir " + faltan + " premios para poder enviar.";
        }
        return faltan;
    }

    formulario.addEventListener("change", actualizar);
    actualizar();

    if (!admiteDialogo) return;   // sin <dialog>: envío normal y confirmación en el servidor

    var si = dialogo.querySelector("[data-dialogo-si]");
    var no = dialogo.querySelector("[data-dialogo-no]");
    var lista = dialogo.querySelector("[data-dialogo-resumen]");

    formulario.addEventListener("submit", function (evento) {
        if (actualizar() > 0) {      // por si se envía con Intro estando incompleto
            evento.preventDefault();
            return;
        }
        if (formulario.getAttribute("data-confirmado") === "1") return;
        evento.preventDefault();
        lista.textContent = "";
        premios.forEach(function (premio) {
            var li = document.createElement("li");
            li.className = "hecho";
            var categoria = document.createElement("span");
            categoria.textContent = premio.getAttribute("data-premio-nombre");
            var empresa = document.createElement("strong");
            empresa.textContent = eleccion(premio);
            li.appendChild(categoria);
            li.appendChild(document.createTextNode(" "));
            li.appendChild(empresa);
            lista.appendChild(li);
        });
        dialogo.showModal();   // el resto de la página queda inerte: el foco no se escapa; Esc cierra
    });

    // al cerrar (Esc, «Revisar» o clic fuera) el foco vuelve al botón que lo abrió
    dialogo.addEventListener("close", function () {
        if (formulario.getAttribute("data-confirmado") !== "1" && boton) boton.focus();
    });
    no.addEventListener("click", function () { dialogo.close(); });
    dialogo.addEventListener("click", function (evento) {
        if (evento.target === dialogo) dialogo.close();   // clic en el fondo oscuro
    });
    si.addEventListener("click", function () {
        si.disabled = true;   // evita el doble envío
        formulario.setAttribute("data-confirmado", "1");
        var campo = document.createElement("input");
        campo.type = "hidden";
        campo.name = "confirmado";
        campo.value = "1";
        formulario.appendChild(campo);
        dialogo.close();
        formulario.submit();
    });
})();
