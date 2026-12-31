<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Serendib Gallery — Contemporary & Traditional Sri Lankan Art';
$pageDescription = 'Discover contemporary, traditional, and sacred Sri Lankan art at Serendib Gallery — browse the collection online or walk through the Three.js virtual viewing room.';
$activeNav = 'home';
$bodyClass = 'page-home';
$useThree = true;

$likedIds = get_liked_art_ids($conn);

// Featured artworks
$featuredStmt = $conn->query('SELECT * FROM artworks WHERE featured = 1 ORDER BY id ASC LIMIT 6');
$featured = $featuredStmt->fetchAll();

// Stats
$totalWorks = (int)$conn->query('SELECT COUNT(*) FROM artworks')->fetchColumn();
$totalArtists = (int)$conn->query('SELECT COUNT(DISTINCT artist) FROM artworks')->fetchColumn();

// Category counts + cover images
$catCovers = [
    'Contemporary' => 'images/a2.jpg',
    'Traditional' => 'images/a3.jpg',
    'Sacred Art' => 'images/81PaiYiohaL._SY679_.jpg',
    'Photography' => 'images/b3.jpg',
];
$catCountsRaw = $conn->query('SELECT category, COUNT(*) AS cnt FROM artworks GROUP BY category')->fetchAll();
$catCounts = [];
foreach ($catCountsRaw as $r) {
    $catCounts[$r['category']] = (int)$r['cnt'];
}

$heroPayload = array_map(
    fn($a) => ['title' => $a['title'], 'image_url' => $a['image_url']],
    array_slice($featured, 0, 3)
);

include __DIR__ . '/includes/header.php';
?>

