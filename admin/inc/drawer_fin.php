<?php
/*
 * DRAWER - cierre: botones Cancelar/Guardar y fin del <form>.
 * $textoBoton (opcional) reemplaza el texto "Guardar".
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
