<?php
/**
 * Crea un usuario desde la consola (la contraseña se guarda con hash).
 * Uso:
 *    *   php tools/crear_usuario.php "Nombre" usuario  "Clave" [admin_liga|usuario_liga|usuario_mecca]
 */
if (PHP_SAPI !== 'cli') exit;

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\Usuario;

[, $nombre, $usuario, $email, $clave, $rol] = $argv + [null, null, null, null, null, 'usuario_liga'];

if (!$nombre || !$usuario || !$email || !$clave) {
    fwrite(STDERR, "Uso: php tools/crear_usuario.php \"Nombre\" usuario correo@empresa.com \"Clave\" [admin_liga|usuario_liga|usuario_mecca]\n");
    exit(1);
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Correo inválido.\n");
    exit(1);
}
if (strlen($clave) < 8) {
    fwrite(STDERR, "La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}
if (!in_array($rol, ['admin_liga', 'usuario_mecca', 'usuario_liga'], true)) {
    fwrite(STDERR, "Rol inválido. Usa admin_liga o usuario_mecca\n");
    exit(1);
}

try {
    $id = Usuario::crear($nombre, $usuario, $email, $clave, $rol);
    echo "Usuario creado (id {$id}, rol {$rol}).\n";
} catch (PDOException $e) {
    fwrite(STDERR, "No se pudo crear: " . $e->getMessage() . "\n");
    exit(1);
}
