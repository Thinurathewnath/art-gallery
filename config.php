<?php
if (session_status() === PHP_SESSION_NONE) {
    if (PHP_SAPI !== 'cli') {
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
    }
    session_start();
}

const GALLERY_SCHEMA_VERSION = 4;

$googleConfigFile = __DIR__ . '/google-config.php';
if (is_file($googleConfigFile)) {
    require_once $googleConfigFile;
}

$dbFile = getenv('ART_GALLERY_DB') ?: __DIR__ . '/art_gallery.db';

try {
    $conn = new PDO('sqlite:' . $dbFile);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conn->exec('PRAGMA busy_timeout = 5000');
    $conn->exec('PRAGMA foreign_keys = ON');
} catch (PDOException $e) {
    error_log('Gallery database connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed.');
}

function gallery_table_exists(PDO $conn, string $table): bool
{
    $stmt = $conn->prepare("SELECT 1 FROM sqlite_master WHERE type = 'table' AND name = ?");
    $stmt->execute([$table]);
    return (bool)$stmt->fetchColumn();
}

function gallery_schema_statements(string $suffix = ''): array
{
    $users = 'users' . $suffix;
    $artworks = 'artworks' . $suffix;
    $likes = 'likes' . $suffix;
    $inquiries = 'inquiries' . $suffix;

    return [
        "CREATE TABLE {$users} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username TEXT NOT NULL,
            email TEXT NOT NULL COLLATE NOCASE UNIQUE,
            password TEXT NOT NULL,
            role TEXT NOT NULL DEFAULT 'member' CHECK (role IN ('member', 'curator')),
            google_sub TEXT NULL,
            avatar_url TEXT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE {$artworks} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title TEXT NOT NULL,
            artist TEXT NOT NULL,
            category TEXT NOT NULL,
            medium TEXT NOT NULL DEFAULT 'Mixed media on canvas',
            dimensions TEXT NOT NULL DEFAULT '80 x 100 cm',
            year INTEGER NOT NULL DEFAULT 2025,
            image_url TEXT NOT NULL,
            short_description TEXT,
            description TEXT,
            price REAL NOT NULL DEFAULT 0 CHECK (price >= 0),
            featured INTEGER NOT NULL DEFAULT 0 CHECK (featured IN (0, 1)),
            likes_count INTEGER NOT NULL DEFAULT 0 CHECK (likes_count >= 0),
            user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
        "CREATE TABLE {$likes} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            art_id INTEGER NOT NULL REFERENCES artworks(id) ON DELETE CASCADE,
            voter_key TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE (art_id, voter_key)
        )",
        "CREATE TABLE {$inquiries} (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            art_id INTEGER NULL REFERENCES artworks(id) ON DELETE SET NULL,
            user_id INTEGER NULL REFERENCES users(id) ON DELETE SET NULL,
            name TEXT NOT NULL,
            email TEXT NOT NULL,
            message TEXT NOT NULL,
            status TEXT NOT NULL DEFAULT 'new',
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )",
    ];
}

function gallery_index_statements(): array
{
    return [
        'CREATE INDEX IF NOT EXISTS idx_artworks_category ON artworks(category)',
        'CREATE INDEX IF NOT EXISTS idx_artworks_user ON artworks(user_id)',
        'CREATE INDEX IF NOT EXISTS idx_artworks_featured ON artworks(featured, id)',
        'CREATE INDEX IF NOT EXISTS idx_likes_art ON likes(art_id)',
        'CREATE INDEX IF NOT EXISTS idx_inquiries_user ON inquiries(user_id)',
        'CREATE INDEX IF NOT EXISTS idx_inquiries_art ON inquiries(art_id)',
        'CREATE UNIQUE INDEX IF NOT EXISTS idx_users_google_sub ON users(google_sub) WHERE google_sub IS NOT NULL',
    ];
}

