<?php
/** Verifica la conexión a la BD:  php tools/probar_db.php */
if (PHP_SAPI !== 'cli') exit;

require dirname(__DIR__) . '/src/bootstrap.php';

try {
    $n = App\Database::pdo()->query('SELECT COUNT(*) FROM usuarios')->fetchColumn();
    echo "Conexión OK. Usuarios en la BD: {$n}\n";
} catch (Throwable $e) {
    echo "Error de conexión: " . $e->getMessage() . "\n";
    exit(1);
}
