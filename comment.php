<?php
require_once __DIR__ . '/config.php';

// GET = list comments for a post
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $postId = (int)($_GET['post_id'] ?? 0);
    if (!$postId) json_out(['error' => 'bad_request']);

    $rows = sb_select('comments', ['post_id' => 'eq.' . $postId], '*', 'created_at.asc', 100);

    $userIds = array_values(array_unique(array_column($rows, 'user_id')));
    $usersById = [];
    if ($userIds) {
        foreach (sb_select('users', ['id' => 'in.(' . implode(',', $userIds) . ')']) as $u) {
            $usersById[$u['id']] = $u;
        }
    }

    $comments = array_map(function ($c) use ($usersById) {
        $u = $usersById[$c['user_id']] ?? [];
        return [
            'content' => $c['content'],
            'created_at' => $c['created_at'],
            'username' => $u['username'] ?? '',
            'display_name' => $u['display_name'] ?? '',
            'avatar_url' => $u['avatar_url'] ?? '',
            'verified_tier' => $u['verified_tier'] ?? 'none',
        ];
    }, $rows);

    json_out(['comments' => $comments]);
}

// POST = add a comment
$me = current_user();
if (!$me) json_out(['error' => 'login_required']);

$postId = (int)($_POST['post_id'] ?? 0);
$content = trim($_POST['content'] ?? '');
if (!$postId || $content === '') json_out(['error' => 'bad_request']);
$content = mb_substr($content, 0, 500);

sb_insert('comments', ['post_id' => $postId, 'user_id' => $me['id'], 'content' => $content]);

$count = count(sb_select('comments', ['post_id' => 'eq.' . $postId], 'id'));
sb_update('posts', ['id' => 'eq.' . $postId], ['comments_count' => $count]);

json_out([
    'count' => $count,
    'comment' => [
        'content' => $content,
        'display_name' => $me['display_name'],
        'avatar_url' => $me['avatar_url'],
        'verified_tier' => $me['verified_tier'],
    ],
]);
