<?php
require_once __DIR__ . '/config.php';
$me = current_user();

$username = $_GET['u'] ?? '';
$profileUser = sb_select_one('users', ['username' => 'eq.' . $username]);

if (!$profileUser) {
    require_once __DIR__ . '/includes/header.php';
    echo '<div class="empty-state">User not found.</div>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$isMe = $me && $me['id'] === $profileUser['id'];
$isFollowing = false;
if ($me && !$isMe) {
    $isFollowing = (bool) sb_select_one('follows', [
        'follower_id' => 'eq.' . $me['id'],
        'following_id' => 'eq.' . $profileUser['id'],
    ]);
}

$rawPosts = sb_select('posts', ['user_id' => 'eq.' . $profileUser['id']], '*', 'created_at.desc');
$tagsById = [];
foreach (sb_select('game_tags') as $tag) $tagsById[$tag['id']] = $tag;
$posts = array_map(function ($p) use ($tagsById) {
    $t = $p['game_tag_id'] ? ($tagsById[$p['game_tag_id']] ?? null) : null;
    $p['tag_name'] = $t['name'] ?? null;
    return $p;
}, $rawPosts);

require_once __DIR__ . '/includes/header.php';
?>
<div class="profile-header">
  <img class="avatar-lg" src="<?= e($profileUser['avatar_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed=' . urlencode($profileUser['username'])) ?>" alt="">
  <div class="profile-info">
    <h1><?= e($profileUser['display_name']) ?> <?= badge_html($profileUser['verified_tier']) ?></h1>
    <p class="profile-handle">@<?= e($profileUser['username']) ?></p>
    <?php if ($profileUser['bio']): ?><p class="profile-bio"><?= e($profileUser['bio']) ?></p><?php endif; ?>
    <div class="profile-stats">
      <span><strong><?= (int)$profileUser['followers_count'] ?></strong> <?= e(t('followers')) ?></span>
      <span><strong><?= (int)$profileUser['following_count'] ?></strong> <?= e(t('nav_profile')) ?></span>
    </div>
    <?php if (!$isMe && $me): ?>
      <button class="btn-primary follow-btn" data-user-id="<?= (int)$profileUser['id'] ?>">
        <?= $isFollowing ? e(t('following')) : e(t('follow')) ?>
      </button>
    <?php endif; ?>
  </div>
</div>

<div class="profile-grid">
  <?php foreach ($posts as $post): ?>
    <?php if ($post['media_path']): ?>
      <div class="grid-tile"><img src="<?= e($post['media_path']) ?>" alt="" loading="lazy"></div>
    <?php else: ?>
      <div class="grid-tile grid-tile-text"><?= e(mb_substr($post['caption'], 0, 80)) ?></div>
    <?php endif; ?>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
