<?php
/**
 * Bootstrap automático de instalação/trava para Docker / Easypanel / CI.
 *
 * Comportamento seguro:
 * 1. Se DB_HOST/DB_NAME/DB_USER não estiverem configurados no ambiente -> encerra sem erro
 *    (o assistente web /install/ ficará disponível no primeiro acesso).
 * 2. Aguarda o MySQL responder (retry até 30s para containers iniciando em paralelo no Easypanel).
 * 3. Se a tabela `usuarios` já existir e tiver registros:
 *      - Garante a criação de `install.lock` (bloqueia /install/ mesmo após redeploy efêmero).
 *      - Executa `scripts/migrate.php` se AUTO_MIGRATE=true.
 * 4. Se o banco estiver vazio e ADMIN_EMAIL + ADMIN_PASS estiverem definidos no ambiente:
 *      - Importa `install/install.sql` + aplica todas as `migrations/*.sql`.
 *      - Gera `api_secret` criptográfico único (64 hex).
 *      - Cria a conta admin inicial e grava `install.lock` (zero-touch deploy!).
 * 5. Se o banco estiver vazio SEM ADMIN_EMAIL/ADMIN_PASS:
 *      - Deixa sem `install.lock` para que o primeiro acesso abra automaticamente `/install/`
 *        já com os dados de banco pré-preenchidos.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("CLI only.\n");
}

require_once __DIR__ . '/../config/env.php';

$rootPath = realpath(__DIR__ . '/..');
if ($rootPath === false) {
    fwrite(STDERR, "[auto-install] Não foi possível resolver ROOT_PATH.\n");
    exit(1);
}

$dbHost = trim((string) getenv('DB_HOST'));
$dbName = trim((string) getenv('DB_NAME'));
$dbUser = trim((string) getenv('DB_USER'));
$dbPass = getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : '';

if ($dbHost === '' || $dbName === '' || $dbUser === '') {
    echo "[auto-install] Variáveis DB_HOST/DB_NAME/DB_USER ausentes — modo assistente web (/install/).\n";
    exit(0);
}

$lockFile = $rootPath . DIRECTORY_SEPARATOR . 'install.lock';

// Aguardar MySQL ficar acessível (comum no boot paralelo do Easypanel)
$pdo = null;
$maxAttempts = 15;
for ($attempt = 1; $attempt <= $maxAttempts; $attempt++) {
    try {
        $pdo = new PDO(
            "mysql:host={$dbHost};dbname={$dbName};charset=utf8mb4",
            $dbUser,
            $dbPass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );
        break;
    } catch (PDOException $e) {
        if ($attempt === $maxAttempts) {
            fwrite(STDERR, "[auto-install] Aviso: MySQL não respondeu após {$maxAttempts} tentativas. Seguindo boot.\n");
            exit(0);
        }
        sleep(2);
    }
}

$writeLock = static function (array $migrations = []) use ($lockFile): void {
    if (file_exists($lockFile)) {
        return;
    }
    $meta = [
        'app_version' => '1.1.0',
        'installed_at' => gmdate('c'),
        'php_version' => PHP_VERSION,
        'mode' => 'auto_install',
        'migrations' => $migrations,
    ];
    @file_put_contents($lockFile, json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");
};

// Verificar se o banco já está instalado (tabela usuarios existente com >= 1 usuário)
$alreadyInstalled = false;
try {
    $countUsers = (int) $pdo->query("SELECT COUNT(*) FROM usuarios")->fetchColumn();
    if ($countUsers > 0) {
        $alreadyInstalled = true;
    }
} catch (PDOException $e) {
    $alreadyInstalled = false;
}

if ($alreadyInstalled) {
    $writeLock();
    echo "[auto-install] Instalação existente detectada — install.lock garantido (/install/ bloqueado).\n";
    exit(0);
}

$adminEmail = trim((string) getenv('ADMIN_EMAIL'));
$adminPass = (string) getenv('ADMIN_PASS');
$adminUser = trim((string) getenv('ADMIN_USER')) ?: 'admin';

if ($adminEmail === '' || $adminPass === '') {
    echo "[auto-install] Banco vazio sem ADMIN_EMAIL/ADMIN_PASS — abra o navegador para concluir em /install/.\n";
    exit(0);
}

if (!filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "[auto-install] ADMIN_EMAIL inválido.\n");
    exit(1);
}

if (strlen($adminPass) < 8) {
    fwrite(STDERR, "[auto-install] ADMIN_PASS deve ter pelo menos 8 caracteres.\n");
    exit(1);
}

$installSqlPath = $rootPath . DIRECTORY_SEPARATOR . 'install' . DIRECTORY_SEPARATOR . 'install.sql';
if (!is_file($installSqlPath)) {
    fwrite(STDERR, "[auto-install] Arquivo install/install.sql não encontrado.\n");
    exit(1);
}

try {
    echo "[auto-install] Banco vazio detectado — aplicando schema inicial (install/install.sql)...\n";
    $pdo->exec((string) file_get_contents($installSqlPath));

    $appliedMigrations = [];
    $migrationsDir = $rootPath . DIRECTORY_SEPARATOR . 'migrations';
    if (is_dir($migrationsDir)) {
        $migFiles = glob($migrationsDir . DIRECTORY_SEPARATOR . '*.sql') ?: [];
        sort($migFiles);
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS `schema_migrations` ("
            . "`version` varchar(120) NOT NULL, "
            . "`checksum` char(64) NOT NULL, "
            . "`applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, "
            . "PRIMARY KEY (`version`)"
            . ") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
        foreach ($migFiles as $mf) {
            $mSql = (string) file_get_contents($mf);
            $mVer = basename($mf);
            $pdo->exec($mSql);
            $pdo->prepare("INSERT IGNORE INTO schema_migrations (version, checksum) VALUES (?, ?)")
                ->execute([$mVer, hash('sha256', $mSql)]);
            $appliedMigrations[] = $mVer;
        }
    }

    // Criar conta admin inicial
    $hash = password_hash($adminPass, PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel, ativo) VALUES (?, ?, ?, 'admin', 1)")
        ->execute([$adminUser, $adminEmail, $hash]);

    // Gerar api_secret criptográfico único
    $apiSecret = bin2hex(random_bytes(32));
    $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('api_secret', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)")
        ->execute([$apiSecret]);

    $writeLock($appliedMigrations);
    echo "[auto-install] Instalação automática concluída com sucesso (" . count($appliedMigrations) . " migrations aplicadas).\n";
} catch (Throwable $e) {
    fwrite(STDERR, "[auto-install] Erro durante instalação automática: " . $e->getMessage() . "\n");
    exit(1);
}
