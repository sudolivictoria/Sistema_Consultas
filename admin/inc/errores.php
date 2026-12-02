<?php
/*
 * Lista de errores de validación del formulario.
 * Se muestra solo si la página llenó $errores.
 */
if (!empty($errores)): ?>
    <div class="errores" role="alert">
        <strong>Revise lo siguiente:</strong>
        <ul>
            <?php foreach ($errores as $error): ?>
                <li><?= e($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>