<main id="main-content">
    <!-- Hero with interactive Three.js installation -->
    <section class="container hero">
        <div class="hero-copy">
            <span class="eyebrow">Colombo &amp; virtual exhibition</span>
            <h1 class="hero-title">Quiet space for <em>timeless</em> Sri Lankan art</h1>
            <p class="hero-subtitle">Original canvases, sacred iconography, and fine-art photography from Sri Lanka — explore every piece in 2D or step inside our minimalist 3D viewing room.</p>

            <div class="hero-cta-row">
                <a href="gallery-3d.php" class="btn-pill btn-pill-dark">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                        <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                        <line x1="12" y1="22.08" x2="12" y2="12"></line>
                    </svg>
                    Enter 3D gallery
                </a>
                <a href="artwork.php" class="btn-pill btn-pill-outline">Browse collection <span aria-hidden="true">→</span></a>
            </div>

            <div class="hero-stats">
                <div>
                    <span class="hero-stat-num"><?= $totalWorks ?></span>
                    <span class="hero-stat-label">Curated works</span>
                </div>
                <div>
                    <span class="hero-stat-num"><?= $totalArtists ?></span>
                    <span class="hero-stat-label">Featured artists</span>
                </div>
                <div>
                    <span class="hero-stat-num">3D</span>
                    <span class="hero-stat-label">Virtual viewing room</span>
                </div>
            </div>
        </div>

        <div class="hero-stage" aria-label="Interactive 3D artwork showcase">
            <canvas id="hero-canvas" class="hero-canvas"></canvas>
            <div class="hero-stage-hint">
                <span class="hero-stage-badge"><span class="pulse-dot"></span> Live 3D preview</span>
                <span>Drag to rotate</span>
            </div>
        </div>
    </section>

    <!-- Featured works -->
    <section class="section section-featured" aria-labelledby="featured-heading">
        <div class="container">
            <div class="section-head">
                <div class="section-head-stack">
                    <span class="eyebrow">Curator’s selection</span>
                    <h2 class="section-heading" id="featured-heading">Featured works</h2>
                </div>
                <a href="artwork.php" class="text-link">View all <?= $totalWorks ?> works <span aria-hidden="true">→</span></a>
            </div>

            <div class="artwork-grid">
                <?php foreach ($featured as $art): ?>
                    <?php include __DIR__ . '/includes/art_card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Categories -->
    <section class="section section-alt" aria-labelledby="disciplines-heading">
        <div class="container">
            <div class="section-head">
                <div class="section-head-stack">
                    <span class="eyebrow">Departments</span>
                    <h2 class="section-heading" id="disciplines-heading">Browse by discipline</h2>
                </div>
                <p class="section-lead">Four rooms spanning bold contemporary abstraction, regional folk heritage, sacred motifs, and architectural photography.</p>
            </div>

            <div class="category-grid">
                <?php foreach (gallery_categories() as $cat): ?>
                    <a href="artwork.php?category=<?= urlencode($cat) ?>" class="category-tile reveal">
                        <img src="<?= e($catCovers[$cat] ?? 'images/a2.jpg') ?>" alt="" loading="lazy" decoding="async">
                        <div class="category-tile-content">
                            <span class="category-tile-count"><?= $catCounts[$cat] ?? 0 ?> works</span>
                            <div class="category-tile-row">
                                <h3><?= e($cat) ?></h3>
                                <span class="category-tile-arrow" aria-hidden="true">↗</span>
                            </div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 3D Virtual Gallery Promo -->
    <section class="section" aria-labelledby="virtual-heading">
        <div class="container gallery-banner">
            <div class="gallery-banner-media reveal">
                <img src="images/b3.jpg" alt="Minimalist museum interior with framed artworks" loading="lazy" decoding="async">
                <span class="gallery-banner-pill"><span class="pulse-dot" aria-hidden="true"></span> Three.js · WebGL</span>
            </div>
            <div class="gallery-banner-copy reveal">
                <span class="eyebrow">Virtual viewing room</span>
                <h2 id="virtual-heading">Walk the gallery from anywhere</h2>
                <p>See every piece hung to its true aspect ratio on warm plaster walls under soft gallery light. Select a frame to step closer, or switch between daylight and evening.</p>
                <ul class="feature-list">
                    <li>True-scale framed canvases</li>
                    <li>Daylight &amp; evening lighting</li>
                    <li>Click-to-focus camera</li>
                    <li>Works offline with local Three.js</li>
                </ul>
                <a href="gallery-3d.php" class="btn-pill btn-pill-dark">Launch 3D room <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>

    <!-- Visit & General Inquiry -->
    <section class="section section-alt" id="visit" aria-labelledby="visit-heading">
        <div class="container visit-grid">
            <div class="visit-copy reveal">
                <span class="eyebrow">Private viewing</span>
                <h2 class="section-heading" id="visit-heading">Commission, acquire, or arrange a visit</h2>
                <p class="section-lead">Our curators help private collectors, architects, and hospitality spaces with framing, provenance, and insured worldwide shipping.</p>
                <div class="spec-list visit-specs">
                    <div>
                        <span class="spec-label">Colombo gallery</span>
                        <span class="spec-value">42 Ward Place, Colombo 07</span>
                    </div>
                    <div>
                        <span class="spec-label">Opening hours</span>
                        <span class="spec-value">Tue – Sun, 10:00 – 19:00</span>
                    </div>
                    <div>
                        <span class="spec-label">Email</span>
                        <span class="spec-value"><a href="mailto:hello@serendibgallery.lk">hello@serendibgallery.lk</a></span>
                    </div>
                    <div>
                        <span class="spec-label">Telephone</span>
                        <span class="spec-value"><a href="tel:+94112694810">+94 11 269 4810</a></span>
                    </div>
                </div>
                <div class="visit-links">
                    <a href="artwork.php" class="text-link">Browse the collection <span aria-hidden="true">→</span></a>
                    <a href="gallery-3d.php" class="text-link">Visit in 3D <span aria-hidden="true">→</span></a>
                </div>
            </div>

            <div class="visit-card reveal">
                <span class="eyebrow">Write to us</span>
                <h3>Send a note</h3>
                <p class="visit-card-sub">We reply to every collector, artist, and press inquiry within one business day.</p>
                <form class="form-stack" data-inquiry-form>
                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                    <div data-form-status aria-live="polite"></div>
                    <div class="form-row-2">
                        <div class="field">
                            <label for="inq-name">Full name</label>
                            <input id="inq-name" type="text" name="name" placeholder="Amaya Senanayake" autocomplete="name" maxlength="100" required>
                        </div>
                        <div class="field">
                            <label for="inq-email">Email</label>
                            <input id="inq-email" type="email" name="email" placeholder="you@domain.com" autocomplete="email" maxlength="190" required>
                        </div>
                    </div>
                    <div class="field">
                        <label for="inq-msg">Message</label>
                        <textarea id="inq-msg" name="message" placeholder="Tell us about an artwork or viewing date you have in mind…" maxlength="2000" required></textarea>
                    </div>
                    <button type="submit" class="btn-pill btn-pill-dark">Send inquiry <span aria-hidden="true">→</span></button>
                </form>
            </div>
        </div>
    </section>
</main>

<?php
$extraScripts = '<script>window.HERO_ARTWORKS = ' . json_encode($heroPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>' .
    '<script type="module" src="js/hero-scene.js"></script>';
include __DIR__ . '/includes/footer.php';
?>
