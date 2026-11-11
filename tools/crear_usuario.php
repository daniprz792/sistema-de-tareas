<?php
/**
 * Crea un usuario desde la consola (la contraseña se guarda con hash).
 * Uso:
 *   php tools/crear_usuario.php "Nombre" correo@empresa.com "Clave" [admin|usuario]
 */
if (PHP_SAPI !== 'cli') exit;

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Models\Usuario;

[, $nombre, $email, $clave, $rol] = $argv + [null, null, null, null, 'usuario'];

if (!$nombre || !$email || !$clave) {
    fwrite(STDERR, "Uso: php tools/crear_usuario.php \"Nombre\" correo@empresa.com \"Clave\" [admin|usuario]\n");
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
if (!in_array($rol, ['admin', 'usuario'], true)) {
    fwrite(STDERR, "Rol inválido. Usa admin o usuario.\n");
    exit(1);
}

try {
    $id = Usuario::crear($nombre, $email, $clave, $rol);
    echo "Usuario creado (id {$id}, rol {$rol}).\n";
} catch (PDOException $e) {
    fwrite(STDERR, "No se pudo crear: " . $e->getMessage() . "\n");
    exit(1);
}
