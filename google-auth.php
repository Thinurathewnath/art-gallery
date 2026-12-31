<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

$clientId = gallery_google_client_id();
if ($clientId === '') {
    http_response_code(503);
    echo json_encode(['error' => 'Google Sign-In is not configured yet. Set GOOGLE_CLIENT_ID first.']);
    exit;
}

// Accept JSON body or standard form POST
$raw = file_get_contents('php://input');
$payload = [];
if (is_string($raw) && $raw !== '' && str_starts_with(trim($raw), '{')) {
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        $payload = $decoded;
    }
} else {
    $payload = $_POST;
}

$csrf = isset($payload['csrf']) ? (string)$payload['csrf'] : '';
if (!verify_csrf($csrf)) {
    http_response_code(403);
    echo json_encode(['error' => 'Security token expired. Please refresh and try again.']);
    exit;
}

$idToken = trim((string)($payload['credential'] ?? ''));
if ($idToken === '' || substr_count($idToken, '.') !== 2) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid Google sign-in token.']);
    exit;
}

// Verify ID token server-side via Google's tokeninfo endpoint over HTTPS
$verifyUrl = 'https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($idToken);
$body = false;
$httpCode = 0;

if (function_exists('curl_init')) {
    $ch = curl_init($verifyUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_HTTPHEADER => ['Accept: application/json'],
    ]);
    $body = curl_exec($ch);
    $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
} else {
    $ctx = stream_context_create([
        'http' => ['timeout' => 10, 'ignore_errors' => true],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $body = @file_get_contents($verifyUrl, false, $ctx);
    if (isset($http_response_header[0]) && preg_match('/\s(\d{3})\s/', $http_response_header[0], $m)) {
        $httpCode = (int)$m[1];
    }
}

if ($body === false || $httpCode !== 200) {
    http_response_code(401);
    echo json_encode(['error' => 'Could not verify your Google account. Please try again.']);
    exit;
}

$claims = json_decode($body, true);
if (!is_array($claims)) {
    http_response_code(401);
    echo json_encode(['error' => 'Unexpected response from Google verification service.']);
    exit;
}

$aud = (string)($claims['aud'] ?? '');
$iss = (string)($claims['iss'] ?? '');
$exp = (int)($claims['exp'] ?? 0);
$sub = trim((string)($claims['sub'] ?? ''));
$email = strtolower(trim((string)($claims['email'] ?? '')));
$emailVerified = ($claims['email_verified'] ?? '') === 'true' || ($claims['email_verified'] ?? false) === true;
$name = trim((string)($claims['name'] ?? ''));
$picture = trim((string)($claims['picture'] ?? ''));

$validIssuers = ['https://accounts.google.com', 'accounts.google.com'];
if (
    !hash_equals($clientId, $aud)
    || !in_array($iss, $validIssuers, true)
    || $exp <= time()
    || !$emailVerified
    || $sub === ''
    || !filter_var($email, FILTER_VALIDATE_EMAIL)
) {
    http_response_code(401);
    echo json_encode(['error' => 'Google token validation failed.']);
    exit;
}

if ($picture !== '' && !preg_match('#^https://#i', $picture)) {
    $picture = '';
}
if ($name === '') {
    $name = strstr($email, '@', true) ?: 'Member';
}
$name = mb_substr($name, 0, 80);

// Look up user by Google subject ID first, then by verified email
$stmt = $conn->prepare('SELECT * FROM users WHERE google_sub = ? LIMIT 1');
$stmt->execute([$sub]);
$user = $stmt->fetch();

if (!$user) {
    $emailStmt = $conn->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $emailStmt->execute([$email]);
    $user = $emailStmt->fetch();

    if ($user) {
        // Link Google account to existing matching verified email
        $conn->prepare('UPDATE users SET google_sub = ?, avatar_url = ? WHERE id = ?')
            ->execute([$sub, $picture !== '' ? $picture : ($user['avatar_url'] ?? null), (int)$user['id']]);
        $user['google_sub'] = $sub;
        $user['avatar_url'] = $picture !== '' ? $picture : ($user['avatar_url'] ?? '');
    } else {
        // Create new member with a random unguessable password hash
        $randomPass = password_hash(bin2hex(random_bytes(24)), PASSWORD_BCRYPT);
        $insert = $conn->prepare(
            'INSERT INTO users (username, email, password, role, google_sub, avatar_url) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $insert->execute([$name, $email, $randomPass, 'member', $sub, $picture !== '' ? $picture : null]);
        $newId = (int)$conn->lastInsertId();
        $user = [
            'id' => $newId,
            'username' => $name,
            'email' => $email,
            'role' => 'member',
            'avatar_url' => $picture,
        ];
    }
} elseif ($picture !== '' && ($user['avatar_url'] ?? '') !== $picture) {
    $conn->prepare('UPDATE users SET avatar_url = ? WHERE id = ?')->execute([$picture, (int)$user['id']]);
    $user['avatar_url'] = $picture;
}

session_regenerate_id(true);
$_SESSION['user_id'] = (int)$user['id'];
$_SESSION['username'] = (string)$user['username'];
$_SESSION['email'] = (string)$user['email'];
$_SESSION['role'] = (string)($user['role'] ?? 'member');
$_SESSION['avatar_url'] = (string)($user['avatar_url'] ?? '');
unset($_SESSION['csrf_token']);

echo json_encode([
    'ok' => true,
    'redirect' => 'profile.php',
]);
