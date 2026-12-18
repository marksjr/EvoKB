<?php
require_once __DIR__ . '/config.php';

// Se não existir o config.local.php e existir a pasta install, redireciona IMEDIATAMENTE
$lockFile = ROOT_PATH . 'install.lock';
$installDir = ROOT_PATH . 'install';

if (!file_exists($lockFile) && is_dir($installDir)) {
    // Tenta detectar a URL base dinamicamente se BASE_URL falhar
    $protocol = (function_exists('evokb_is_https_request') && evokb_is_https_request()) ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $installUrl = $protocol . '://' . $host . BASE_URL . 'install/';
    
    header("Location: " . $installUrl);
    exit;
}

try {
    $pdo = new PDO("mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4", DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch(PDOException $e) {
    error_log("Database connection error: " . $e->getMessage());
    http_response_code(503);
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Database Connection Error</title>
        <link href="<?php echo defined('BASE_URL') ? BASE_URL : '/'; ?>assets/css/app.css" rel="stylesheet">
        <style>body { background-color: #f8fafc; font-family: 'Inter', sans-serif; }</style>
    </head>
    <body class="min-h-screen flex items-center justify-center p-6">
        <div class="max-w-md w-full bg-white rounded-3xl shadow-xl p-8 border border-slate-100 text-center">
            <div class="w-16 h-16 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <h1 class="text-2xl font-black text-slate-800 mb-2">Connection Failed</h1>
            <p class="text-slate-500 text-sm mb-8 leading-relaxed">We're having trouble connecting to the database. Please check your configuration or try again later.</p>
            <div class="space-y-3">
                <button onclick="window.location.reload()" class="w-full bg-slate-900 hover:bg-black text-white font-bold py-3 rounded-xl transition-all shadow-lg">Try Again</button>
                <p class="text-[10px] text-slate-400 uppercase font-bold tracking-widest">Internal Server Error 503</p>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit;
}
?>
