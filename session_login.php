<?php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$accessToken = $input['access_token'] ?? '';
if (!$accessToken) {
    http_response_code(400);
    echo json_encode(['error' => 'missing_token']);
    exit;
}

// Verify the token with Supabase Auth and fetch the signed-in user's profile
$ch = curl_init(rtrim(SUPABASE_URL, '/') . '/auth/v1/user');
curl_setopt_array($ch, [
    CURLOPT_HTTPHEADER => [
        'apikey: ' . SUPABASE_ANON_KEY,
        'Authorization: Bearer ' . $accessToken,
    ],
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT => 15,
]);
$raw = curl_exec($ch);
$status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

$authUser = json_decode($raw, true);
if ($status !== 200 || empty($authUser['id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'invalid_token']);
    exit;
}

$provider = $authUser['app_metadata']['provider'] ?? 'unknown';
$meta = $authUser['user_metadata'] ?? [];
$displayName = $meta['full_name'] ?? $meta['name'] ?? $meta['user_name'] ?? 'Player';
$avatarUrl = $meta['avatar_url'] ?? $meta['picture'] ?? null;

$baseUsername = preg_replace('/[^a-zA-Z0-9_]/', '', $meta['user_name'] ?? $meta['preferred_username'] ?? strtolower($displayName));
$baseUsername = $baseUsername !== '' ? substr($baseUsername, 0, 24) : ('player' . substr($authUser['id'], 0, 8));

// Find (or create) the local profile row, matched on (provider, provider_id)
$user = sb_select_one('users', [
    'provider' => 'eq.' . $provider,
    'provider_id' => 'eq.' . $authUser['id'],
]);

if (!$user) {
    $username = $baseUsername;
    $suffix = 0;
    while (sb_select_one('users', ['username' => 'eq.' . $username])) {
        $suffix++;
        $username = $baseUsername . $suffix;
    }
    $user = sb_insert('users', [
        'username' => $username,
        'display_name' => $displayName,
        'email' => $authUser['email'] ?? null,
        'avatar_url' => $avatarUrl,
        'provider' => $provider,
        'provider_id' => $authUser['id'],
    ]);
}

if (!$user) {
    http_response_code(500);
    echo json_encode(['error' => 'profile_create_failed']);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_cache'] = $user;
$_SESSION['supabase_access_token'] = $accessToken; // kept in case you later need user-scoped Storage/DB calls

echo json_encode(['redirect' => SITE_URL . '/index.php']);
