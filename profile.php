<?php
require_once __DIR__ . '/config.php';

$user = current_user();
if (!$user) {
    header('Location: login.php');
    exit;
}

$length = static fn(string $value): int => function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
$formatDate = static function (?string $value): string {
    $timestamp = $value ? strtotime($value) : false;
    return $timestamp ? date('M j, Y', $timestamp) : (string)$value;
};

$uploadError = '';
$categories = gallery_categories();
$form = [
    'title' => '',
    'artist' => $user['username'],
    'category' => $categories[0],
    'price' => '',
    'year' => (int)date('Y'),
    'medium' => '',
    'dimensions' => '',
    'short_description' => '',
];

// Handle new artwork submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_artwork') {
    $form = [
        'title' => trim((string)($_POST['title'] ?? '')),
        'artist' => trim((string)($_POST['artist'] ?? '')),
        'category' => trim((string)($_POST['category'] ?? $categories[0])),
        'price' => trim((string)($_POST['price'] ?? '')),
        'year' => (int)($_POST['year'] ?? date('Y')),
        'medium' => trim((string)($_POST['medium'] ?? '')),
        'dimensions' => trim((string)($_POST['dimensions'] ?? '')),
        'short_description' => trim((string)($_POST['short_description'] ?? '')),
    ];

    $title = $form['title'];
    $artist = $form['artist'];
    $category = $form['category'];
    $price = (float)$form['price'];
    $year = $form['year'];
    $medium = $form['medium'] !== '' ? $form['medium'] : 'Mixed media on canvas';
    $dimensions = $form['dimensions'] !== '' ? $form['dimensions'] : '80 × 100 cm';
    $shortDesc = $form['short_description'];

    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $uploadError = 'Security check failed. Please refresh the page and try again.';
    } elseif ($title === '' || $artist === '' || $length($title) > 140 || $length($artist) > 120) {
        $uploadError = 'Please provide a title and artist name (up to 140 and 120 characters).';
    } elseif (!in_array($category, $categories, true)) {
        $uploadError = 'Please choose a valid discipline from the list.';
    } elseif (!is_finite($price) || $price <= 0 || $price > 10000000) {
        $uploadError = 'Please enter a valid price greater than zero.';
    } elseif ($year < 1900 || $year > (int)date('Y') + 1) {
        $uploadError = 'Please enter a valid year for the work.';
    } elseif ($length($medium) > 100 || $length($dimensions) > 100) {
        $uploadError = 'Medium and dimensions must each be 100 characters or fewer.';
    } elseif ($length($shortDesc) > 1500) {
        $uploadError = 'The curatorial note must be 1,500 characters or fewer.';
    } elseif (!isset($_FILES['artwork_image']) || $_FILES['artwork_image']['error'] === UPLOAD_ERR_NO_FILE) {
        $uploadError = 'Please choose an image to upload (JPG, PNG, or WebP).';
    } elseif (in_array($_FILES['artwork_image']['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        $uploadError = 'Image size must be under 6 MB.';
    } elseif ($_FILES['artwork_image']['error'] !== UPLOAD_ERR_OK) {
        $uploadError = 'The image upload did not complete. Please try again.';
    } elseif ($_FILES['artwork_image']['size'] <= 0 || $_FILES['artwork_image']['size'] > 6 * 1024 * 1024) {
        $uploadError = 'Image size must be under 6 MB.';
    } else {
        $file = $_FILES['artwork_image'];
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        $mime = '';

        try {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = (string)$finfo->file($file['tmp_name']);
        } catch (Throwable $e) {
            $mime = '';
        }

        if (!isset($allowed[$mime])) {
            $uploadError = 'Only JPG, PNG, and WebP images are supported.';
        } else {
            $uploadDir = __DIR__ . '/uploads';
            if (!is_dir($uploadDir)) {
                @mkdir($uploadDir, 0755, true);
            }

            if (!is_dir($uploadDir) || !is_writable($uploadDir)) {
                $uploadError = 'The uploads folder is not writable. Please check folder permissions.';
            } else {
                $filename = 'art_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.' . $allowed[$mime];
                $dest = $uploadDir . DIRECTORY_SEPARATOR . $filename;
                $moved = false;

                try {
                    if (!move_uploaded_file($file['tmp_name'], $dest)) {
                        throw new RuntimeException('Could not save the uploaded image.');
                    }
                    $moved = true;

                    $desc = $shortDesc !== '' ? $shortDesc : 'Original work submitted to Serendib Gallery.';
                    $stmt = $conn->prepare("
                        INSERT INTO artworks
                        (title, artist, category, medium, dimensions, year, image_url, short_description, description, price, featured, likes_count, user_id)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 0, ?)
                    ");
                    $stmt->execute([
                        $title,
                        $artist,
                        $category,
                        $medium,
                        $dimensions,
                        $year,
                        'uploads/' . $filename,
                        $desc,
                        $desc,
                        $price,
                        $user['id'],
                    ]);

                    gallery_flash_set('success', 'Artwork published! It now appears in the collection and the 3D gallery.');
                    header('Location: profile.php#my-works');
                    exit;
                } catch (Throwable $e) {
                    if ($moved && is_file($dest)) {
                        @unlink($dest);
                    }
                    error_log('Gallery artwork upload failed: ' . $e->getMessage());
                    $uploadError = 'Could not publish the artwork right now. Please try again.';
                }
            }
        }
    }
}

$flash = gallery_flash_pull();

// Fetch saved/liked artworks
$likedIds = get_liked_art_ids($conn);
$savedArtworks = [];
if ($likedIds) {
    $placeholders = implode(',', array_fill(0, count($likedIds), '?'));
    $stmt = $conn->prepare("SELECT * FROM artworks WHERE id IN ($placeholders) ORDER BY title ASC");
    $stmt->execute($likedIds);
    $savedArtworks = $stmt->fetchAll();
}

// Fetch user's submitted artworks
$myStmt = $conn->prepare('SELECT * FROM artworks WHERE user_id = ? ORDER BY id DESC');
$myStmt->execute([$user['id']]);
$myWorks = $myStmt->fetchAll();

// Fetch inquiries (curators see all, members see their own) and an accurate total.
if ($user['role'] === 'curator') {
    $inquiries = $conn->query('SELECT i.*, a.title AS art_title FROM inquiries i LEFT JOIN artworks a ON a.id = i.art_id ORDER BY i.id DESC LIMIT 12')->fetchAll();
    $inquiryTotal = (int)$conn->query('SELECT COUNT(*) FROM inquiries')->fetchColumn();
} else {
    $inqStmt = $conn->prepare('SELECT i.*, a.title AS art_title FROM inquiries i LEFT JOIN artworks a ON a.id = i.art_id WHERE i.user_id = ? OR LOWER(i.email) = LOWER(?) ORDER BY i.id DESC LIMIT 12');
    $inqStmt->execute([$user['id'], $user['email']]);
    $inquiries = $inqStmt->fetchAll();

    $inqCount = $conn->prepare('SELECT COUNT(*) FROM inquiries WHERE user_id = ? OR LOWER(email) = LOWER(?)');
    $inqCount->execute([$user['id'], $user['email']]);
    $inquiryTotal = (int)$inqCount->fetchColumn();
}

$sinceStmt = $conn->prepare('SELECT created_at FROM users WHERE id = ?');
$sinceStmt->execute([$user['id']]);
$memberSince = $formatDate((string)$sinceStmt->fetchColumn());

$savedCount = count($savedArtworks);
$myWorksCount = count($myWorks);
$isCurator = $user['role'] === 'curator';
$roleLabel = $isCurator ? 'Curator studio' : 'Collector profile';

$pageTitle = $user['username'] . ' — Serendib Gallery';
$activeNav = 'profile';
$bodyClass = 'page-profile';
include __DIR__ . '/includes/header.php';
?>

<main id="main-content">
    <section class="profile-hero">
        <div class="container">
            <div class="profile-hero-top">
                <div class="profile-hero-copy">
                    <span class="eyebrow"><?= e($roleLabel) ?></span>
                    <h1>Hello, <?= e($user['username']) ?></h1>
                    <p><?= e($user['email']) ?><?= $memberSince !== '' ? ' · With the gallery since ' . e($memberSince) : '' ?></p>
                </div>
                <div class="profile-hero-actions">
                    <a href="gallery-3d.php" class="btn-pill btn-pill-outline">Open 3D gallery</a>
                    <form method="post" action="logout.php" class="logout-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn-pill btn-pill-dark">Log out</button>
                    </form>
                </div>
            </div>

            <div class="profile-stats" aria-label="Your gallery at a glance">
                <a class="profile-stat" href="#saved-works">
                    <span class="profile-stat-label">Saved works</span>
                    <strong><?= $savedCount ?></strong>
                    <span class="profile-stat-link">View favorites <span aria-hidden="true">→</span></span>
                </a>
                <a class="profile-stat" href="#my-works">
                    <span class="profile-stat-label">Published works</span>
                    <strong><?= $myWorksCount ?></strong>
                    <span class="profile-stat-link">Your submissions <span aria-hidden="true">→</span></span>
                </a>
                <a class="profile-stat" href="#inquiries">
                    <span class="profile-stat-label"><?= $isCurator ? 'Collector inquiries' : 'Your inquiries' ?></span>
                    <strong><?= $inquiryTotal ?></strong>
                    <span class="profile-stat-link">View messages <span aria-hidden="true">→</span></span>
                </a>
            </div>
        </div>
    </section>

    <section class="container profile-layout">
        <!-- Submit Artwork Form -->
        <div class="panel-card upload-card" id="upload">
            <div class="panel-head">
                <div>
                    <span class="eyebrow">Artist submission</span>
                    <h2>Add an artwork</h2>
                </div>
                <span class="panel-badge">Publishes live</span>
            </div>
            <p class="panel-sub">Published pieces appear immediately in the collection and on the 3D gallery walls.</p>

            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status"><?= e($flash['message']) ?></div>
            <?php endif; ?>
            <?php if ($uploadError): ?>
                <div class="alert alert-error" role="alert"><?= e($uploadError) ?></div>
            <?php endif; ?>

            <form method="POST" action="profile.php#upload" enctype="multipart/form-data" class="form-stack" data-upload-form>
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="add_artwork">

                <div class="field">
                    <label for="a-title">Title</label>
                    <input id="a-title" type="text" name="title" value="<?= e($form['title']) ?>" placeholder="Morning over Galle" maxlength="140" required>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="a-artist">Artist</label>
                        <input id="a-artist" type="text" name="artist" value="<?= e($form['artist']) ?>" placeholder="Your name" autocomplete="name" maxlength="120" required>
                    </div>
                    <div class="field">
                        <label for="a-cat">Discipline</label>
                        <select id="a-cat" name="category">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= e($cat) ?>" <?= $form['category'] === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="a-price">Price (USD)</label>
                        <input id="a-price" type="number" name="price" value="<?= e((string)$form['price']) ?>" min="1" max="10000000" step="0.01" placeholder="450" inputmode="decimal" required>
                    </div>
                    <div class="field">
                        <label for="a-year">Year</label>
                        <input id="a-year" type="number" name="year" value="<?= (int)$form['year'] ?>" min="1900" max="<?= (int)date('Y') + 1 ?>" step="1">
                    </div>
                </div>

                <div class="form-row-2">
                    <div class="field">
                        <label for="a-medium">Medium</label>
                        <input id="a-medium" type="text" name="medium" value="<?= e($form['medium']) ?>" placeholder="Oil on canvas" maxlength="100">
                    </div>
                    <div class="field">
                        <label for="a-dim">Dimensions</label>
                        <input id="a-dim" type="text" name="dimensions" value="<?= e($form['dimensions']) ?>" placeholder="80 × 100 cm" maxlength="100">
                    </div>
                </div>

                <div class="field">
                    <label for="a-desc">Curatorial note</label>
                    <textarea id="a-desc" name="short_description" placeholder="A brief story or description of the piece…" maxlength="1500"><?= e($form['short_description']) ?></textarea>
                </div>

                <div class="field">
                    <span class="field-label">Artwork image</span>
                    <label class="upload-zone" data-upload-zone>
                        <input class="sr-only" id="a-img" type="file" name="artwork_image" accept="image/jpeg,image/png,image/webp" data-upload-input required>
                        <span class="upload-zone-icon" aria-hidden="true">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="3" width="18" height="18" rx="3"></rect>
                                <circle cx="8.5" cy="8.5" r="1.5"></circle>
                                <path d="m21 15-5-5L5 21"></path>
                            </svg>
                        </span>
                        <span class="upload-zone-copy">
                            <strong>Choose an image or drop it here</strong>
                            <span>JPG, PNG or WebP · up to 6 MB</span>
                        </span>
                    </label>
                    <div class="upload-preview" data-upload-preview hidden>
                        <img src="" alt="" data-upload-preview-img>
                        <div>
                            <strong data-upload-filename></strong>
                            <span data-upload-meta></span>
                        </div>
                    </div>
                    <p class="field-error" data-upload-error hidden></p>
                </div>

                <button type="submit" class="btn-pill btn-pill-dark">Publish to gallery <span aria-hidden="true">→</span></button>
            </form>
        </div>

        <!-- Saved Works, Submissions & Inquiries -->
        <div class="profile-stack">
            <section class="panel-card" id="saved-works" aria-labelledby="saved-heading">
                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Your collection</span>
                        <h2 id="saved-heading">Saved favorites <span class="count-pill"><?= $savedCount ?></span></h2>
                    </div>
                    <a href="artwork.php" class="text-link">Explore works <span aria-hidden="true">→</span></a>
                </div>
                <p class="panel-sub">Works you’ve bookmarked across the gallery.</p>
                <?php if ($savedArtworks): ?>
                    <div class="profile-grid-mini">
                        <?php foreach ($savedArtworks as $s): ?>
                            <a href="view-artwork.php?id=<?= (int)$s['id'] ?>" class="mini-card">
                                <img src="<?= e($s['image_url']) ?>" alt="" loading="lazy" decoding="async">
                                <div class="mini-card-body">
                                    <h4><?= e($s['title']) ?></h4>
                                    <span><?= e($s['artist']) ?> · $<?= number_format((float)$s['price'], 0) ?></span>
                                </div>
                                <span class="mini-card-arrow" aria-hidden="true">→</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-mini">
                        <p>No saved pieces yet. Tap the heart on any artwork to keep it here.</p>
                        <a href="artwork.php" class="text-link">Explore the collection <span aria-hidden="true">→</span></a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel-card" id="my-works" aria-labelledby="my-works-heading">
                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Your studio</span>
                        <h2 id="my-works-heading">Published works <span class="count-pill"><?= $myWorksCount ?></span></h2>
                    </div>
                    <a href="#upload" class="text-link">Add a work <span aria-hidden="true">↑</span></a>
                </div>
                <p class="panel-sub">Artworks you’ve uploaded to Serendib Gallery.</p>
                <?php if ($myWorks): ?>
                    <div class="profile-grid-mini">
                        <?php foreach ($myWorks as $s): ?>
                            <a href="view-artwork.php?id=<?= (int)$s['id'] ?>" class="mini-card">
                                <img src="<?= e($s['image_url']) ?>" alt="" loading="lazy" decoding="async">
                                <div class="mini-card-body">
                                    <h4><?= e($s['title']) ?></h4>
                                    <span><?= e($s['category']) ?> · $<?= number_format((float)$s['price'], 0) ?></span>
                                </div>
                                <span class="mini-card-arrow" aria-hidden="true">→</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-mini">
                        <p>Nothing published yet. Share your first piece using the form on the left.</p>
                        <a href="#upload" class="text-link">Start a submission <span aria-hidden="true">↑</span></a>
                    </div>
                <?php endif; ?>
            </section>

            <section class="panel-card" id="inquiries" aria-labelledby="inquiries-heading">
                <div class="panel-head">
                    <div>
                        <span class="eyebrow">Conversations</span>
                        <h2 id="inquiries-heading"><?= $isCurator ? 'Recent collector inquiries' : 'Your inquiries' ?> <span class="count-pill"><?= $inquiryTotal ?></span></h2>
                    </div>
                </div>
                <p class="panel-sub"><?= $isCurator ? 'Latest messages submitted across the gallery.' : 'Questions you’ve sent to our curators.' ?></p>
                <?php if ($inquiries): ?>
                    <?php foreach ($inquiries as $inq): ?>
                        <article class="inquiry-row">
                            <div class="inquiry-row-head">
                                <div class="inquiry-person">
                                    <strong><?= e($inq['name']) ?></strong>
                                    <a href="mailto:<?= e($inq['email']) ?>"><?= e($inq['email']) ?></a>
                                </div>
                                <div class="inquiry-meta">
                                    <span class="inquiry-status"><?= e($inq['status'] ?: 'new') ?></span>
                                    <time datetime="<?= e($inq['created_at']) ?>"><?= e($formatDate($inq['created_at'])) ?></time>
                                </div>
                            </div>
                            <div class="inquiry-subject"><?= e($inq['art_title'] ?: 'General inquiry') ?></div>
                            <p><?= nl2br(e($inq['message'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-mini">
                        <p>No inquiries yet. Use the “Send a note” form on the home page or any artwork page to start a conversation.</p>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
