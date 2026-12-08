<?php
/**
 * instalar_bd.php — Crea las tablas de esquema.sql en una base de datos vacía.
 * Si la base ya está instalada no hace nada.
 *
 * Uso: php scripts/instalar_bd.php
 */

require_once __DIR__ . '/../config/database.php';

try {
    $pdo = Database::getConnection();

    if ($pdo->query("SELECT to_regclass('public.usuarios')")->fetchColumn() !== null) {
        echo "La base de datos ya está instalada. No se hizo ningún cambio.\n";
        exit(0);
    }

    $esquema = file_get_contents(__DIR__ . '/../esquema.sql');

    // Todo o nada: si una sentencia falla no queda una base a medias
    $pdo->beginTransaction();
    $pdo->exec($esquema);
    $pdo->commit();

    echo "Base de datos instalada.\n";
} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('instalar_bd.php ERROR: ' . $e->getMessage());
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
