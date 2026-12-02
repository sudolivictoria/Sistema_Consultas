<?php
/*
 * LAYOUT PÚBLICO - cierre: cierra lo abierto en publico_inicio.php
 * y carga los scripts. Requiere $script (archivo de js/ de la página).
 */
?>
    </main>

    <!--jQuery + DataTables + tabla.js + script de la página-->
    <?= scripts_tablas('../', $script) ?>
</body>

</html>
