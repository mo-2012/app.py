<?php
/**
 * GameVault — core config (Supabase edition)
 */

// --- Supabase ---
define('SUPABASE_URL', 'https://miqwcrvjkfbdnqctloor.supabase.co');
define('SUPABASE_ANON_KEY', 'sb_publishable_DPep7gcEbXuu7guozpfOGg_0wpHylAo');
define('SUPABASE_SERVICE_KEY', 'sb_secret_L4Mi95yGrAKVSOGvS5IQeg_oRlsG5oM'); // server-side only — never send this to the browser
define('SUPABASE_STORAGE_BUCKET', 'post-media'); // create this as a PUBLIC bucket in Supabase Storage

// --- Site ---
define('SITE_URL', 'https://gamevault.xo.je');
define('SITE_NAME', 'GameVault');

// --- Follower thresholds for verified tiers ---
define('TIER_VERIFIED_THRESHOLD', 1000);
define('TIER_ELITE_THRESHOLD', 10000);

// --- Uploads (now go to Supabase Storage, not the local filesystem) ---
define('MAX_UPLOAD_BYTES', 5 * 1024 * 1024); // 5MB

date_default_timezone_set('UTC');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/lang.php';