function gallery_migrate_legacy(PDO $conn): void
{
    $hasUsers = gallery_table_exists($conn, 'users');
    $hasArtworks = gallery_table_exists($conn, 'artworks');
    $hasLikes = gallery_table_exists($conn, 'likes');
    $hasInquiries = gallery_table_exists($conn, 'inquiries');

    foreach (gallery_schema_statements('_new') as $sql) {
        $conn->exec($sql);
    }

    if ($hasUsers) {
        $conn->exec("
            INSERT OR IGNORE INTO users_new (id, username, email, password, role, created_at)
            SELECT id,
                   COALESCE(NULLIF(TRIM(username), ''), 'Member'),
                   LOWER(TRIM(email)),
                   password,
                   CASE WHEN role IN ('member', 'curator') THEN role ELSE 'member' END,
                   COALESCE(created_at, CURRENT_TIMESTAMP)
            FROM users
            ORDER BY id
        ");
    }

    if ($hasArtworks) {
        $conn->exec("
            INSERT OR IGNORE INTO artworks_new
                (id, title, artist, category, medium, dimensions, year, image_url,
                 short_description, description, price, featured, likes_count, user_id, created_at)
            SELECT id,
                   title,
                   artist,
                   category,
                   COALESCE(NULLIF(medium, ''), 'Mixed media on canvas'),
                   COALESCE(NULLIF(dimensions, ''), '80 x 100 cm'),
                   COALESCE(year, 2025),
                   image_url,
                   short_description,
                   description,
                   CASE WHEN price < 0 THEN 0 ELSE COALESCE(price, 0) END,
                   CASE WHEN featured = 1 THEN 1 ELSE 0 END,
                   CASE WHEN likes_count < 0 THEN 0 ELSE COALESCE(likes_count, 0) END,
                   CASE WHEN user_id IN (SELECT id FROM users_new) THEN user_id ELSE NULL END,
                   COALESCE(created_at, CURRENT_TIMESTAMP)
            FROM artworks
            ORDER BY id
        ");
    }

    if ($hasLikes) {
        $conn->exec("
            INSERT OR IGNORE INTO likes_new (art_id, voter_key, created_at)
            SELECT art_id,
                   voter_key,
                   COALESCE(created_at, CURRENT_TIMESTAMP)
            FROM likes
            WHERE art_id IN (SELECT id FROM artworks_new)
              AND voter_key IS NOT NULL
              AND voter_key <> ''
            ORDER BY id
        ");
    }

    if ($hasInquiries) {
        $conn->exec("
            INSERT INTO inquiries_new (id, art_id, user_id, name, email, message, status, created_at)
            SELECT id,
                   CASE WHEN art_id IN (SELECT id FROM artworks_new) THEN art_id ELSE NULL END,
                   CASE WHEN user_id IN (SELECT id FROM users_new) THEN user_id ELSE NULL END,
                   name,
                   email,
                   message,
                   COALESCE(NULLIF(status, ''), 'new'),
                   COALESCE(created_at, CURRENT_TIMESTAMP)
            FROM inquiries
            ORDER BY id
        ");
    }

    foreach (['likes', 'inquiries', 'artworks', 'users'] as $legacyTable) {
        if (gallery_table_exists($conn, $legacyTable)) {
            $conn->exec("DROP TABLE {$legacyTable}");
        }
    }

    foreach (['users', 'artworks', 'likes', 'inquiries'] as $table) {
        $conn->exec("ALTER TABLE {$table}_new RENAME TO {$table}");
    }
}

function gallery_seed_content(PDO $conn): void
{

    $count = (int)$conn->query('SELECT COUNT(*) FROM artworks')->fetchColumn();
    if ($count === 0) {
        $seedArtworks = [
            [
                'Rhythm of the Dancer',
                'Nimali Perera',
                'Contemporary',
                'Palette knife oil on canvas',
                '90 × 120 cm',
                2024,
                'images/a2.jpg',
                'Vibrant geometric brushstrokes capture a traditional dancer in suspended motion.',
                'Built from layered squares of cobalt, vermilion, and gold leaf tones, Rhythm of the Dancer reinterprets South Asian celebratory dress through a contemporary mosaic technique. The swirling skirt dissolves into the atmospheric white ground, evoking both movement and stillness.',
                680.00,
                1,
                24
            ],
            [
                'Amber Moon & Songbirds',
                'Kasun Wickramasinghe',
                'Contemporary',
                'Acrylic on canvas',
                '75 × 105 cm',
                2025,
                'images/cc2.jpg',
                'Two silhouetted birds rest beneath a luminous ochre moon and drifting golden light.',
                'Set against a hushed teal dusk, delicate branches weave across a constellation of warm amber flecks. The painting balances folklore tenderness with restrained minimalist composition, inviting quiet contemplation.',
                540.00,
                1,
                31
            ],
            [
                'Monsoon Umbrellas',
                'Dilini Jayasinghe',
                'Traditional',
                'Mixed media on wood panel',
                '60 × 75 cm',
                2023,
                'images/a3.jpg',
                'Three elongated figures shelter under saffron and russet umbrellas in golden rain.',
                'Warm turmeric and terracotta washes evoke the glowing stillness just before a tropical downpour. Drawn with graceful folk-inspired silhouettes, the trio suggests sisterhood, memory, and quiet resilience.',
                420.00,
                1,
                18
            ],
            [
                'Cosmic Dance (Tandava)',
                'Roshan Fernando',
                'Sacred Art',
                'Oil & mineral pigment on canvas',
                '80 × 130 cm',
                2024,
                'images/81PaiYiohaL._SY679_.jpg',
                'A sculptural rendering of Shiva in dynamic equilibrium amidst molten gold light.',
                'Dramatic chiaroscuro illuminates every contour of movement in this commanding vertical canvas. Crimson drapery cuts across smoky ochre clouds, bridging classical temple iconography and modern expressive anatomy.',
                790.00,
                1,
                29
            ],
            [
                'Gestures in Motion',
                'Tharindu Silva',
                'Contemporary',
                'Ink, charcoal & pastel on paper',
                '120 × 80 cm',
                2025,
                'images/a1.jpg',
                'An energetic abstract diptych built from spontaneous calligraphic strokes.',
                'Created in a single uninterrupted studio session across two joined cotton sheets, Gestures in Motion investigates urban cadence and human intuition. Sharp vermilion and cobalt accents punctuate dense fields of graphite and ink.',
                610.00,
                1,
                15
            ],
            [
                'Twilight on the Peacock Boat',
                'Anushka De Silva',
                'Sacred Art',
                'Oil on canvas, black wood frame',
                '110 × 65 cm',
                2023,
                'images/51-x-Z8772L.jpg',
                'A glowing sunset river scene depicting serene devotion and ornate botanical detail.',
                'Richly layered pigments blend horizon amber into evening violet as lotus blossoms frame the vessel. Finished in a bespoke gallery frame, the piece brings warmth and classical storytelling to intimate interiors.',
                720.00,
                1,
                22
            ],
            [
                'Melody of the Flute',
                'Priyantha Kumara',
                'Sacred Art',
                'Textured acrylic on canvas',
                '70 × 70 cm',
                2024,
                'images/a4.jpg',
                'An intimate close-up bathed in ultramarine blue, saffron, and quiet devotion.',
                'Fine hatched brushwork gives velvet depth to the peacock feather crown and calm downcast gaze. The square composition draws viewers immediately into a moment of stillness and sound.',
                490.00,
                0,
                14
            ],
            [
                'Mist & Wild Horses',
                'Chathura Bandara',
                'Contemporary',
                'Soft pastel & acrylic on linen',
                '100 × 70 cm',
                2022,
                'images/a5.jpg',
                'Twin horses emerge from luminous clouds of indigo, rose, and emerald light.',
                'Veiled washes of translucent pigment blur the boundary between form and atmosphere. The pairing reflects duality and freedom, glowing brightly when viewed under directional gallery lighting.',
                560.00,
                0,
                19
            ],
            [
                'Sacred Geometry (Ganesha)',
                'Malini Rajapaksa',
                'Traditional',
                'Fine ink & gold leaf on archival paper',
                '50 × 65 cm',
                2025,
                'images/a6.jpg',
                'Intricate monochrome stippling encircled by radiant vermilion and gold motifs.',
                'Over eighty hours of fine archival penwork converge inside an oval meditative frame. Subtle metallic gold highlights catch ambient light as the viewer moves past the work.',
                390.00,
                0,
                26
            ],
            [
                'Blue Room Exhibition',
                'Colombo Visual Archive',
                'Photography',
                'Archival pigment print on rag paper',
                '90 × 60 cm',
                2024,
                'images/b3.jpg',
                'Quiet museum architecture framed by slate-blue walls and natural oak flooring.',
                'Captured during an early morning walk before opening hours, this fine-art photograph documents how architectural color and soft daylight shape the experience of viewing paintings.',
                310.00,
                0,
                11
            ],
            [
                'Hallway of Light',
                'Shehan Gunawardena',
                'Photography',
                'Archival pigment print on baryta paper',
                '90 × 60 cm',
                2023,
                'images/b2.jpg',
                'Symmetrical gallery perspective illuminated by warm tungsten track lighting.',
                'Leading lines draw the eye toward an open garden doorway at the end of a golden exhibition hall. Printed in a signed limited edition of 25.',
                280.00,
                0,
                9
            ],
            [
                'Salon of Easels',
                'Kavindi Mendis',
                'Photography',
                'Archival pigment print on rag paper',
                '85 × 58 cm',
                2024,
                'images/b1.jpg',
                'A candid glimpse of figurative works arrayed across wooden studio easels.',
                'Warm marble reflections echo the golden frames of regional portraits gathered for an annual salon preview in Colombo.',
                295.00,
                0,
                12
            ],
        ];

        $insert = $conn->prepare("
            INSERT INTO artworks
            (title, artist, category, medium, dimensions, year, image_url, short_description, description, price, featured, likes_count)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        foreach ($seedArtworks as $art) {
            $insert->execute($art);
        }
    }

}

function gallery_reconcile_likes(PDO $conn): void
{
    $artworks = $conn->query('SELECT id, likes_count FROM artworks ORDER BY id')->fetchAll();
    $countStmt = $conn->prepare('SELECT COUNT(*) FROM likes WHERE art_id = ?');
    $insertLike = $conn->prepare('INSERT OR IGNORE INTO likes (art_id, voter_key, created_at) VALUES (?, ?, CURRENT_TIMESTAMP)');
    $updateCount = $conn->prepare('UPDATE artworks SET likes_count = ? WHERE id = ?');

    foreach ($artworks as $artwork) {
        $artId = (int)$artwork['id'];
        $expected = max(0, (int)$artwork['likes_count']);
        $countStmt->execute([$artId]);
        $actual = (int)$countStmt->fetchColumn();

        // Demo artwork counts start with saved works; keep a matching likes ledger.
        for ($i = $actual + 1; $i <= $expected; $i++) {
            $insertLike->execute([$artId, 'seed:' . $artId . ':' . $i]);
        }

        $countStmt->execute([$artId]);
        $actual = (int)$countStmt->fetchColumn();
        if ($actual !== (int)$artwork['likes_count']) {
            $updateCount->execute([$actual, $artId]);
        }
    }
}

function gallery_remove_default_demo_account(PDO $conn): void
{
    if (!gallery_table_exists($conn, 'users')) {
        return;
    }

    $lookup = $conn->prepare('SELECT id, password FROM users WHERE LOWER(email) = LOWER(?) LIMIT 1');
    $lookup->execute(['demo@example.com']);
    $user = $lookup->fetch();

    if ($user && password_verify('demo123', (string)$user['password'])) {
        $delete = $conn->prepare('DELETE FROM users WHERE id = ?');
        $delete->execute([(int)$user['id']]);
    }
}

function gallery_init_db(PDO $conn): void
{
    $version = (int)$conn->query('PRAGMA user_version')->fetchColumn();
    if ($version >= GALLERY_SCHEMA_VERSION) {
        return;
    }

    // Incremental upgrade from schema v2 -> v3 (adds Google Sign-In columns safely)
    if ($version === 2 && gallery_table_exists($conn, 'users')) {
        $cols = array_column($conn->query('PRAGMA table_info(users)')->fetchAll(), 'name');
        $conn->beginTransaction();
        try {
            if (!in_array('google_sub', $cols, true)) {
                $conn->exec('ALTER TABLE users ADD COLUMN google_sub TEXT NULL');
            }
            if (!in_array('avatar_url', $cols, true)) {
                $conn->exec('ALTER TABLE users ADD COLUMN avatar_url TEXT NULL');
            }
            $conn->exec('CREATE UNIQUE INDEX IF NOT EXISTS idx_users_google_sub ON users(google_sub) WHERE google_sub IS NOT NULL');
            gallery_remove_default_demo_account($conn);
            $conn->exec('PRAGMA user_version = ' . GALLERY_SCHEMA_VERSION);
            $conn->commit();
            return;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    if ($version === 3 && gallery_table_exists($conn, 'users')) {
        $conn->beginTransaction();
        try {
            gallery_remove_default_demo_account($conn);
            $conn->exec('PRAGMA user_version = ' . GALLERY_SCHEMA_VERSION);
            $conn->commit();
            return;
        } catch (Throwable $e) {
            if ($conn->inTransaction()) {
                $conn->rollBack();
            }
            throw $e;
        }
    }

    $legacy = gallery_table_exists($conn, 'users')
        || gallery_table_exists($conn, 'artworks')
        || gallery_table_exists($conn, 'likes')
        || gallery_table_exists($conn, 'inquiries');

    $conn->exec('PRAGMA foreign_keys = OFF');
    try {
        $conn->beginTransaction();

        if ($legacy) {
            gallery_migrate_legacy($conn);
        } else {
            foreach (gallery_schema_statements() as $sql) {
                $conn->exec($sql);
            }
        }

        foreach (gallery_index_statements() as $sql) {
            $conn->exec($sql);
        }

        gallery_seed_content($conn);
        gallery_remove_default_demo_account($conn);
        gallery_reconcile_likes($conn);
        $conn->exec('PRAGMA user_version = ' . GALLERY_SCHEMA_VERSION);
        $conn->commit();
    } catch (Throwable $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }
        throw $e;
    } finally {
        $conn->exec('PRAGMA foreign_keys = ON');
    }
}

try {
    gallery_init_db($conn);
} catch (Throwable $e) {
    error_log('Gallery database setup failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database setup failed.');
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function voter_key(): string
{
    if (!empty($_SESSION['user_id'])) {
        return 'user:' . (int)$_SESSION['user_id'];
    }
    if (empty($_SESSION['guest_token'])) {
        $_SESSION['guest_token'] = bin2hex(random_bytes(16));
    }
    return 'guest:' . $_SESSION['guest_token'];
}

function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    return [
        'id' => (int)$_SESSION['user_id'],
        'username' => (string)($_SESSION['username'] ?? 'Member'),
        'email' => (string)($_SESSION['email'] ?? ''),
        'role' => (string)($_SESSION['role'] ?? 'member'),
        'avatar_url' => (string)($_SESSION['avatar_url'] ?? ''),
    ];
}

function gallery_google_client_id(): string
{
    $env = getenv('GOOGLE_CLIENT_ID');
    if (is_string($env) && trim($env) !== '') {
        return trim($env);
    }
    if (defined('GOOGLE_CLIENT_ID') && is_string(GOOGLE_CLIENT_ID) && trim(GOOGLE_CLIENT_ID) !== '') {
        return trim(GOOGLE_CLIENT_ID);
    }
    return '';
}

function gallery_google_enabled(): bool
{
    return gallery_google_client_id() !== '';
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(?string $token): bool
{
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

function get_liked_art_ids(PDO $conn): array
{
    $stmt = $conn->prepare('SELECT art_id FROM likes WHERE voter_key = ?');
    $stmt->execute([voter_key()]);
    return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

function gallery_categories(): array
{
    return ['Contemporary', 'Traditional', 'Sacred Art', 'Photography'];
}

function gallery_sync_like_count(PDO $conn, int $artId): int
{
    $stmt = $conn->prepare('SELECT COUNT(*) FROM likes WHERE art_id = ?');
    $stmt->execute([$artId]);
    $count = (int)$stmt->fetchColumn();
    $conn->prepare('UPDATE artworks SET likes_count = ? WHERE id = ?')->execute([$count, $artId]);
    return $count;
}

function gallery_flash_set(string $type, string $message): void
{
    $_SESSION['gallery_flash'] = ['type' => $type, 'message' => $message];
}

function gallery_flash_pull(): ?array
{
    $flash = $_SESSION['gallery_flash'] ?? null;
    unset($_SESSION['gallery_flash']);
    return is_array($flash) ? $flash : null;
}
?>
