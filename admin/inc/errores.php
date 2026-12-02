<?php
/*
 * Errores de validación del formulario.
 * Solo se renderiza si $errores no está vacío.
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
