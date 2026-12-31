<?php
$isLiked = in_array((int)$art['id'], $likedIds ?? [], true);
?>
<article class="art-card reveal" data-category="<?= e($art['category']) ?>" data-title="<?= e(strtolower($art['title'] . ' ' . $art['artist'])) ?>" data-price="<?= (float)$art['price'] ?>" data-likes="<?= (int)$art['likes_count'] ?>" data-year="<?= (int)$art['year'] ?>">
    <div class="art-card-frame">
        <a href="view-artwork.php?id=<?= (int)$art['id'] ?>" class="art-card-media">
            <img src="<?= e($art['image_url']) ?>" alt="<?= e($art['title']) ?> by <?= e($art['artist']) ?>" loading="lazy" decoding="async">
            <span class="art-card-open" aria-hidden="true">View artwork <span>→</span></span>
        </a>
        <span class="art-card-tag"><?= e($art['category']) ?></span>
        <button
            type="button"
            class="like-btn <?= $isLiked ? 'is-liked' : '' ?>"
            data-like-id="<?= (int)$art['id'] ?>"
            aria-pressed="<?= $isLiked ? 'true' : 'false' ?>"
            aria-label="Save <?= e($art['title']) ?>"
            title="<?= $isLiked ? 'Remove from saved works' : 'Save this artwork' ?>"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
            </svg>
        </button>
    </div>
    <div class="art-card-meta">
        <div class="art-card-top">
            <a href="view-artwork.php?id=<?= (int)$art['id'] ?>" class="art-card-title"><?= e($art['title']) ?></a>
            <span class="art-card-price">$<?= number_format((float)$art['price'], 0) ?></span>
        </div>
        <span class="art-card-artist"><?= e($art['artist']) ?></span>
        <div class="art-card-bottom">
            <span><?= e($art['medium']) ?></span>
            <span class="art-card-likes">
                <span data-like-count="<?= (int)$art['id'] ?>"><?= (int)$art['likes_count'] ?></span> saved
            </span>
        </div>
    </div>
</article>
