<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a href="index.php" class="brand-mark">
                    <span class="brand-dot" aria-hidden="true"></span>
                    <span>Serendib <em>Gallery</em></span>
                </a>
                <p class="footer-copy">A quiet home for contemporary, traditional, and sacred Sri Lankan art — in the gallery and online.</p>
                <a class="footer-email" href="mailto:hello@serendibgallery.lk">hello@serendibgallery.lk</a>
            </div>
            <div class="footer-col">
                <h4>Explore</h4>
                <ul>
                    <li><a href="artwork.php">All artworks</a></li>
                    <li><a href="gallery-3d.php">3D Virtual Gallery</a></li>
                    <li><a href="profile.php">Saved works</a></li>
                    <li><a href="index.php#visit">Visit &amp; inquiries</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Disciplines</h4>
                <ul>
                    <li><a href="artwork.php?category=Contemporary">Contemporary</a></li>
                    <li><a href="artwork.php?category=Traditional">Traditional</a></li>
                    <li><a href="artwork.php?category=Sacred+Art">Sacred Art</a></li>
                    <li><a href="artwork.php?category=Photography">Photography</a></li>
                </ul>
            </div>
            <div class="footer-col footer-visit">
                <h4>Colombo Salon</h4>
                <p class="footer-meta">42 Ward Place, Colombo 07<br>Tue – Sun, 10:00 – 19:00<br><a href="tel:+94112694810">+94 11 269 4810</a></p>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; <?= date('Y') ?> Serendib Gallery</span>
            <span class="footer-credit">Made with PHP, SQLite &amp; Three.js</span>
            <a href="#<?= e($mainId ?? 'main-content') ?>" class="footer-top-link">Back to top <span aria-hidden="true">↑</span></a>
        </div>
    </div>
</footer>

<div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true"></div>

<script>
    window.GALLERY_CSRF = <?= json_encode(csrf_token()) ?>;
</script>
<script src="js/app.js"></script>
<?php if (!empty($extraScripts)): ?>
    <?= $extraScripts ?>
<?php endif; ?>
</body>
</html>
