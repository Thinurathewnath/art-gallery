<?php
require_once __DIR__ . '/config.php';

if (!empty($_SESSION['user_id'])) {
    header('Location: profile.php');
    exit;
}

$error = '';
$signupSuccess = isset($_GET['signup']) && $_GET['signup'] === 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf'] ?? null)) {
        $error = 'Your session expired. Please try signing in again.';
    } else {
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        $stmt = $conn->prepare('SELECT * FROM users WHERE LOWER(email) = LOWER(?)');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'] ?? 'member';
            unset($_SESSION['csrf_token']);
            header('Location: profile.php');
            exit;
        } else {
            $error = 'Those sign-in details didn’t match. Please check your email and password.';
        }
    }
}

$pageTitle = 'Sign in — Serendib Gallery';
$pageDescription = 'Sign in to your Serendib Gallery account to manage saved works, inquiries, and artwork submissions.';
$activeNav = 'login';
$bodyClass = 'page-auth';
include __DIR__ . '/includes/header.php';
?>

<main id="main-content" class="auth-section">
    <div class="auth-visual">
        <img src="images/b2.jpg" alt="Warm sunlit gallery hallway with framed artworks" decoding="async">
        <div class="auth-visual-caption">
            <blockquote>“Art washes away from the soul the dust of everyday life.”</blockquote>
            <span>Serendib Gallery · Colombo</span>
        </div>
    </div>

    <div class="auth-panel">
        <div class="auth-box">
            <span class="eyebrow">Member access</span>
            <h1>Welcome back</h1>
            <p>Sign in to keep your saved works, collector inquiries, and submissions in one calm place.</p>

            <?php if ($signupSuccess): ?>
                <div class="alert alert-success" role="status">Your account is ready. Sign in below to enter the gallery.</div>
            <?php endif; ?>
            <?php if ($error): ?>
                <div class="alert alert-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php" class="form-stack">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <div class="field">
                    <label for="email">Email address</label>
                    <input type="email" id="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="demo@example.com" autocomplete="email" maxlength="190" required>
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password" placeholder="Enter your password" autocomplete="current-password" maxlength="72" required>
                </div>
                <button type="submit" class="btn-pill btn-pill-dark btn-block">Sign in <span aria-hidden="true">→</span></button>
            </form>

            <?php $googleAction = 'signin_with'; include __DIR__ . '/includes/google_signin.php'; ?>

            <div class="demo-hint">
                <span>Demo curator: <strong>demo@example.com</strong> / <strong>demo123</strong></span>
                <button type="button" class="demo-fill" data-demo-fill>Fill demo login</button>
            </div>

            <p class="auth-footer-note">New to Serendib Gallery? <a href="signup.php">Create an account</a></p>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
