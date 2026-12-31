# Hosting & Google Sign-In Setup Guide

## 1. Can this project be hosted on GitHub Pages?
**No** — GitHub Pages (`username.github.io`) only serves static HTML/CSS/JS files. Because Serendib Gallery uses **PHP + SQLite** (authentication, Google Sign-In token verification, likes, inquiries, and artwork uploads), you should:

1. **Store the source code on GitHub** (`https://github.com/Thinurathewnath/art-gallery`).
2. **Deploy the live app using a PHP/Docker host** connected to that GitHub repository — using your **GitHub Student Developer Pack (Pro)** benefits:
   - **Azure for Students** ($100 free credit, **no credit card required** for 18+; App Service / Linux VM supports PHP & Docker with persistent storage for `art_gallery.db`).
   - **Heroku** ($13/month credit for 24 months — $312 total). *Note: Heroku's disk is ephemeral, so SQLite data resets on restart unless migrated to Heroku Postgres.*
   - **Render / Railway** — Connect your GitHub repo and deploy with the included `Dockerfile`. Set a persistent disk mounted at `/data` so `art_gallery.db` survives redeploys.
   - **Free custom domain** (`.me` via Namecheap, `.tech`, etc.) included with GitHub Student Developer Pack.

## 2. Enable Google Sign-In
1. Go to **Google Cloud Console** → **APIs & Services** → **Credentials** (`https://console.cloud.google.com/apis/credentials`).
2. Configure the **OAuth consent screen** (External → App name: *Serendib Gallery* → add your email).
3. Click **Create Credentials → OAuth client ID → Web application**.
4. Under **Authorized JavaScript origins**, add:
   - Local development: `http://127.0.0.1:8080` and `http://localhost:8080`
   - Production: `https://your-live-domain.com`
5. Copy the generated **Client ID** (`xxxxx.apps.googleusercontent.com`).
6. Set it in one of two ways:
   - **Local:** Copy `google-config.example.php` to `google-config.php` (git-ignored) and paste your Client ID into `define('GOOGLE_CLIENT_ID', '...');`.
   - **Production (Render/Railway/Azure/DigitalOcean):** Set environment variable `GOOGLE_CLIENT_ID` to your Client ID.

*(No Client Secret is needed because Google Identity Services signs ID tokens and `google-auth.php` verifies them server-side against Google's tokeninfo endpoint.)*

## 3. Push to GitHub (Commands)
```powershell
cd C:\Users\USER\Desktop\art-gallery
git init
git add .
git commit -m "Initial commit: Serendib Gallery with Three.js & Google Sign-In"
git branch -M main
git remote add origin https://github.com/Thinurathewnath/art-gallery.git
git push -u origin main
```
*(Create an empty repository named `art-gallery` at `https://github.com/new` first.)*
