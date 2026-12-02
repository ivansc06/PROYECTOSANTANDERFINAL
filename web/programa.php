<?php
$tituloPagina = "Programa";
require "header.php";

$programaDia = "Día 1. Todas las horas en horario peninsular.";

$programa = [
    ["hora" => "10:00", "titulo" => "Bienvenida y conferencia inaugural", "icono" => '<i class="ti ti-microphone"></i>',   "descripcion" => "Arrancamos con la charla de apertura."],
    ["hora" => "11:15", "titulo" => "Mesa redonda: innovación",           "icono" => '<i class="ti ti-users"></i>',        "descripcion" => "Ideas y debate con invitados."],
    ["hora" => "13:00", "titulo" => "Demostración de proyectos",          "icono" => '<i class="ti ti-presentation"></i>', "descripcion" => "Los equipos enseñan lo suyo."],
    ["hora" => "14:30", "titulo" => "Sesión de networking",               "icono" => '<i class="ti ti-network"></i>',      "descripcion" => "Conoce a empresas y compañeros."],
    ["hora" => "16:00", "titulo" => "Taller de habilidades",              "icono" => '<i class="ti ti-tools"></i>',        "descripcion" => "Práctica en directo."],
    ["hora" => "17:30", "titulo" => "Clausura y premios",                 "icono" => '<i class="ti ti-trophy"></i>',       "descripcion" => "Cierre y entrega de premios."],
];
?>

      <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/@tabler/icons-webfont@latest/dist/tabler-icons.min.css">

      <section class="seccion">
        <div class="container">
            <h2 class="titulo-seccion">Programa de la feria</h2>
            <p class="subtitulo-seccion"><?php echo htmlspecialchars($programaDia); ?></p>

            <div class="programa-v">
                <?php for ($i = 0; $i < count($programa); $i++) {
                    $p = $programa[$i]; ?>
                <div class="pv-fila">
                    <div class="pv-hora"><?php echo htmlspecialchars($p["hora"]); ?></div>
                    <div class="pv-punto"><?php echo $i + 1; ?></div>
                    <div class="pv-card">
                        <span class="pv-ico"><?php echo $p["icono"] ?? '<i class="ti ti-pin"></i>'; ?></span>
                        <div>
                            <p class="pv-t"><?php echo htmlspecialchars($p["titulo"]); ?></p>
                            <?php if (!empty($p["descripcion"])) { ?>
                                <p class="pv-d"><?php echo htmlspecialchars($p["descripcion"]); ?></p>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <?php } ?>
            </div>
        </div>
      </section>

<?php require "footer.php"; ?>
    </body>
</html>