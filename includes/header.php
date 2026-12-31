<?php
$pageTitle = $pageTitle ?? 'Serendib Gallery — Sri Lankan Contemporary & Traditional Art';
$pageDescription = $pageDescription ?? 'A modern, minimalist digital gallery celebrating Sri Lankan paintings, sacred art, and fine photography with interactive 3D exhibition spaces.';
$bodyClass = $bodyClass ?? '';
$activeNav = $activeNav ?? '';
$useThree = $useThree ?? false;
$mainId = $mainId ?? 'main-content';
?>
<!DOCTYPE html>
<html lang="en" class="no-js">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDescription) ?>">
    <meta name="theme-color" content="#f8f6f1">
    <meta property="og:type" content="website">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:description" content="<?= e($pageDescription) ?>">
    <link rel="icon" type="image/svg+xml" href="images/favicon.svg">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/styles.css">
    <script>document.documentElement.classList.remove('no-js'); document.documentElement.classList.add('js');</script>
    <?php if ($useThree): ?>
    <script type="importmap">
    {
        "imports": {
            "three": "./js/vendor/three/three.module.js",
            "three/addons/": "./js/vendor/three/"
        }
    }
    </script>
    <?php endif; ?>
</head>
<body class="<?= e($bodyClass) ?>">
<a class="skip-link" href="#<?= e($mainId) ?>">Skip to content</a>
<?php include __DIR__ . '/../navbar.php'; ?>
