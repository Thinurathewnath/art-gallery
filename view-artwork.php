<?php
require_once __DIR__ . '/config.php';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id || $id <= 0) {
    header('Location: artwork.php');
    exit;
}

$stmt = $conn->prepare('SELECT * FROM artworks WHERE id = ?');
$stmt->execute([$id]);
$art = $stmt->fetch();

if (!$art) {
    header('Location: artwork.php');
    exit;
}

$mainArt = $art;

$likedIds = get_liked_art_ids($conn);
$isLiked = in_array((int)$art['id'], $likedIds, true);

// Related artworks from same category (fallback to other works)
$relStmt = $conn->prepare('SELECT * FROM artworks WHERE id != ? AND category = ? ORDER BY RANDOM() LIMIT 3');
$relStmt->execute([$art['id'], $art['category']]);
$related = $relStmt->fetchAll();
if (count($related) < 3) {
    $excludeIds = array_merge([$art['id']], array_column($related, 'id'));
    $placeholders = implode(',', array_fill(0, count($excludeIds), '?'));
    $fillStmt = $conn->prepare("SELECT * FROM artworks WHERE id NOT IN ($placeholders) LIMIT " . (3 - count($related)));
    $fillStmt->execute($excludeIds);
    $related = array_merge($related, $fillStmt->fetchAll());
}

$pageTitle = $art['title'] . ' — ' . $art['artist'] . ' | Serendib Gallery';
$summary = trim(strip_tags((string)($art['short_description'] ?: $art['description'] ?: '')));
$pageDescription = $summary !== '' ? $summary : 'View ' . $art['title'] . ' by ' . $art['artist'] . ' at Serendib Gallery.';
if (function_exists('mb_substr')) {
    $pageDescription = mb_substr($pageDescription, 0, 158);
}
$activeNav = 'collection';
$bodyClass = 'page-detail';
$useThree = true;
$user = current_user();

include __DIR__ . '/includes/header.php';
?>

<main id="main-content">
    <div class="container">
        <nav class="breadcrumb" aria-label="Breadcrumb">
            <a href="index.php">Home</a>
            <span aria-hidden="true">/</span>
            <a href="artwork.php">Collection</a>
            <span aria-hidden="true">/</span>
            <a href="artwork.php?category=<?= urlencode($art['category']) ?>"><?= e($art['category']) ?></a>
            <span aria-hidden="true">/</span>
            <span class="breadcrumb-current" aria-current="page"><?= e($art['title']) ?></span>
        </nav>

        <section class="detail-grid" aria-labelledby="artwork-title">
            <!-- Interactive Flat / 3D Framed Preview -->
            <div class="viewer-shell">
                <div class="viewer-toolbar">
                    <div class="view-tabs" role="tablist" aria-label="Artwork view mode">
                        <button type="button" class="view-tab is-active" id="tab-flat" data-view-tab="flat" role="tab" aria-selected="true" aria-controls="viewer-flat">Flat view</button>
                        <button type="button" class="view-tab" id="tab-3d" data-view-tab="3d" role="tab" aria-selected="false" aria-controls="viewer-3d">3D framed preview</button>
                    </div>

                    <div class="viewer-options" id="viewer-options">
                        <span>Frame</span>
                        <div class="swatch-group" role="group" aria-label="Frame finish">
                            <button type="button" class="swatch is-active" style="background:#1a1917" data-frame-color="#1a1917" data-frame-style="black" title="Matte black" aria-label="Matte black frame" aria-pressed="true"></button>
                            <button type="button" class="swatch" style="background:#9a7651" data-frame-color="#9a7651" data-frame-style="oak" title="Natural oak" aria-label="Natural oak frame" aria-pressed="false"></button>
                            <button type="button" class="swatch" style="background:#b9965f" data-frame-color="#b9965f" data-frame-style="brass" title="Antique brass" aria-label="Antique brass frame" aria-pressed="false"></button>
                            <button type="button" class="swatch swatch-frameless" style="background:transparent" data-frame-color="#ffffff" data-frame-style="frameless" title="Frameless" aria-label="Frameless" aria-pressed="false"></button>
                        </div>
                        <span>Wall</span>
                        <div class="swatch-group" role="group" aria-label="Wall colour">
                            <button type="button" class="swatch is-active" style="background:#f4f1eb" data-wall-color="#f4f1eb" title="Alabaster" aria-label="Alabaster wall" aria-pressed="true"></button>
                            <button type="button" class="swatch" style="background:#dbd4c8" data-wall-color="#dbd4c8" title="Warm greige" aria-label="Warm greige wall" aria-pressed="false"></button>
                            <button type="button" class="swatch" style="background:#d5dcd6" data-wall-color="#d5dcd6" title="Soft sage" aria-label="Soft sage wall" aria-pressed="false"></button>
                            <button type="button" class="swatch" style="background:#2e2d2b" data-wall-color="#2e2d2b" title="Charcoal" aria-label="Charcoal wall" aria-pressed="false"></button>
                        </div>
                    </div>
                </div>

                <div class="viewer-stage">
                    <div class="viewer-flat" id="viewer-flat">
                        <img src="<?= e($art['image_url']) ?>" alt="<?= e($art['title']) ?> by <?= e($art['artist']) ?>" id="flat-artwork-img" tabindex="0" role="button" aria-label="Enlarge <?= e($art['title']) ?>">
                        <span class="viewer-zoom-hint" aria-hidden="true">Click to enlarge</span>
                    </div>
                    <div class="viewer-3d" id="viewer-3d" data-image="<?= e($art['image_url']) ?>"></div>
                    <span class="viewer-hint" id="viewer-hint" style="display: none;">Drag to orbit · Scroll to zoom</span>
                </div>
            </div>

            <!-- Metadata & Actions -->
            <div class="detail-info">
                <div class="detail-topline">
                    <span class="eyebrow"><?= e($art['category']) ?></span>
                    <?php if (!empty($art['featured'])): ?>
                        <span class="detail-badge">Curator’s pick</span>
                    <?php endif; ?>
                </div>
                <h1 class="detail-title" id="artwork-title"><?= e($art['title']) ?></h1>
                <p class="detail-artist">By <span><?= e($art['artist']) ?></span></p>

                <div class="detail-price-row">
                    <span class="detail-price">$<?= number_format((float)$art['price'], 2) ?></span>
                    <span class="detail-availability"><span class="availability-dot" aria-hidden="true"></span> Available</span>
                </div>

                <p class="detail-desc"><?= nl2br(e($art['description'] ?: $art['short_description'])) ?></p>

                <div class="spec-list">
                    <div>
                        <span class="spec-label">Medium</span>
                        <span class="spec-value"><?= e($art['medium'] ?: 'Mixed media') ?></span>
                    </div>
                    <div>
                        <span class="spec-label">Dimensions</span>
                        <span class="spec-value"><?= e($art['dimensions'] ?: 'Variable') ?></span>
                    </div>
                    <div>
                        <span class="spec-label">Year</span>
                        <span class="spec-value"><?= !empty($art['year']) ? (int)$art['year'] : 'Contemporary' ?></span>
                    </div>
                    <div>
                        <span class="spec-label">Discipline</span>
                        <span class="spec-value"><?= e($art['category']) ?></span>
                    </div>
                </div>

                <div class="detail-actions">
                    <button type="button" class="btn-pill btn-pill-dark" data-open-modal="inquiry-modal">Inquire to acquire <span aria-hidden="true">→</span></button>

                    <button
                        type="button"
                        class="like-pill <?= $isLiked ? 'is-liked' : '' ?>"
                        data-like-id="<?= (int)$art['id'] ?>"
                        aria-pressed="<?= $isLiked ? 'true' : 'false' ?>"
                        aria-label="Save <?= e($art['title']) ?>"
                    >
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                        </svg>
                        <span><span data-like-count="<?= (int)$art['id'] ?>"><?= (int)$art['likes_count'] ?></span> saved</span>
                    </button>

                    <a href="gallery-3d.php?art=<?= (int)$art['id'] ?>" class="text-link detail-room-link">View in 3D room <span aria-hidden="true">→</span></a>
                </div>

                <ul class="detail-assurance" aria-label="Collector assurances">
                    <li>Insured worldwide shipping</li>
                    <li>Certificate of authenticity</li>
                    <li>Private viewing available</li>
                </ul>
            </div>
        </section>
    </div>

    <!-- Related Artworks -->
    <section class="section section-alt" aria-labelledby="related-heading">
        <div class="container">
            <div class="section-head">
                <div class="section-head-stack">
                    <span class="eyebrow">You may also appreciate</span>
                    <h2 class="section-heading" id="related-heading">Companion works</h2>
                </div>
                <a href="artwork.php" class="text-link">All artworks <span aria-hidden="true">→</span></a>
            </div>
            <div class="artwork-grid">
                <?php foreach ($related as $art): ?>
                    <?php include __DIR__ . '/includes/art_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<!-- Inquiry Modal -->
