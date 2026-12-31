<?php
$googleClientId = gallery_google_client_id();
$googleAction = $googleAction ?? 'signin_with';
$googleBtnLabel = $googleAction === 'signup_with' ? 'Sign up with Google' : 'Continue with Google';
?>
<div class="auth-divider" aria-hidden="true"><span>or</span></div>

<div class="google-auth-wrap" id="google-auth-wrap">
    <?php if ($googleClientId !== ''): ?>
        <div
            id="g_id_onload"
            data-client_id="<?= e($googleClientId) ?>"
            data-context="<?= $googleAction === 'signup_with' ? 'signup' : 'signin' ?>"
            data-ux_mode="popup"
            data-callback="handleGalleryGoogleCredential"
            data-auto_prompt="false"
        ></div>
        <div
            class="g_id_signin"
            data-type="standard"
            data-shape="pill"
            data-theme="outline"
            data-text="<?= e($googleAction) ?>"
            data-size="large"
            data-logo_alignment="left"
            data-width="360"
        ></div>
        <div id="google-auth-status" class="google-auth-status" role="alert" hidden></div>
        <script src="https://accounts.google.com/gsi/client" async defer></script>
        <script>
        window.handleGalleryGoogleCredential = async function (response) {
            const statusEl = document.getElementById('google-auth-status');
            if (statusEl) {
                statusEl.hidden = false;
                statusEl.className = 'google-auth-status';
                statusEl.textContent = 'Signing in with Google…';
            }
            try {
                const res = await fetch('google-auth.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        credential: response.credential,
                        csrf: window.GALLERY_CSRF || <?= json_encode(csrf_token()) ?>,
                    }),
                });
                const data = await res.json();
                if (!res.ok || !data.ok) {
                    throw new Error(data.error || 'Google sign-in failed.');
                }
                window.location.href = data.redirect || 'profile.php';
            } catch (err) {
                if (statusEl) {
                    statusEl.hidden = false;
                    statusEl.className = 'google-auth-status is-error';
                    statusEl.textContent = err.message || 'Could not sign in with Google.';
                }
            }
        };
        </script>
    <?php else: ?>
        <button type="button" class="btn-google-fallback" data-google-setup-toggle aria-expanded="false" aria-controls="google-setup-note">
            <svg width="18" height="18" viewBox="0 0 24 24" aria-hidden="true">
                <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17Z"/>
                <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24Z"/>
                <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14Z"/>
                <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96Z"/>
            </svg>
            <span><?= e($googleBtnLabel) ?></span>
        </button>
        <div id="google-setup-note" class="google-setup-note" hidden>
            Add your Google OAuth <strong>Web Client ID</strong> in <code>google-config.php</code> (copied from <code>google-config.example.php</code>) or as the <code>GOOGLE_CLIENT_ID</code> environment variable, and authorize this origin in Google Cloud Console.
        </div>
        <script>
        document.querySelectorAll('[data-google-setup-toggle]').forEach((btn) => {
            btn.addEventListener('click', () => {
                const note = document.getElementById(btn.getAttribute('aria-controls'));
                if (!note) return;
                const open = note.hidden;
                note.hidden = !open;
                btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
        });
        </script>
    <?php endif; ?>
</div>
