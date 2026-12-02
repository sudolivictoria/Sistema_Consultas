<?php
/*
 * PARTE DE ABAJO DE LAS CONSULTAS PÚBLICAS: cierra lo que abrió publico_inicio.php
 * y carga los scripts. La página define antes $script (su archivo de js/).
 */
?>
    </main>

    <!--jQuery + DataTables + configuración común de tablas + script de la página-->
    <?= scripts_tablas('../', $script) ?>
</body>

</html>
