<?php
/**
 * crear_usuarios_demo.php — Crea una cuenta de demostración por cada rol interno.
 *
 * Uso: DEMO_PASSWORD='una-clave-larga' php scripts/crear_usuarios_demo.php
 *
 * La contraseña se toma del entorno: nunca se escribe en el repositorio.
 * La cuenta de funcionario se vincula a un funcionario ya sincronizado desde Core,
 * así que antes hay que ejecutar scripts/sync_core.php.
 * Se puede repetir: no duplica cuentas ni cambia contraseñas existentes.
 */

require_once __DIR__ . '/../config/database.php';

$password = getenv('DEMO_PASSWORD') ?: '';
if (strlen($password) < 10) {
    echo "ERROR: defina DEMO_PASSWORD con al menos 10 caracteres.\n";
    exit(1);
}

try {
    $pdo  = Database::getConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $buscarUsuario = $pdo->prepare("SELECT id_usuario FROM usuarios WHERE email = :email");
    $crearUsuario  = $pdo->prepare("
        INSERT INTO usuarios (email, password_hash, rol, activo)
        VALUES (:email, :hash, :rol, true)
        RETURNING id_usuario
    ");
    $crearPersonal = $pdo->prepare("
        INSERT INTO personal
            (nombres, apellidos, tipo_identificacion, numero_identificacion, email, cargo, usuario_id)
        VALUES (:nombres, 'Demostración', 'CC', :numero, :email, :cargo, :usuario)
    ");

    $internos = [
        // email                     rol              nombres          identificación ficticia
        ['superadmin@example.com', 'Superadmin',    'Superadmin',    '9800000001'],
        ['admin@example.com',      'Administrador', 'Administrador', '9800000002'],
        ['recepcion@example.com',  'Recepcionista', 'Recepción',     '9800000003'],
    ];

    foreach ($internos as [$email, $rol, $nombres, $numero]) {
        $buscarUsuario->execute([':email' => $email]);
        if ($buscarUsuario->fetchColumn()) {
            echo "Ya existe: $email\n";
            continue;
        }

        $pdo->beginTransaction();
        $crearUsuario->execute([':email' => $email, ':hash' => $hash, ':rol' => $rol]);
        $crearPersonal->execute([
            ':nombres' => $nombres,
            ':numero'  => $numero,
            ':email'   => $email,
            ':cargo'   => $rol,
            ':usuario' => (int)$crearUsuario->fetchColumn(),
        ]);
        $pdo->commit();
        echo "Creado: $email ($rol)\n";
    }

    $email = 'funcionario@example.com';
    $buscarUsuario->execute([':email' => $email]);

    if ($buscarUsuario->fetchColumn()) {
        echo "Ya existe: $email\n";
        exit(0);
    }

    $funcionario = $pdo->query("
        SELECT f.id_funcionario, f.nombres, f.apellidos
        FROM funcionarios_cache f
        JOIN funcionario_dependencia fd ON fd.funcionario_id = f.id_funcionario
        WHERE f.activo = true AND f.usuario_id IS NULL
        ORDER BY f.id_funcionario
        LIMIT 1
    ")->fetch();

    if (!$funcionario) {
        echo "No hay funcionarios sincronizados: ejecute scripts/sync_core.php y repita.\n";
        exit(1);
    }

    $pdo->beginTransaction();
    $crearUsuario->execute([':email' => $email, ':hash' => $hash, ':rol' => 'Funcionario']);
    $pdo->prepare("UPDATE funcionarios_cache SET usuario_id = :uid WHERE id_funcionario = :id")
        ->execute([':uid' => (int)$crearUsuario->fetchColumn(), ':id' => $funcionario['id_funcionario']]);
    $pdo->commit();
    echo "Creado: $email (Funcionario: {$funcionario['nombres']} {$funcionario['apellidos']})\n";

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    error_log('crear_usuarios_demo.php ERROR: ' . $e->getMessage());
    echo "ERROR: " . $e->getMessage() . "\n";
    exit(1);
}
