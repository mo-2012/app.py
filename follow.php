<?php
require_once __DIR__ . '/config.php';
$me = current_user();
if (!$me) json_out(['error' => 'login_required']);

$targetId = (int)($_POST['user_id'] ?? 0);
if (!$targetId || $targetId === $me['id']) json_out(['error' => 'bad_request']);

$existing = sb_select_one('follows', ['follower_id' => 'eq.' . $me['id'], 'following_id' => 'eq.' . $targetId]);

if ($existing) {
    sb_delete('follows', ['id' => 'eq.' . $existing['id']]);
    $following = false;
} else {
    sb_insert('follows', ['follower_id' => $me['id'], 'following_id' => $targetId]);
    $following = true;
}

// Recalculate counts + verified tier for the person being followed
update_verified_tier($targetId);
update_following_count($me['id']);

$target = sb_select_one('users', ['id' => 'eq.' . $targetId], 'followers_count,verified_tier');

json_out([
    'following' => $following,
    'followers_count' => (int)$target['followers_count'],
    'verified_tier' => $target['verified_tier'],
]);
