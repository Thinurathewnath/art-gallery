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
    echo json_encode(['error' => 'Invalid security token']);
    exit;
}

$artId = filter_input(INPUT_POST, 'artId', FILTER_VALIDATE_INT);
if (!$artId || $artId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid artwork ID']);
    exit;
}

// Verify artwork exists
$checkArt = $conn->prepare('SELECT id, likes_count FROM artworks WHERE id = ?');
$checkArt->execute([$artId]);
$artwork = $checkArt->fetch();

if (!$artwork) {
    http_response_code(404);
    echo json_encode(['error' => 'Artwork not found']);
    exit;
}

$key = voter_key();
$existing = $conn->prepare('SELECT id FROM likes WHERE art_id = ? AND voter_key = ?');
$existing->execute([$artId, $key]);
$likeRow = $existing->fetch();

$conn->beginTransaction();
try {
    if ($likeRow) {
        $conn->prepare('DELETE FROM likes WHERE id = ?')->execute([$likeRow['id']]);
        $liked = false;
    } else {
        $conn->prepare('INSERT INTO likes (art_id, voter_key) VALUES (?, ?)')->execute([$artId, $key]);
        $liked = true;
    }
    // Recalculate from the likes ledger so the cached counter can never drift.
    $likes = gallery_sync_like_count($conn, $artId);
    $conn->commit();
} catch (Throwable $e) {
    $conn->rollBack();
    error_log('Gallery like update failed: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Could not update like']);
    exit;
}

echo json_encode([
    'likes' => $likes,
    'liked' => $liked,
]);
?>
