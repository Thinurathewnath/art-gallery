<?php
require_once __DIR__ . '/config.php';

$pageTitle = 'Collection — Serendib Gallery';
$pageDescription = 'Browse original Sri Lankan paintings, traditional works, sacred iconography, and fine-art photography in the Serendib Gallery collection.';
$activeNav = 'collection';
$bodyClass = 'page-collection';

$selectedCategory = trim((string)($_GET['category'] ?? 'All'));
$categories = array_merge(['All'], gallery_categories());
if (!in_array($selectedCategory, $categories, true)) {
    $selectedCategory = 'All';
}

$likedIds = get_liked_art_ids($conn);
$artworks = $conn->query('SELECT * FROM artworks ORDER BY featured DESC, id ASC')->fetchAll();
$totalArtworks = count($artworks);

include __DIR__ . '/includes/header.php';
?>

<main id="main-content">
    <section class="page-hero">
        <div class="container">
            <span class="eyebrow">Permanent &amp; seasonal archive</span>
            <div class="page-hero-row">
                <div>
                    <h1>The collection</h1>
                    <p>Original paintings, traditional works, sacred motifs, and limited-edition photography. Filter by discipline, search by artist, or inspect any piece in 3D.</p>
                </div>
                <span class="page-hero-note"><?= $totalArtworks ?> works · <?= count(gallery_categories()) ?> disciplines</span>
            </div>
        </div>
    </section>

    <section class="container collection-body" aria-label="Artwork collection">
        <div class="toolbar">
            <div class="filter-pills" role="group" aria-label="Filter by category">
                <?php foreach ($categories as $cat): ?>
                    <button
                        type="button"
                        class="filter-pill <?= $selectedCategory === $cat ? 'is-active' : '' ?>"
                        data-filter-category="<?= e($cat) ?>"
                        aria-pressed="<?= $selectedCategory === $cat ? 'true' : 'false' ?>"
                    >
                        <?= e($cat) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <div class="toolbar-controls">
                <div class="search-wrap">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input type="search" id="collection-search" class="input-minimal" placeholder="Search title or artist…" aria-label="Search artworks by title or artist" autocomplete="off">
                </div>

                <select id="collection-sort" class="select-minimal" aria-label="Sort artworks">
                    <option value="featured">Curated order</option>
                    <option value="price-asc">Price: low to high</option>
                    <option value="price-desc">Price: high to low</option>
                    <option value="popular">Most saved</option>
                    <option value="newest">Newest year</option>
                </select>
            </div>
        </div>

        <div class="results-row">
            <div class="results-meta" id="results-meta" role="status" aria-live="polite">Showing <?= $totalArtworks ?> works</div>
            <button type="button" class="clear-filters" data-clear-filters hidden>Clear filters</button>
        </div>

        <div class="artwork-grid" id="collection-grid">
            <?php foreach ($artworks as $art): ?>
                <?php include __DIR__ . '/includes/art_card.php'; ?>
            <?php endforeach; ?>
            <div class="empty-state" id="collection-empty" hidden>
                <span class="empty-state-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="11" cy="11" r="7"></circle>
                        <line x1="20" y1="20" x2="16.2" y2="16.2"></line>
                    </svg>
                </span>
                <h3>No matching works</h3>
                <p>Try a different keyword or explore another discipline.</p>
                <button type="button" class="btn-pill btn-pill-outline" data-clear-filters>Show all works</button>
            </div>
        </div>
    </section>
</main>

<?php
$extraScripts = <<<'HTML'
<script>
(() => {
  const grid = document.getElementById('collection-grid');
  if (!grid) return;

  const cards = Array.from(grid.querySelectorAll('.art-card'));
  const pills = Array.from(document.querySelectorAll('[data-filter-category]'));
  const searchInput = document.getElementById('collection-search');
  const sortSelect = document.getElementById('collection-sort');
  const meta = document.getElementById('results-meta');
  const empty = document.getElementById('collection-empty');
  const clearButtons = Array.from(document.querySelectorAll('[data-clear-filters]'));
  const total = cards.length;

  let activeCategory = document.querySelector('[data-filter-category].is-active')?.dataset.filterCategory || 'All';

  function updateUrl() {
    const url = new URL(window.location);
    if (activeCategory === 'All') url.searchParams.delete('category');
    else url.searchParams.set('category', activeCategory);
    window.history.replaceState({}, '', url);
  }

  function applyFilters() {
    const query = (searchInput?.value || '').trim().toLowerCase();
    const sortBy = sortSelect?.value || 'featured';

    const sorted = [...cards].sort((a, b) => {
      if (sortBy === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
      if (sortBy === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
      if (sortBy === 'popular') return Number(b.dataset.likes) - Number(a.dataset.likes);
      if (sortBy === 'newest') return Number(b.dataset.year) - Number(a.dataset.year);
      return 0;
    });

    let visible = 0;
    sorted.forEach((card) => {
      const catMatch = activeCategory === 'All' || card.dataset.category === activeCategory;
      const textMatch = !query || (card.dataset.title || '').includes(query);
      const show = catMatch && textMatch;
      card.style.display = show ? '' : 'none';
      if (show) {
        card.classList.add('is-visible');
        visible += 1;
      }
      grid.appendChild(card);
    });

    if (empty) {
      grid.appendChild(empty);
      empty.hidden = visible !== 0;
    }

    if (meta) {
      const suffix = activeCategory !== 'All' ? ` in ${activeCategory}` : '';
      meta.textContent = visible === total
        ? `Showing ${total} ${total === 1 ? 'work' : 'works'}${suffix}`
        : `Showing ${visible} of ${total} works${suffix}`;
    }

    const hasFilters = activeCategory !== 'All' || query !== '' || sortBy !== 'featured';
    clearButtons.forEach((button) => { button.hidden = !hasFilters; });
  }

  function clearFilters() {
    activeCategory = 'All';
    if (searchInput) searchInput.value = '';
    if (sortSelect) sortSelect.value = 'featured';
    pills.forEach((pill) => {
      const isAll = pill.dataset.filterCategory === 'All';
      pill.classList.toggle('is-active', isAll);
      pill.setAttribute('aria-pressed', isAll ? 'true' : 'false');
    });
    updateUrl();
    applyFilters();
    if (searchInput && activeCategory === 'All') searchInput.focus();
  }

  pills.forEach((pill) => {
    pill.addEventListener('click', () => {
      activeCategory = pill.dataset.filterCategory;
      pills.forEach((p) => {
        const active = p === pill;
        p.classList.toggle('is-active', active);
        p.setAttribute('aria-pressed', active ? 'true' : 'false');
      });
      updateUrl();
      applyFilters();
    });
  });

  searchInput?.addEventListener('input', applyFilters);
  sortSelect?.addEventListener('change', applyFilters);
  clearButtons.forEach((button) => button.addEventListener('click', clearFilters));

  applyFilters();
})();
</script>
HTML;
include __DIR__ . '/includes/footer.php';
?>
