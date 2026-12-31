<?php
$activeNav = $activeNav ?? '';
$user = function_exists('current_user') ? current_user() : null;
$navItems = [
    ['id' => 'home', 'label' => 'Home', 'href' => 'index.php'],
    ['id' => 'collection', 'label' => 'Collection', 'href' => 'artwork.php'],
    ['id' => 'gallery3d', 'label' => '3D Gallery', 'href' => 'gallery-3d.php'],
];

$initial = '';
if ($user) {
    $name = trim($user['username']);
    $initial = function_exists('mb_substr') ? mb_substr($name, 0, 1) : substr($name, 0, 1);
    $initial = function_exists('mb_strtoupper') ? mb_strtoupper($initial) : strtoupper($initial);
}
?>
<header class="site-header" id="site-header">
    <div class="container nav-inner">
        <a class="brand-mark" href="index.php" aria-label="Serendib Gallery home">
            <span class="brand-dot" aria-hidden="true"></span>
            <span>Serendib <em>Gallery</em></span>
        </a>

        <button class="nav-toggle" id="nav-toggle" type="button" aria-label="Open menu" aria-expanded="false" aria-controls="primary-nav">
            <span></span>
            <span></span>
        </button>

        <nav class="primary-nav" id="primary-nav" aria-label="Main navigation">
            <ul class="nav-links">
                <?php foreach ($navItems as $item): ?>
                    <li>
                        <a href="<?= e($item['href']) ?>" class="nav-link <?= $activeNav === $item['id'] ? 'is-active' : '' ?>" <?= $activeNav === $item['id'] ? 'aria-current="page"' : '' ?>>
                            <?= e($item['label']) ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <div class="nav-actions">
                <?php if ($user): ?>
                    <a href="profile.php" class="account-chip <?= $activeNav === 'profile' ? 'is-active' : '' ?>" <?= $activeNav === 'profile' ? 'aria-current="page"' : '' ?>>
                        <span class="account-avatar" aria-hidden="true"><?= e($initial) ?></span>
                        <span class="account-name"><?= e($user['username']) ?></span>
                    </a>
                    <form method="post" action="logout.php" class="logout-form">
                        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                        <button type="submit" class="btn-link-subtle">Log out</button>
                    </form>
                <?php else: ?>
                    <a href="login.php" class="nav-link <?= $activeNav === 'login' ? 'is-active' : '' ?>" <?= $activeNav === 'login' ? 'aria-current="page"' : '' ?>>Sign in</a>
                    <a href="signup.php" class="btn-pill btn-pill-dark">Join the gallery</a>
                <?php endif; ?>
            </div>
        </nav>
    </div>
</header>
<button class="nav-scrim" type="button" data-nav-close aria-label="Close menu" hidden></button>