<div class="modal-backdrop" id="inquiry-modal" role="dialog" aria-modal="true" aria-labelledby="inquiry-modal-title" aria-hidden="true">
    <div class="modal-panel">
        <button type="button" class="modal-close" data-close-modal aria-label="Close inquiry form">&times;</button>
        <span class="eyebrow">Collector inquiry</span>
        <h2 id="inquiry-modal-title"><?= e($mainArt['title']) ?></h2>
        <p class="modal-sub">Ask about framing, provenance, a private viewing, or international delivery.</p>

        <form class="form-stack" data-inquiry-form>
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="art_id" value="<?= (int)$mainArt['id'] ?>">
            <div data-form-status aria-live="polite"></div>
            <div class="field">
                <label for="m-name">Full name</label>
                <input id="m-name" type="text" name="name" value="<?= e($user['username'] ?? '') ?>" autocomplete="name" maxlength="100" required>
            </div>
            <div class="field">
                <label for="m-email">Email</label>
                <input id="m-email" type="email" name="email" value="<?= e($user['email'] ?? '') ?>" autocomplete="email" maxlength="190" required>
            </div>
            <div class="field">
                <label for="m-msg">Message</label>
                <textarea id="m-msg" name="message" maxlength="2000" required>I would love to learn more about availability and framing options for "<?= e($mainArt['title']) ?>".</textarea>
            </div>
            <button type="submit" class="btn-pill btn-pill-dark">Send inquiry <span aria-hidden="true">→</span></button>
        </form>
    </div>
</div>

<!-- Lightbox Zoom Modal -->
<div class="modal-backdrop" id="lightbox-modal" role="dialog" aria-modal="true" aria-label="Artwork zoomed preview" aria-hidden="true">
    <div class="lightbox-panel">
        <button type="button" class="modal-close" data-close-modal aria-label="Close enlarged artwork">&times;</button>
        <figure class="lightbox-figure">
            <img src="<?= e($mainArt['image_url']) ?>" alt="<?= e($mainArt['title']) ?> by <?= e($mainArt['artist']) ?>" class="lightbox-img">
            <figcaption><?= e($mainArt['title']) ?> <span>·</span> <?= e($mainArt['artist']) ?></figcaption>
        </figure>
    </div>
</div>

<?php
$extraScripts = '<script type="module" src="js/artwork-viewer-3d.js"></script>';
include __DIR__ . '/includes/footer.php';
?>
