<?php
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
    exit;
}

if (!verify_csrf($_POST['csrf'] ?? null)) {
    http_response_code(403);
    echo json_encode(['error' => 'Security check failed. Please refresh and try again.']);
    exit;
}

$name = trim((string)($_POST['name'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$message = trim((string)($_POST['message'] ?? ''));
$artId = isset($_POST['art_id']) && $_POST['art_id'] !== '' ? (int)$_POST['art_id'] : null;

$length = static fn(string $value): int => function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);

if ($length($name) < 2 || $length($name) > 100) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a name between 2 and 100 characters.']);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $length($email) > 190) {
    http_response_code(400);
    echo json_encode(['error' => 'Please enter a valid email address.']);
    exit;
}

if ($length($message) < 6 || $length($message) > 2000) {
    http_response_code(400);
    echo json_encode(['error' => 'Please share a message between 6 and 2,000 characters.']);
    exit;
}

if ($artId !== null) {
    $artCheck = $conn->prepare('SELECT id FROM artworks WHERE id = ?');
    $artCheck->execute([$artId]);
    if (!$artCheck->fetch()) {
        http_response_code(400);
        echo json_encode(['error' => 'That artwork is no longer available. Please refresh the page.']);
        exit;
    }
}

$userId = !empty($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

try {
    $stmt = $conn->prepare('INSERT INTO inquiries (art_id, user_id, name, email, message) VALUES (?, ?, ?, ?, ?)');
    $stmt->execute([$artId, $userId, $name, $email, $message]);
} catch (Throwable $e) {
    error_log('Gallery inquiry insert failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not save your inquiry right now. Please try again.']);
    exit;
}

echo json_encode([
    'ok' => true,
    'message' => 'Thank you, ' . $name . '. Our curator will respond within 24 hours.',
]);
?>
