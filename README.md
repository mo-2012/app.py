# GameVault — setup on InfinityFree

A PHP + MySQL social platform for gaming memes (Roblox, PUBG, Free Fire, etc.)
with Discord/Google login, posts, likes, follows, comments, verified badges
(1,000 / 10,000 followers), light/dark mode, and English/Arabic/Spanish support.

## 1. Upload the files

1. Log in to your InfinityFree control panel.
2. Open **File Manager** (or use an FTP client like FileZilla with the credentials
   shown in your control panel).
3. Upload everything in this folder into `htdocs/` (the web root).

## 2. Create the database

1. In the control panel, go to **MySQL Databases** and create a new database.
2. Note the **hostname**, **database name**, **username**, and **password** shown.
3. Open **phpMyAdmin**, select your new database, go to the **Import** tab,
   and upload `schema.sql`.

## 3. Configure the app

Open `config.php` and fill in:
- `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` — from step 2

`SITE_URL` is auto-detected from your domain, so you don't need to edit it —
this is also why, if the site ever loads with no styling at all, the first
thing to check is that steps 1–2 above are actually done (missing CSS/JS
almost always means a DB connection error is happening before the page can
finish loading, not a design problem).

## 4. Set up Discord login

1. Go to https://discord.com/developers/applications → **New Application**.
2. Under **OAuth2 → General**, copy the **Client ID** and **Client Secret** into
   `config.php` (`DISCORD_CLIENT_ID`, `DISCORD_CLIENT_SECRET`).
3. Under **OAuth2 → Redirects**, add:
   `https://yoursite.epizy.com/oauth/discord_callback.php`

## 5. Set up Google login

1. Go to https://console.cloud.google.com/apis/credentials → **Create Credentials
   → OAuth client ID** → Web application.
2. Add this to **Authorized redirect URIs**:
   `https://yoursite.epizy.com/oauth/google_callback.php`
3. Copy the **Client ID** and **Client Secret** into `config.php`
   (`GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`).

## 6. One thing to test early

Free hosting plans sometimes restrict outbound connections from PHP (the
`curl_init` calls in `oauth/discord_callback.php` and `oauth/google_callback.php`
need to reach `discord.com` and `google.com` directly). Test login with both
providers right after deployment — if either OAuth exchange fails with a cURL
error, check InfinityFree's current outbound-connection policy for your plan
(or ask their support forum), since this is the one part of the stack their
free tier doesn't fully guarantee.

## Known limits of InfinityFree's free tier to plan around

- **30,000 requests/day** and a **30,000 inode** file cap — fine for testing
  and early users, but you'll want to move to paid hosting (or the free
  Vercel + Supabase route) once you get real traffic.
- **No SSH access** — all deployment is via FTP/File Manager.
- **No cron jobs guaranteed on free tier** — this app avoids needing one by
  recalculating verified badges instantly on every follow/unfollow instead
  of on a schedule.

## Troubleshooting: page loads but has no styling

1. Open the page, right-click → **View Page Source**, and find the `<link ... style.css>`
   line near the top. Copy that URL into a new browser tab.
   - If you get a **404**, the CSS file didn't upload to the right folder —
     double check `assets/css/style.css` exists under `htdocs/assets/css/` exactly.
   - If you get a **PHP error or blank white page** instead of the site at all,
     that's almost always steps 2–3 (database) not finished yet — check the
     control panel error log, or temporarily add `ini_set('display_errors', 1);
     error_reporting(E_ALL);` to the top of `config.php` to see the real error.
2. Make sure the whole `assets/` folder (with its `css/` and `js/` subfolders)
   was actually uploaded — some FTP clients skip empty-looking folders or
   need "upload directory" rather than "upload files".

## What's included

- `login.php` + `oauth/` — Discord and Google OAuth login
- `index.php` — home feed, filterable by game, with rarity-tinted post cards
- `post_create.php` — create a post (caption + image, tagged by game)
- `like.php`, `follow.php`, `comment.php` — AJAX endpoints for the social actions
- `profile.php` — user profile with follow button and post grid
- `includes/functions.php` → `update_verified_tier()` — the badge logic
  (1,000 followers → Verified, 10,000 → Elite)
- `assets/css/style.css` — light/dark theme (auto-detected + toggle, saved in
  the browser)
- `lang/en.php`, `lang/ar.php`, `lang/es.php` — add more by copying the
  pattern and adding the code to the `$available` list in `includes/lang.php`
