<?php
/**
 * SocialWave – Post Card Partial v2.0
 * Variables: $post (array), $cu (current user), $db (PDO)
 */
$postImages   = !empty($post['images']) ? json_decode($post['images'], true) : [];
$likeCount    = getPostLikeCount($post['id']);
$commentCount = getCommentCount($post['id']);
$shareCount   = getShareCount($post['id']);
$userLiked    = isLoggedIn() ? userLikedPost($post['id'], $cu['id']) : false;
$isOwner      = isLoggedIn() && $cu['id'] == $post['user_id'];
$content      = $post['content'];
$shortContent = mb_strlen($content) > 220;
$truncated    = mb_substr($content, 0, 220);
?>
<div class="card post-card" id="post-<?= $post['id'] ?>">

  <!-- Header -->
  <div class="post-header">
    <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($post['user_slug']) ?>">
      <?php
        $postUser = ['full_name'=>$post['full_name'],'avatar_path'=>$post['avatar_path'],'initials'=>$post['initials'],'avatar_color'=>$post['avatar_color']];
        echo avatarHtml($postUser, '44px');
      ?>
    </a>
    <div class="post-meta">
      <a href="<?= BASE_URL ?>/pages/profile.php?u=<?= e($post['user_slug']) ?>" class="username"><?= e($post['full_name']) ?></a>
      <?php if ($post['user_id'] != $cu['id']): ?>
      <button class="message-btn" onclick="openChatWith(<?= $post['user_id'] ?>, '<?= e(addslashes($post['full_name'])) ?>')" title="Message" style="margin-left:8px; background:none; border:none; color:var(--primary); cursor:pointer; font-size:14px;"><i class="fas fa-comment-dots"></i></button>
      <?php endif; ?>
      <div class="post-time">
        @<?= e($post['username']) ?> &nbsp;·&nbsp; <?= timeAgo($post['created_at']) ?>
        <?php if ($post['is_private']): ?>
          &nbsp;<i class="fas fa-lock" title="Private" style="color:var(--primary);font-size:11px;"></i>
        <?php endif; ?>
        <?php if ($post['is_draft']): ?>
          &nbsp;<span class="privacy-badge badge-draft">Draft</span>
        <?php endif; ?>
      </div>
    </div>

    <!-- 3-dot menu -->
    <div class="post-menu">
      <button class="post-menu-btn" onclick="togglePostMenu(<?= $post['id'] ?>)" title="More options">
        <i class="fas fa-ellipsis-h"></i>
      </button>
      <div class="post-dropdown" id="postMenu-<?= $post['id'] ?>">
        <?php if ($isOwner): ?>
          <button onclick="window.location='<?= BASE_URL ?>/pages/edit_post.php?id=<?= $post['id'] ?>'">
            <i class="fas fa-pencil-alt"></i> Edit Post
          </button>
          <button onclick="hidePost(<?= $post['id'] ?>)">
            <i class="fas fa-eye-slash"></i> Hide from Feed
          </button>
          <button onclick="closeComments(<?= $post['id'] ?>)">
            <i class="fas fa-comment-slash"></i> Close Comments
          </button>
          <button onclick="deletePost(<?= $post['id'] ?>)" class="danger">
            <i class="fas fa-trash-alt"></i> Delete Post
          </button>
        <?php else: ?>
          <button onclick="reportPost(<?= $post['id'] ?>)">
            <i class="fas fa-flag"></i> Report
          </button>
          <button onclick="hidePost(<?= $post['id'] ?>)">
            <i class="fas fa-eye-slash"></i> Hide from Feed
          </button>
        <?php endif; ?>
        <button onclick="sharePost(<?= $post['id'] ?>, '<?= e($post['slug']) ?>', '<?= e(addslashes($post['title'] ?: mb_substr($post['content'], 0, 60))) ?>')">
          <i class="fas fa-link"></i> Copy Link
        </button>
        <button onclick="toggleBookmark(<?= $post['id'] ?>, this)">
          <i class="far fa-bookmark"></i> Bookmark
        </button>
      </div>
    </div>
  </div>

  <!-- Body -->
  <div class="post-body">
    <?php if (!empty($post['title'])): ?>
    <h3 class="post-title"><?= e($post['title']) ?></h3>
    <?php endif; ?>

    <?php if ($shortContent): ?>
    <p class="post-content post-content-preview"><?= nl2br(e($truncated)) ?>…
      <button class="see-more-btn">see more</button>
    </p>
    <p class="post-content post-content-full hidden"><?= nl2br(e($content)) ?>
      <button class="see-more-btn">see less</button>
    </p>
    <?php else: ?>
    <p class="post-content"><?= nl2br(e($content)) ?></p>
    <?php endif; ?>

    <!-- Link Preview -->
    <?php
    if (!empty($post['link_preview'])) {
        $lp = json_decode($post['link_preview'], true);
        if ($lp) {
            echo '<a href="' . e($lp['url']) . '" class="link-preview" target="_blank" rel="noopener noreferrer">';
            if (!empty($lp['image'])) echo '<img src="' . e($lp['image']) . '" alt="">';
            echo '<div class="link-preview-body"><div class="link-preview-title">' . e($lp['title']) . '</div>';
            echo '<div class="link-preview-url"><i class="fas fa-external-link-alt" style="font-size:11px;"></i> ' . e(parse_url($lp['url'], PHP_URL_HOST)) . '</div></div></a>';
        }
    }
    ?>
  </div>

  <!-- Images Slider -->
  <?php if (!empty($postImages)): ?>
  <div class="post-images" data-slider id="slider-<?= $post['id'] ?>">
    <div class="slider-track">
      <?php foreach ($postImages as $idx => $img): ?>
      <img src="<?= BASE_URL ?>/uploads/posts/<?= e($img) ?>" 
           alt="<?= e($post['alt_text'] ?? 'Post image') ?>" 
           loading="lazy"
           onclick="openIv(<?= $post['id'] ?>, <?= $idx ?>)"
           data-post-id="<?= $post['id'] ?>"
           data-post-slug="<?= e($post['slug']) ?>"
           data-author-name="<?= e($post['full_name']) ?>"
           data-author-slug="<?= e($post['user_slug']) ?>"
           data-post-time="<?= timeAgo($post['created_at']) ?>"
           data-liked="<?= $userLiked ? '1' : '0' ?>"
           data-author-avatar-html="<?= e(avatarHtml($postUser, '34px')) ?>">
      <?php endforeach; ?>
    </div>
    <?php if (count($postImages) > 1): ?>
    <button class="slider-btn prev"><i class="fas fa-chevron-left"></i></button>
    <button class="slider-btn next"><i class="fas fa-chevron-right"></i></button>
    <div class="slider-dots">
      <?php for ($di = 0; $di < count($postImages); $di++): ?>
      <button class="slider-dot <?= $di === 0 ? 'active' : '' ?>"></button>
      <?php endfor; ?>
    </div>
    <?php endif; ?>
  </div>
  <?php endif; ?>

  <!-- Actions -->
  <div class="post-actions">
    <div class="reaction-container">
      <button class="action-btn <?= $userLiked ? 'liked' : '' ?>" onclick="toggleLike(<?= $post['id'] ?>, this)" title="Like">
        <i class="<?= $userLiked ? 'fas' : 'far' ?> fa-heart"></i>
        <span class="like-count"><?= formatCount($likeCount) ?></span>
      </button>
      <div class="reaction-picker" style="display:none;">
        <span onclick="reactToPost(<?= $post['id'] ?>, 'like', this)" title="Like">👍</span>
        <span onclick="reactToPost(<?= $post['id'] ?>, 'love', this)" title="Love">❤️</span>
        <span onclick="reactToPost(<?= $post['id'] ?>, 'haha', this)" title="Haha">😂</span>
        <span onclick="reactToPost(<?= $post['id'] ?>, 'wow', this)" title="Wow">😮</span>
        <span onclick="reactToPost(<?= $post['id'] ?>, 'sad', this)" title="Sad">😢</span>
        <span onclick="reactToPost(<?= $post['id'] ?>, 'angry', this)" title="Angry">😡</span>
      </div>
    </div>
    <button class="action-btn" onclick="toggleComments(<?= $post['id'] ?>)" title="Comment">
      <i class="far fa-comment"></i>
      <span data-post-comments="<?= $post['id'] ?>"><?= formatCount($commentCount) ?></span>
    </button>
    <button class="action-btn" onclick="sharePost(<?= $post['id'] ?>, '<?= e($post['slug']) ?>', '<?= e(addslashes(truncate($post['title'] ?: $post['content']))) ?>')" title="Share">
      <i class="fas fa-share-alt"></i>
      <span><?= formatCount($shareCount) ?></span>
    </button>
    <button class="action-btn" style="flex:0;padding:8px 12px;" title="<?= formatCount($post['views']) ?> views">
      <i class="far fa-eye"></i>
      <span><?= formatCount($post['views']) ?></span>
    </button>
  </div>

  <!-- Comments -->
  <?php if (!$post['comments_closed']): ?>
  <div class="comments-section hidden" id="comments-<?= $post['id'] ?>">
    <div class="comment-input-wrap">
      <?= avatarHtml($cu, '38px') ?>
      <div class="comment-textarea-wrap">
        <textarea class="comment-text-input" placeholder="Write a comment..." rows="1"></textarea>
        <!-- Global Emoji Picker for Comments -->
        <div class="sw-emoji-picker-mini" id="emojiPicker-<?= $post['id'] ?>" style="display:none;">
          <?php foreach (['😊','❤️','😂','🔥','👏','😍','🙌','✨','💯','🎉','😢','💪','🤔','🙄','😮','😭','🥳','😎'] as $em): ?>
          <span class="emoji-btn" onclick="insertEmoji('<?= $em ?>', this.closest('.comment-textarea-wrap').querySelector('textarea'))"><?= $em ?></span>
          <?php endforeach; ?>
        </div>
        <button class="comment-emoji-trigger" title="Emoji" type="button" onclick="toggleMiniEmojiPicker(<?= $post['id'] ?>)">
          <i class="far fa-smile"></i>
        </button>
      </div>
      <button class="comment-send-btn" onclick="submitComment(<?= $post['id'] ?>)" title="Post comment">
        <i class="fas fa-paper-plane"></i>
      </button>
    </div>
    <div class="comments-list"></div>
  </div>
  <?php else: ?>
  <div class="comments-closed-note">
    <i class="fas fa-ban"></i> Comments are closed for this post.
  </div>
  <?php endif; ?>

</div>
