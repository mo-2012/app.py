<?php
/**
 * Core helpers.
 * current_user()/require_login() now read the local session, which is
 * populated by session_login.php after a Supabase Auth OAuth round-trip.
 */

function e($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function json_out(array $data): void {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    if (!empty($_SESSION['user_cache']) && $_SESSION['user_cache']['id'] === $_SESSION['user_id']) {
        return $_SESSION['user_cache'];
    }
    $user = sb_select_one('users', ['id' => 'eq.' . (int)$_SESSION['user_id']]);
    if ($user) $_SESSION['user_cache'] = $user;
    return $user;
}

function require_login(): void {
    if (!current_user()) {
        header('Location: ' . SITE_URL . '/login.php');
        exit;
    }
}

function badge_html(string $tier): string {
    if ($tier === 'elite') return '<span class="badge badge-elite" title="Elite">&#9813;</span>';
    if ($tier === 'verified') return '<span class="badge badge-verified" title="Verified">&#10003;</span>';
    return '';
}

function time_ago(string $datetime): string {
    $diff = time() - strtotime($datetime . ' UTC');
    if ($diff < 60) return 'now';
    if ($diff < 3600) return floor($diff / 60) . 'm';
    if ($diff < 86400) return floor($diff / 3600) . 'h';
    if ($diff < 2592000) return floor($diff / 86400) . 'd';
    return date('M j', strtotime($datetime));
}

function update_verified_tier(int $userId): void {
    $count = count(sb_select('follows', ['following_id' => 'eq.' . $userId], 'id'));
    $tier = 'none';
    if ($count >= TIER_ELITE_THRESHOLD) $tier = 'elite';
    elseif ($count >= TIER_VERIFIED_THRESHOLD) $tier = 'verified';
    sb_update('users', ['id' => 'eq.' . $userId], ['followers_count' => $count, 'verified_tier' => $tier]);
}

function update_following_count(int $userId): void {
    $count = count(sb_select('follows', ['follower_id' => 'eq.' . $userId], 'id'));
    sb_update('users', ['id' => 'eq.' . $userId], ['following_count' => $count]);
}
