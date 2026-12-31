<?php
// CLI database utility. Run: php setup_db.php [--reset]
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit("Run this setup utility from the terminal: php setup_db.php\n");
}

$reset = in_array('--reset', $argv ?? [], true);
$dbPath = getenv('ART_GALLERY_DB') ?: __DIR__ . '/art_gallery.db';

if ($reset) {
    foreach ([$dbPath, $dbPath . '-wal', $dbPath . '-shm', $dbPath . '-journal'] as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    echo "Existing database removed.\n";
}

require_once __DIR__ . '/config.php';

$version = (int)$conn->query('PRAGMA user_version')->fetchColumn();
$artCount = (int)$conn->query('SELECT COUNT(*) FROM artworks')->fetchColumn();
$userCount = (int)$conn->query('SELECT COUNT(*) FROM users')->fetchColumn();
$likeCount = (int)$conn->query('SELECT COUNT(*) FROM likes')->fetchColumn();

echo "Serendib Gallery database is ready.\n";
echo "File: {$dbPath}\n";
echo "Schema version: {$version}\n";
echo "Artworks: {$artCount}\n";
echo "Users: {$userCount}\n";
echo "Saved works (likes): {$likeCount}\n";
echo "Demo login: demo@example.com / demo123\n";
echo "Start the app with setup.bat (or: php -S 127.0.0.1:8080 router.php)\n";
