<?php
require_once __DIR__ . '/config.php';
$me = current_user();
if (!$me) json_out(['error' => 'login_required']);

$postId = (int)($_POST['post_id'] ?? 0);
if (!$postId) json_out(['error' => 'bad_request']);

$existing = sb_select_one('likes', ['user_id' => 'eq.' . $me['id'], 'post_id' => 'eq.' . $postId]);

if ($existing) {
    sb_delete('likes', ['id' => 'eq.' . $existing['id']]);
    $liked = false;
} else {
    sb_insert('likes', ['user_id' => $me['id'], 'post_id' => $postId]);
    $liked = true;
}

$count = count(sb_select('likes', ['post_id' => 'eq.' . $postId], 'id'));
sb_update('posts', ['id' => 'eq.' . $postId], ['likes_count' => $count]);

json_out(['liked' => $liked, 'count' => $count]);
