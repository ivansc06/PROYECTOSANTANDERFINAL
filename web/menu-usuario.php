<?php
// Botón «Acceder» o, con sesión, menú de usuario. Lo incluye header.php dentro de la lista del navbar.
// Comportamiento (abrir, Escape, clic fuera, contraste, ayuda) en js/usuario.js; estilos en css/usuario.css.
// Sin JavaScript el botón no abre nada, así que se ofrece el enlace a «Mi cuenta» (allí también se puede cerrar sesión).
$raizWeb = $raizWeb ?? "";
if (!$sesionFeria) { ?>
                    <li class="nav-item ms-lg-2"><a class="btn btn-feria btn-feria-amarillo usuario-acceder" href="<?= $raizWeb ?>login.php">Acceder</a></li>
<?php
    return;
}
require_once __DIR__ . "/lib/consultas.php";
$usuarioNombre = $sesionFeria["nombre"] ?: $sesionFeria["email"];
$usuarioInicial = mb_strtoupper(mb_substr($usuarioNombre, 0, 1, "UTF-8"), "UTF-8");
$usuarioRol = ["visitante" => "Visitante", "empresa" => "Empresa", "admin" => "Organización"][$sesionFeria["rol"]] ?? "Cuenta";
if ($sesionFeria["rol"] === "visitante") {
    $usuarioRol .= $sesionFeria["verificado"] ? " · cuenta verificada" : " · cuenta en revisión";
    $usuarioVotos = count(votos_de_usuario((int) $sesionFeria["id"]));
    $usuarioCategorias = count(CATEGORIAS_VOTO);
}
?>
                    <li class="nav-item ms-lg-2 usuario-menu" data-usuario-menu>
                        <button type="button" class="btn btn-feria btn-feria-amarillo usuario-boton" id="usuario-boton" aria-expanded="false" aria-controls="usuario-panel" hidden>
                            <span class="usuario-inicial" aria-hidden="true"><?= h($usuarioInicial) ?></span>
                            <span>Mi cuenta</span>
                            <svg viewBox="0 0 24 24" width="16" height="16" aria-hidden="true" focusable="false"><path d="M6 9l6 6 6-6" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </button>
                        <a class="btn btn-feria btn-feria-amarillo usuario-sinjs" href="<?= $raizWeb ?>mi-cuenta.php">Mi cuenta</a>
                        <div class="usuario-panel" id="usuario-panel" hidden>
                            <p class="usuario-quien"><strong><?= h($usuarioNombre) ?></strong><span><?= h($usuarioRol) ?></span></p>
                            <ul class="usuario-lista">
                                <li><a href="<?= $raizWeb ?>mi-cuenta.php">Mi perfil</a></li>
                                <?php if ($sesionFeria["rol"] === "visitante") { ?>
                                <li><a href="<?= $raizWeb ?>votar.php#mis-votos">Mis votos <span class="usuario-chip"><?= $usuarioVotos ?> de <?= $usuarioCategorias ?></span></a></li>
                                <?php } elseif ($sesionFeria["rol"] === "empresa") { ?>
                                <li><a href="<?= $raizWeb ?>empresa/panel.php">Mi stand</a></li>
                                <?php } elseif ($sesionFeria["rol"] === "admin") { ?>
                                <li><a href="<?= $raizWeb ?>admin/index.php">Panel de organización</a></li>
                                <?php } ?>
                                <li><button type="button" data-usuario-contraste aria-pressed="false">Alto contraste</button></li>
                                <li><button type="button" data-usuario-ayuda>Obtener ayuda</button></li>
                                <li class="usuario-separa">
                                    <form method="post" action="<?= $raizWeb ?>salir.php"><?= csrf_campo() ?><input type="hidden" name="cambiar" value="1"><button type="submit">Cambiar de cuenta</button></form>
                                </li>
                                <li>
                                    <form method="post" action="<?= $raizWeb ?>salir.php"><?= csrf_campo() ?><button type="submit">Cerrar sesión</button></form>
                                </li>
                            </ul>
                        </div>
                    </li>
