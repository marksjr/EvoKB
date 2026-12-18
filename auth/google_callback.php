<?php
require_once '../config/db.php';
require_once '../includes/functions.php';

$erro = '';

// Validate state parameter (CSRF protection)
if (empty($_GET['state']) || empty($_SESSION['google_oauth_state']) || $_GET['state'] !== $_SESSION['google_oauth_state']) {
    $erro = __('login_google_error');
    goto show_error;
}
unset($_SESSION['google_oauth_state']);

// Receive authorization code
$code = $_GET['code'] ?? '';
if (empty($code)) {
    $erro = __('login_google_error');
    goto show_error;
}

$clientId = getConfig('google_client_id', '');
$clientSecret = getConfig('google_client_secret', '');
$redirectUri = trim((string) (getenv('GOOGLE_REDIRECT_URI') ?: getConfig('google_redirect_uri', '')));
if ($redirectUri === '') {
    $appUrl = trim((string) getenv('APP_URL'));
    if ($appUrl !== '' && preg_match('#^https?://#i', $appUrl)) {
        $redirectUri = rtrim($appUrl, '/') . '/auth/google-callback';
    }
}

if (empty($clientId) || empty($clientSecret) || $redirectUri === '') {
    error_log('Google OAuth misconfigured: missing client_id, client_secret or fixed google_redirect_uri.');
    $erro = __('login_google_error');
    goto show_error;
}

// Step 1: Exchange code for access token
$tokenData = [
    'code' => $code,
    'client_id' => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri' => $redirectUri,
    'grant_type' => 'authorization_code'
];

$tokenContext = stream_context_create([
    'http' => [
        'method' => 'POST',
        'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content' => http_build_query($tokenData),
        'timeout' => 10,
        'ignore_errors' => true
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true
    ]
]);

$tokenResponse = @file_get_contents('https://oauth2.googleapis.com/token', false, $tokenContext);
if ($tokenResponse === false) {
    $erro = __('login_google_error');
    goto show_error;
}

$tokenJson = json_decode($tokenResponse, true);
if (empty($tokenJson['access_token'])) {
    $erro = __('login_google_error');
    goto show_error;
}

$accessToken = $tokenJson['access_token'];

// Step 2: Fetch user info
$userContext = stream_context_create([
    'http' => [
        'method' => 'GET',
        'header' => "Authorization: Bearer {$accessToken}\r\n",
        'timeout' => 10,
        'ignore_errors' => true
    ],
    'ssl' => [
        'verify_peer' => true,
        'verify_peer_name' => true
    ]
]);

$userResponse = @file_get_contents('https://www.googleapis.com/oauth2/v2/userinfo', false, $userContext);
if ($userResponse === false) {
    $erro = __('login_google_error');
    goto show_error;
}

$userInfo = json_decode($userResponse, true);
if (empty($userInfo['email']) || empty($userInfo['verified_email']) || $userInfo['verified_email'] !== true) {
    $erro = __('login_google_error');
    goto show_error;
}

$email = $userInfo['email'];
$nome = $userInfo['name'] ?? explode('@', $email)[0];
$avatar = $userInfo['picture'] ?? '';
$googleId = (string) ($userInfo['id'] ?? '');
if ($googleId === '') {
    $erro = __('login_google_error');
    goto show_error;
}

// Step 3: Buscar primeiramente por google_id já vinculado (sem auto-vínculo cego por e-mail)
$stmtByGid = $pdo->prepare("SELECT * FROM usuarios WHERE google_id = :gid LIMIT 1");
$stmtByGid->execute([':gid' => $googleId]);
$usuario = $stmtByGid->fetch(PDO::FETCH_ASSOC);

if ($usuario) {
    if (empty($usuario['ativo'])) {
        $erro = __('login_inactive');
        goto show_error;
    }

    session_regenerate_id(true);
    $_SESSION['usuario_id'] = $usuario['id'];
    $_SESSION['usuario_nome'] = $usuario['nome'];
    $_SESSION['usuario_nome_completo'] = $usuario['nome_completo'];
    $_SESSION['usuario_nivel'] = $usuario['nivel'];
    $_SESSION['usuario_permissoes'] = [];
    if ($usuario['nivel'] === 'editor' && !empty($usuario['permissoes'])) {
        $_SESSION['usuario_permissoes'] = json_decode($usuario['permissoes'], true) ?: [];
    }

    if (empty($usuario['avatar']) && !empty($avatar)) {
        $pdo->prepare("UPDATE usuarios SET avatar = :avatar WHERE id = :id")->execute([':avatar' => $avatar, ':id' => $usuario['id']]);
    }

    registrarLog('LOGIN SUCCESS', 'Google OAuth login for: ' . $email);
    header("Location: " . BASE_URL);
    exit;
}

// Verifica se já existe conta local com o mesmo e-mail: exige confirmação explícita com senha antes de vincular
$stmt = $pdo->prepare("SELECT id, email, ativo FROM usuarios WHERE email = :email LIMIT 1");
$stmt->execute([':email' => $email]);
$existingLocal = $stmt->fetch(PDO::FETCH_ASSOC);

if ($existingLocal) {
    if (empty($existingLocal['ativo'])) {
        $erro = __('login_inactive');
        goto show_error;
    }

    $_SESSION['pending_google_link'] = [
        'user_id' => (int) $existingLocal['id'],
        'email' => $email,
        'google_id' => $googleId,
        'avatar' => $avatar,
        'expires_at' => time() + 300,
    ];
    header("Location: " . BASE_URL . "auth/google-link");
    exit;
} else {
    // User does NOT exist
    if (getConfig('enable_public_registration', '0') != '1') {
        $erro = __('login_google_no_register');
        goto show_error;
    }

    // Create new user
    $username = explode('@', $email)[0];
    // Ensure unique username
    $baseUsername = $username;
    $counter = 1;
    do {
        $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE nome = :nome");
        $stmtCheck->execute([':nome' => $username]);
        if ($stmtCheck->fetch()) {
            $username = $baseUsername . $counter;
            $counter++;
        } else {
            break;
        }
    } while (true);

    $randomPassword = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

    $stmtInsert = $pdo->prepare("INSERT INTO usuarios (nome, nome_completo, email, senha, nivel, avatar, google_id, ativo) VALUES (:nome, :nome_completo, :email, :senha, :nivel, :avatar, :gid, 1)");
    $stmtInsert->execute([
        ':nome' => $username,
        ':nome_completo' => $nome,
        ':email' => $email,
        ':senha' => $randomPassword,
        ':nivel' => 'usuario',
        ':avatar' => $avatar,
        ':gid' => $userInfo['id'] ?? null
    ]);

    $newUserId = $pdo->lastInsertId();

    // Log them in
    session_regenerate_id(true);

    $_SESSION['usuario_id'] = $newUserId;
    $_SESSION['usuario_nome'] = $username;
    $_SESSION['usuario_nome_completo'] = $nome;
    $_SESSION['usuario_nivel'] = 'usuario';
    $_SESSION['usuario_permissoes'] = [];

    registrarLog('REGISTER + LOGIN (Google)', 'New user via Google OAuth: ' . $email);
    header("Location: " . BASE_URL);
    exit;
}

show_error:
// Redirect to login with error message
$_SESSION['google_login_error'] = $erro;
header("Location: " . BASE_URL . "login");
exit;
