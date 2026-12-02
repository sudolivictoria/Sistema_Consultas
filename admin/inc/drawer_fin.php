<?php
/*
 * PANEL LATERAL (drawer) - parte de abajo: botones Cancelar y Guardar, y cierre del formulario.
 * Si la página define $textoBoton, el botón usa ese texto en vez de "Guardar".
 */
?>
            </div>
            <div class="drawer-pie">
                <a href="index.php" class="btn btn-fantasma">Cancelar</a>
                <button type="submit" class="btn btn-primario"><?= e($textoBoton ?? 'Guardar') ?></button>
            </div>
        </form>
    </div>
</div>
