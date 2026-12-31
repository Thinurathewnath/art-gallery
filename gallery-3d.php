<?php
require_once __DIR__ . '/config.php';

$pageTitle = '3D Virtual Gallery — Serendib Gallery';
$pageDescription = 'Step inside Serendib Gallery’s interactive Three.js viewing room and explore Sri Lankan art in a virtual exhibition space.';
$activeNav = 'gallery3d';
$bodyClass = 'page-3d';
$useThree = true;
$mainId = 'gallery3d-viewport';

// Keep in sync with the wall slot count in js/gallery-3d.js.
$gallerySlotLimit = 17;
$totalWorks = (int)$conn->query('SELECT COUNT(*) FROM artworks')->fetchColumn();
$likedIds = get_liked_art_ids($conn);
$rows = $conn->query('SELECT id, title, artist, category, year, price, short_description, image_url, likes_count FROM artworks ORDER BY featured DESC, id ASC LIMIT ' . $gallerySlotLimit)->fetchAll();
$focusId = (int)(filter_input(INPUT_GET, 'art', FILTER_VALIDATE_INT) ?: 0);
$shownCount = count($rows);
$galleryLimited = $totalWorks > $shownCount;

$payload = array_map(function ($r) use ($likedIds) {
    return [
        'id' => (int)$r['id'],
        'title' => $r['title'],
        'artist' => $r['artist'],
        'category' => $r['category'],
        'year' => $r['year'],
        'price' => (float)$r['price'],
        'short_description' => $r['short_description'],
        'image_url' => $r['image_url'],
        'likes_count' => (int)$r['likes_count'],
        'liked' => in_array((int)$r['id'], $likedIds, true),
    ];
}, $rows);

include __DIR__ . '/includes/header.php';
?>

<main class="gallery3d-viewport" id="gallery3d-viewport" aria-label="Interactive 3D virtual art gallery"></main>

<div class="g3d-loader" id="g3d-loader" role="status" aria-live="polite">
    <span class="eyebrow">Preparing exhibition room</span>
    <div class="g3d-loader-line" aria-hidden="true"></div>
</div>

<noscript>
    <div class="g3d-noscript">
        <p>The 3D room needs JavaScript and WebGL.</p>
        <a href="artwork.php" class="btn-pill btn-pill-dark">Browse the collection</a>
    </div>
</noscript>

<!-- Top floating HUD -->
<div class="g3d-hud-top">
    <div class="g3d-chip-group" role="group" aria-label="Lighting mood">
        <button type="button" class="g3d-btn is-active" id="g3d-mood-day" aria-pressed="true">Daylight</button>
        <button type="button" class="g3d-btn" id="g3d-mood-evening" aria-pressed="false">Evening</button>
    </div>

    <div class="g3d-chip-group">
        <button type="button" class="g3d-btn" id="g3d-overview">Overview</button>
        <a href="artwork.php" class="g3d-btn">All works</a>
    </div>
</div>

<?php if ($galleryLimited): ?>
    <div class="g3d-limit-note">
        Showing <?= $shownCount ?> of <?= $totalWorks ?> works in this room
        <a href="artwork.php">View all <span aria-hidden="true">→</span></a>
    </div>
<?php endif; ?>

<!-- Selected artwork card -->
<aside class="g3d-info-card is-hidden" id="g3d-info-card" aria-live="polite">
    <div class="g3d-info-meta" id="g3d-meta"></div>
    <h2 class="g3d-info-title" id="g3d-title"></h2>
    <p class="g3d-info-artist" id="g3d-artist"></p>
    <p class="g3d-info-desc" id="g3d-desc"></p>
    <div class="g3d-info-row">
        <a href="artwork.php" id="g3d-detail-link" class="btn-pill btn-pill-dark">View details <span aria-hidden="true">→</span></a>
        <button type="button" class="like-pill" id="g3d-like-btn" data-like-id="" aria-label="Save artwork">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
            <span id="g3d-like-count" data-like-count="">0</span>
        </button>
    </div>
</aside>

<div class="g3d-help">Click a painting to focus · Drag to look · Arrow keys to step</div>

<!-- Bottom navigation controls -->
<div class="g3d-controls-bar" role="group" aria-label="Gallery navigation">
    <button type="button" class="g3d-btn" id="g3d-prev" aria-label="Previous artwork"><span aria-hidden="true">←</span> Prev</button>
    <span class="g3d-counter" id="g3d-counter" aria-live="polite"><?= $shownCount > 0 ? '1 / ' . $shownCount : '0 / 0' ?></span>
    <button type="button" class="g3d-btn" id="g3d-next" aria-label="Next artwork">Next <span aria-hidden="true">→</span></button>
</div>

<div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>

<script>
    window.GALLERY_CSRF = <?= json_encode(csrf_token()) ?>;
    window.GALLERY_ARTWORKS = <?= json_encode($payload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.GALLERY_FOCUS_ID = <?= (int)$focusId ?>;
</script>
<script src="js/app.js"></script>
<script type="module" src="js/gallery-3d.js"></script>
</body>
</html>
