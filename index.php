<?php
require_once __DIR__ . '/config.php';
$me = current_user();

$tags = sb_select('game_tags', [], '*', 'id.asc');

$filterSlug = $_GET['game'] ?? '';
$filters = [];
if ($filterSlug !== '') {
    $tag = sb_select_one('game_tags', ['slug' => 'eq.' . $filterSlug]);
    // If the slug doesn't match any tag, force an empty result instead of showing everything
    $filters['game_tag_id'] = 'eq.' . ($tag['id'] ?? -1);
}

$rawPosts = sb_select('posts', $filters, '*', 'created_at.desc', 50);

// PostgREST needs a separate lookup to "join" related tables without foreign-table embedding set up
$userIds = array_values(array_unique(array_column($rawPosts, 'user_id')));
$usersById = [];
if ($userIds) {
    foreach (sb_select('users', ['id' => 'in.(' . implode(',', $userIds) . ')']) as $u) {
        $usersById[$u['id']] = $u;
    }
}
$tagsById = [];
foreach ($tags as $tag) $tagsById[$tag['id']] = $tag;

$posts = array_map(function ($p) use ($usersById, $tagsById) {
    $u = $usersById[$p['user_id']] ?? [];
    $t = $p['game_tag_id'] ? ($tagsById[$p['game_tag_id']] ?? null) : null;
    $p['username'] = $u['username'] ?? '';
    $p['display_name'] = $u['display_name'] ?? '';
    $p['avatar_url'] = $u['avatar_url'] ?? '';
    $p['verified_tier'] = $u['verified_tier'] ?? 'none';
    $p['tag_name'] = $t['name'] ?? null;
    $p['tag_slug'] = $t['slug'] ?? null;
    return $p;
}, $rawPosts);

$likedPostIds = [];
if ($me) {
    $likedPostIds = array_column(sb_select('likes', ['user_id' => 'eq.' . $me['id']], 'post_id'), 'post_id');
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="feed-layout">
  <aside class="filter-rail">
    <div class="filter-title"><?= e(t('filter_all')) ?></div>
    <a href="<?= SITE_URL ?>/index.php" class="filter-chip <?= $filterSlug === '' ? 'active' : '' ?>">
      <?= e(t('filter_all')) ?>
    </a>
    <?php foreach ($tags as $tag): ?>
      <a href="<?= SITE_URL ?>/index.php?game=<?= e($tag['slug']) ?>"
         class="filter-chip <?= $filterSlug === $tag['slug'] ? 'active' : '' ?>">
        <?= e($tag['name']) ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <section class="feed-col">
    <?php if (!$posts): ?>
      <div class="empty-state"><?= e(t('empty_feed')) ?></div>
    <?php endif; ?>

    <?php foreach ($posts as $post):
      $rarity = 'bronze';
      if ($post['likes_count'] >= 500) $rarity = 'legendary';
      elseif ($post['likes_count'] >= 100) $rarity = 'epic';
      elseif ($post['likes_count'] >= 20) $rarity = 'rare';
      $isLiked = in_array($post['id'], $likedPostIds);
    ?>
      <article class="post-card rarity-<?= $rarity ?>" data-post-id="<?= (int)$post['id'] ?>">
        <div class="post-head">
          <img class="avatar-sm" src="<?= e($post['avatar_url'] ?: 'https://api.dicebear.com/7.x/shapes/svg?seed=' . urlencode($post['username'])) ?>" alt="">
          <div class="post-user">
            <a href="<?= SITE_URL ?>/profile.php?u=<?= e($post['username']) ?>" class="post-username">
              <?= e($post['display_name']) ?>
              <?= badge_html($post['verified_tier']) ?>
            </a>
            <span class="post-meta">
              <?php if ($post['tag_name']): ?><span class="tag-pill"><?= e($post['tag_name']) ?></span><?php endif; ?>
              <span class="dot">&middot;</span>
              <?= e(time_ago($post['created_at'])) ?>
            </span>
          </div>
        </div>

        <?php if ($post['caption']): ?><p class="post-caption"><?= e($post['caption']) ?></p><?php endif; ?>
        <?php if ($post['media_path']): ?>
          <div class="post-media">
            <img src="<?= e($post['media_path']) ?>" alt="" loading="lazy">
          </div>
        <?php endif; ?>

        <div class="post-actions">
          <button class="action-btn like-btn <?= $isLiked ? 'active' : '' ?>" <?= $me ? '' : 'disabled' ?>>
            <span class="ic">&#9829;</span>
            <span class="like-count"><?= (int)$post['likes_count'] ?></span>
          </button>
          <button class="action-btn comment-toggle">
            <span class="ic">&#128172;</span>
            <span class="comment-count"><?= (int)$post['comments_count'] ?></span>
          </button>
        </div>

        <div class="comment-panel" hidden>
          <div class="comment-list"></div>
          <?php if ($me): ?>
            <form class="comment-form">
              <input type="text" name="content" maxlength="500" placeholder="<?= e(t('comment_placeholder')) ?>" required>
              <button type="submit"><?= e(t('comment')) ?></button>
            </form>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </section>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
