<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$error = '';
$oldUsername = '';
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try creating your account again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $oldUsername = $username;
        $oldEmail = $email;

        if (strlen($username) < 2 || strlen($username) > 80) {
            $error = 'Please enter a display name between 2 and 80 characters.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            $error = 'Please enter a valid email address.';
        } elseif (strlen($password) < 6 || strlen($password) > 72) {
            $error = 'Password must be between 6 and 72 characters long.';
        } else {
            $exists = $conn->prepare('SELECT id FROM users WHERE LOWER(email) = LOWER(?)');
            $exists->execute([$email]);
            if ($exists->fetch()) {
                $error = 'An account with this email already exists. Try signing in instead.';
            } else {
                try {
                    $hash = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $conn->prepare('INSERT INTO users (username, email, password, role) VALUES (?, ?, ?, ?)');
                    $stmt->execute([$username, $email, $hash, 'member']);
                    header('Location: login.php?signup=success');
                    exit;
                } catch (PDOException $e) {
                    error_log('Gallery signup failed: ' . $e->getMessage());
                    $error = 'An account with this email already exists. Try signing in instead.';
                }
            }
        }
    }
}

$pageTitle = 'Join — Serendib Gallery';
$pageDescription = 'Create a Serendib Gallery account to save favorite artworks, contact the curators, and submit your own work.';
$activeNav = 'signup';
$bodyClass = 'page-auth';
include __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="auth-section">
    <div class="auth-visual">
        <img src="images/cc2.jpg" alt="Amber Moon and Songbirds painting by Kasun Wickramasinghe" decoding="async">
        <div class="auth-visual-caption">
            <blockquote>“Every canvas is a quiet conversation between light and memory.”</blockquote>
            <span>Amber Moon &amp; Songbirds · Kasun Wickramasinghe</span>
        </div>
    </div>

    <div class="auth-panel">
        <div class="auth-box">
            <span class="eyebrow">Collector &amp; artist account</span>
            <h1>Join the gallery</h1>
            <p>Keep your favorite works close, start a conversation with our curators, and share new pieces with the collection.</p>

            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="signup.php" class="form-stack">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <div class="field">
                    <label for="username">Display name</label>
                    <input type="text" id="username" name="username" value="<?= e($oldUsername) ?>" placeholder="Your name" autocomplete="name" minlength="2" maxlength="80" required>
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= e($oldEmail) ?>" placeholder="you@domain.com" autocomplete="email" maxlength="190" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="At least 6 characters" autocomplete="new-password" minlength="6" maxlength="72" required>
                    <span class="field-hint">Use 6–72 characters. You can change this later.</span>
                </div>
                <button type="submit" class="btn-pill btn-pill-dark btn-block">Create account <span aria-hidden="true">→</span></button>
            </form>

            <?php $googleAction = 'signup_with'; include __DIR__ . '/includes/google_signin.php'; ?>

            <p class="auth-footer-note">Already have an account? <a href="login.php">Sign in</a></p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
