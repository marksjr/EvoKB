<?php
// Function to recursively delete directory
function excluirDiretorio($dir)
{
    if (!file_exists($dir))
        return true;
    if (!is_dir($dir))
        return unlink($dir);
    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..')
            continue;
        if (!excluirDiretorio($dir . DIRECTORY_SEPARATOR . $item))
            return false;
    }
    return rmdir($dir);
}

// Carregar variáveis de ambiente / .env (compatível com Easypanel e cPanel)
if (file_exists(dirname(__DIR__) . '/config/env.php')) {
    require_once dirname(__DIR__) . '/config/env.php';
}

// Prevent execution if already installed (Check lock file in root)
$lockExists = file_exists(dirname(__DIR__) . '/install.lock');

// Remoção automática da pasta install desabilitada por segurança (evita destruição não autenticada)
if (isset($_GET['action']) && $_GET['action'] === 'self_destruct') {
    http_response_code(403);
    die('Remoção automática desabilitada. Exclua a pasta install manualmente via FTP/SSH.');
}

$step = isset($_GET['step']) ? (int) $_GET['step'] : 1;
if ($lockExists && $step !== 3) {
    http_response_code(403);
    die("The system is already installed. Delete the 'install' folder or keep 'install.lock' for security.");
}
$error = '';
$envDbHost = getenv('DB_HOST') ?: 'localhost';
$envDbName = getenv('DB_NAME') ?: '';
$envDbUser = getenv('DB_USER') ?: '';
$hasEnvDbPass = (getenv('DB_PASS') !== false && getenv('DB_PASS') !== '');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $step === 2) {
    $db_host = trim((string) ($_POST['db_host'] ?? $envDbHost));
    $db_name = trim((string) ($_POST['db_name'] ?? $envDbName));
    $db_user = trim((string) ($_POST['db_user'] ?? $envDbUser));
    $db_pass = (string) ($_POST['db_pass'] ?? '');
    if ($db_pass === '' && $hasEnvDbPass) {
        $db_pass = (string) getenv('DB_PASS');
    }

    $admin_user = trim((string) ($_POST['admin_user'] ?? ''));
    $admin_email = trim((string) ($_POST['admin_email'] ?? ''));
    $admin_pass = (string) ($_POST['admin_pass'] ?? '');

    if ($db_host === '' || $db_name === '' || $db_user === '' || $admin_user === '' || $admin_email === '' || $admin_pass === '') {
        $error = "Please fill in all required fields.";
    } elseif (!filter_var($admin_email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid admin email address.";
    } elseif (strlen($admin_pass) < 8) {
        $error = "Admin password must have at least 8 characters.";
    } else {
        try {
            // 1. Conectar direto ao banco (compatível com cPanel/hospedagem compartilhada sem privilégio CREATE DATABASE)
            try {
                $pdo = new PDO("mysql:host=$db_host;dbname=$db_name;charset=utf8mb4", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $connectEx) {
                // Fallback: tentar criar o banco se ainda não existir e o usuário tiver permissão
                if (!preg_match('/^[a-zA-Z0-9_]+$/', $db_name)) {
                    throw $connectEx;
                }
                $pdo = new PDO("mysql:host=$db_host;charset=utf8mb4", $db_user, $db_pass);
                $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
                $pdo->exec("USE `$db_name`");
            }

            // 2. Read and execute the base SQL file + versioned migrations
            if (file_exists(__DIR__ . '/install.sql')) {
                $sql = file_get_contents(__DIR__ . '/install.sql');
                $pdo->exec($sql);
            } else {
                throw new Exception("File 'install.sql' not found. Cannot create database structure.");
            }

            $appliedMigrations = [];
            $migrationsDir = dirname(__DIR__) . '/migrations';
            if (is_dir($migrationsDir)) {
                $migFiles = glob($migrationsDir . '/*.sql') ?: [];
                sort($migFiles);
                $pdo->exec("CREATE TABLE IF NOT EXISTS `schema_migrations` (`version` varchar(120) NOT NULL, `checksum` char(64) NOT NULL, `applied_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP, PRIMARY KEY (`version`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
                foreach ($migFiles as $mf) {
                    $mSql = (string) file_get_contents($mf);
                    $mVer = basename($mf);
                    $pdo->exec($mSql);
                    $pdo->prepare("INSERT IGNORE INTO schema_migrations (version, checksum) VALUES (?, ?)")
                        ->execute([$mVer, hash('sha256', $mSql)]);
                    $appliedMigrations[] = $mVer;
                }
            }

            // 3. Create the admin user
            $senha_hash = password_hash($admin_pass, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO usuarios (nome, email, senha, nivel, ativo) VALUES (?, ?, ?, 'admin', 1)");
            $stmt->execute([$admin_user, $admin_email, $senha_hash]);

            // 3.1 Generate a unique API secret (never use a shared default)
            $apiSecret = bin2hex(random_bytes(32));
            $pdo->prepare("UPDATE configuracoes SET valor = ? WHERE chave = 'api_secret'")->execute([$apiSecret]);
            $pdo->prepare("INSERT INTO configuracoes (chave, valor) VALUES ('api_secret', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)")->execute([$apiSecret]);

            // 4. Create the local configuration file (pula se gerenciado por variáveis de ambiente Docker/Easypanel)
            $detectedBase = str_replace('/install/index.php', '', $_SERVER['SCRIPT_NAME'] ?? '/install/index.php');
            $detectedBase = rtrim($detectedBase, '/') . '/';

            $managedByEnv = (getenv('DB_HOST') !== false && getenv('DB_USER') !== false && getenv('DB_NAME') !== false);
            if (!$managedByEnv) {
                $configContent = "<?php\n"
                    . "// Automatically generated by the installer\n"
                    . "define('DB_HOST', '" . addcslashes($db_host, "'\\") . "');\n"
                    . "define('DB_NAME', '" . addcslashes($db_name, "'\\") . "');\n"
                    . "define('DB_USER', '" . addcslashes($db_user, "'\\") . "');\n"
                    . "define('DB_PASS', '" . addcslashes($db_pass, "'\\") . "');\n"
                    . "define('BASE_URL', '" . addcslashes($detectedBase, "'\\") . "');\n";
                @file_put_contents(dirname(__DIR__) . '/config/config.local.php', $configContent);
            }

            // 5. Create the lock file with version & installation metadata
            $lockMeta = [
                'app_version' => '1.1.0',
                'installed_at' => gmdate('c'),
                'php_version' => PHP_VERSION,
                'migrations' => $appliedMigrations ?? [],
            ];
            @file_put_contents(dirname(__DIR__) . '/install.lock', json_encode($lockMeta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n");

            // 6. Update .htaccess RewriteBase automatically (somente diretiva, preservando comentários)
            $htaccessPath = dirname(__DIR__) . '/.htaccess';
            if (file_exists($htaccessPath) && is_writable($htaccessPath)) {
                $htaccess = (string) file_get_contents($htaccessPath);
                $htaccess = (string) preg_replace('/^[ \t]*RewriteBase[ \t]+\S+/m', 'RewriteBase ' . $detectedBase, $htaccess, 1);
                @file_put_contents($htaccessPath, $htaccess);
            }

            // 7. Auto-delete install folder for security (quando o filesystem permite; senão install.lock bloqueia)
            @excluirDiretorio(__DIR__);

            // Redirect to application
            header("Location: " . $detectedBase);
            exit;

        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        } catch (Exception $e) {
            $error = "Error: " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="antialiased">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>System Installer - Evo KB</title>
    <link href="../assets/css/app.css" rel="stylesheet">
    <script src="../assets/vendor/lucide/lucide.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&display=swap');

        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8fafc;
        }

        .glass-panel {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
        }
    </style>
</head>

<body class="min-h-screen flex items-center justify-center p-4">

    <div
        class="w-full max-w-4xl glass-panel rounded-3xl shadow-2xl overflow-hidden flex flex-col md:flex-row border border-slate-200">

        <!-- Installer Sidebar -->
        <div class="w-full md:w-1/3 bg-slate-900 text-white p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3 mb-12">
                    <div class="w-10 h-10 bg-indigo-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i data-lucide="rocket" class="w-5 h-5 text-white"></i>
                    </div>
                    <h1 class="text-xl font-black tracking-tight">Evo KB</h1>
                </div>

                <ul
                    class="space-y-6 relative before:absolute before:inset-y-2 before:left-3 before:w-0.5 before:bg-slate-800">
                    <li class="flex items-center gap-4 relative z-10">
                        <div
                            class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 1 ? 'bg-indigo-500 text-white ring-4 ring-slate-900' : 'bg-slate-800 text-slate-500'; ?>">
                            1</div>
                        <span
                            class="<?php echo $step >= 1 ? 'text-white font-semibold' : 'text-slate-500'; ?>">Welcome</span>
                    </li>
                    <li class="flex items-center gap-4 relative z-10">
                        <div
                            class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step >= 2 ? 'bg-indigo-500 text-white ring-4 ring-slate-900' : 'bg-slate-800 text-slate-500'; ?>">
                            2</div>
                        <span
                            class="<?php echo $step >= 2 ? 'text-white font-semibold' : 'text-slate-500'; ?>">Configuration</span>
                    </li>
                    <li class="flex items-center gap-4 relative z-10">
                        <div
                            class="w-6 h-6 rounded-full flex items-center justify-center text-xs font-bold <?php echo $step == 3 ? 'bg-indigo-500 text-white ring-4 ring-slate-900' : 'bg-slate-800 text-slate-500'; ?>">
                            3</div>
                        <span
                            class="<?php echo $step == 3 ? 'text-white font-semibold' : 'text-slate-500'; ?>">Conclusion</span>
                    </li>
                </ul>
            </div>
            <div class="mt-12 text-xs text-slate-500 font-medium">
                Installer Version 1.0.0
            </div>
        </div>

        <!-- Content Area -->
        <div class="w-full md:w-2/3 p-8 md:p-12">

            <?php if ($error): ?>
                <div class="mb-6 p-4 bg-red-50 text-red-600 rounded-2xl flex items-start gap-3 border border-red-100">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0 mt-0.5"></i>
                    <div class="text-sm font-medium"><?php echo $error; ?></div>
                </div>
            <?php endif; ?>

            <!-- STEP 1: WELCOME -->
            <?php if ($step === 1): ?>
                <h2 class="text-3xl font-black text-slate-800 tracking-tight mb-2">System Installation</h2>
                <p class="text-slate-500 mb-8">Let's set up your new intelligent knowledge base in a few minutes.</p>

                <div class="bg-slate-50 p-6 rounded-2xl border border-slate-100 mb-8 space-y-4 text-sm text-slate-600">
                    <p class="font-bold text-slate-800 mb-2">Server Requirements Check:</p>
                    <div class="flex items-center justify-between">
                        <span>PHP Version (>= 8.0)</span>
                        <?php if (version_compare(PHP_VERSION, '8.0.0', '>=')): ?>
                            <span class="text-emerald-600 font-bold flex items-center gap-1"><i data-lucide="check-circle"
                                    class="w-4 h-4"></i> OK (<?php echo PHP_VERSION; ?>)</span>
                        <?php else: ?>
                            <span class="text-red-500 font-bold flex items-center gap-1"><i data-lucide="x-circle"
                                    class="w-4 h-4"></i> Update (<?php echo PHP_VERSION; ?>)</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>PDO Extension (Database)</span>
                        <?php if (extension_loaded('pdo_mysql')): ?>
                            <span class="text-emerald-600 font-bold flex items-center gap-1"><i data-lucide="check-circle"
                                    class="w-4 h-4"></i> Installed</span>
                        <?php else: ?>
                            <span class="text-red-500 font-bold flex items-center gap-1"><i data-lucide="x-circle"
                                    class="w-4 h-4"></i> Missing</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>cURL Extension (AI & Email)</span>
                        <?php if (extension_loaded('curl')): ?>
                            <span class="text-emerald-600 font-bold flex items-center gap-1"><i data-lucide="check-circle"
                                    class="w-4 h-4"></i> Installed</span>
                        <?php else: ?>
                            <span class="text-red-500 font-bold flex items-center gap-1"><i data-lucide="x-circle"
                                    class="w-4 h-4"></i> Missing</span>
                        <?php endif; ?>
                    </div>
                    <div class="flex items-center justify-between">
                        <span>Write permission in /config</span>
                        <?php if (is_writable(dirname(__DIR__) . '/config')): ?>
                            <span class="text-emerald-600 font-bold flex items-center gap-1"><i data-lucide="check-circle"
                                    class="w-4 h-4"></i> Allowed</span>
                        <?php else: ?>
                            <span class="text-red-500 font-bold flex items-center gap-1"><i data-lucide="x-circle"
                                    class="w-4 h-4"></i> Denied (Give CHMOD 777)</span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="flex justify-end mt-8">
                    <a href="index.php?step=2"
                        class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-xl font-bold transition-all shadow-lg shadow-indigo-200 flex items-center gap-2">
                        Continue <i data-lucide="arrow-right" class="w-4 h-4"></i>
                    </a>
                </div>

                <!-- STEP 2: CONFIGURATIONS -->
            <?php elseif ($step === 2): ?>
                <h2 class="text-2xl font-black text-slate-800 tracking-tight mb-2">Connection and Access Details</h2>
                <p class="text-slate-500 mb-8 text-sm">Enter the MySQL database details and create the admin user.</p>

                <form method="POST" action="index.php?step=2">

                    <h3 class="text-sm font-bold text-slate-800 uppercase tracking-widest mb-4 flex items-center gap-2"><i
                            data-lucide="database" class="w-4 h-4 text-indigo-500"></i> Database</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-8">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Database Host</label>
                            <input type="text" name="db_host" value="<?php echo htmlspecialchars((string) ($_POST['db_host'] ?? $envDbHost), ENT_QUOTES, 'UTF-8'); ?>"
                                required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Database Name</label>
                            <input type="text" name="db_name" value="<?php echo htmlspecialchars((string) ($_POST['db_name'] ?? $envDbName), ENT_QUOTES, 'UTF-8'); ?>" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">MySQL User</label>
                            <input type="text" name="db_user" value="<?php echo htmlspecialchars((string) ($_POST['db_user'] ?? $envDbUser), ENT_QUOTES, 'UTF-8'); ?>" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">MySQL Password</label>
                            <input type="password" name="db_pass"
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none"
                                placeholder="<?php echo $hasEnvDbPass ? '(Using DB_PASS from environment)' : '(Leave blank if none)'; ?>">
                        </div>
                    </div>

                    <h3
                        class="text-sm font-bold text-slate-800 uppercase tracking-widest mb-4 flex items-center gap-2 mt-8">
                        <i data-lucide="user-shield" class="w-4 h-4 text-emerald-500"></i> Administrative Account</h3>
                    <div class="grid grid-cols-1 gap-4 mb-8">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1">Username (Login)</label>
                                <input type="text" name="admin_user" required placeholder="e.g.: admin"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 mb-1">Admin Email</label>
                                <input type="email" name="admin_email" required placeholder="admin@yourdomain.com"
                                    class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                            </div>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Admin Password</label>
                            <input type="password" name="admin_pass" required
                                class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-2.5 text-sm focus:ring-2 focus:ring-indigo-500 focus:outline-none">
                        </div>
                    </div>

                    <div class="flex justify-between items-center mt-8">
                        <a href="index.php?step=1"
                            class="text-slate-500 hover:text-slate-800 font-semibold text-sm">Back</a>
                        <button type="submit"
                            class="bg-indigo-600 hover:bg-indigo-700 text-white px-8 py-3 rounded-xl font-bold transition-all shadow-lg shadow-indigo-200 flex items-center gap-2">
                            Install Now <i data-lucide="check" class="w-4 h-4"></i>
                        </button>
                    </div>
                </form>

                <!-- STEP 3: SUCCESS -->
            <?php elseif ($step === 3): ?>
                <div class="text-center py-12">
                    <div
                        class="w-20 h-20 bg-emerald-100 text-emerald-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i data-lucide="check-circle" class="w-10 h-10"></i>
                    </div>
                    <h2 class="text-3xl font-black text-slate-800 tracking-tight mb-4">Installation Completed!</h2>
                    <p class="text-slate-500 mb-8 max-w-md mx-auto">The system has been installed successfully. Your tables
                        and Artificial Intelligence configurations are already ready in the database.</p>

                    <?php if (isset($_GET['clean_error'])): ?>
                        <div
                            class="bg-red-50 border border-red-200 p-4 rounded-xl text-red-700 text-sm mb-8 text-left max-w-md mx-auto flex items-start gap-3">
                            <i data-lucide="shield-alert" class="w-5 h-5 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Security Warning:</strong> The <code>install</code> folder could not be deleted
                                automatically due to server permissions. <strong>Please manually delete the <code>install</code>
                                    folder via FTP or File Manager to protect your site.</strong>
                            </div>
                        </div>
                    <?php else: ?>
                        <div
                            class="bg-indigo-50 border border-indigo-100 p-4 rounded-xl text-indigo-700 text-sm mb-8 text-left max-w-md mx-auto flex items-start gap-3">
                            <i data-lucide="shield-check" class="w-5 h-5 shrink-0 mt-0.5"></i>
                            <div>
                                <strong>Security:</strong> For your protection, by clicking the button below, the installation
                                folder will be <strong>permanently deleted</strong> and you will be redirected to the system.
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="flex flex-col gap-4 items-center">
                        <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl text-amber-800 text-sm max-w-md mx-auto">
                            <strong>Segurança:</strong> exclua manualmente a pasta <code>install/</code> via FTP/SSH antes de usar o sistema em produção.
                        </div>
                        <a href="../"
                            class="inline-flex bg-indigo-600 hover:bg-indigo-700 text-white px-10 py-4 rounded-2xl font-bold transition-all shadow-xl shadow-indigo-100 flex items-center gap-3 mx-auto transform hover:scale-105 active:scale-95">
                            Acessar o Sistema <i data-lucide="rocket" class="w-5 h-5"></i>
                        </a>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    </div>

    <script>
        lucide.createIcons();
    </script>
</body>

</html>