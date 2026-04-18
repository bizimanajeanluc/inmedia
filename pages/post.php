<?php
/**
 * SocialWave – Single Post View
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu = currentUser();
$db = getDB();

$slug = trim($_GET['p'] ?? '');
if (!$slug) { header('Location: ' . BASE_URL . '/index.php'); exit; }

$stmt = $db->prepare("
    SELECT p.*, u.username, u.full_name, u.slug AS user_slug, u.avatar_path, u.initials, u.avatar_color
    FROM posts p JOIN users u ON u.id=p.user_id
    WHERE p.slug = ? LIMIT 1
");
$stmt->execute([$slug]);
$post = $stmt->fetch();
if (!$post) { http_response_code(404); die('<h1>Post not found</h1>'); }
normalizeCommentsClosed($post);

// Increment views
$db->prepare("UPDATE posts SET views=views+1 WHERE id=?")->execute([$post['id']]);

// Comments (threaded)
$cStmt = $db->prepare("
    SELECT c.*, u.username, u.full_name, u.avatar_path, u.initials, u.avatar_color
    FROM comments c JOIN users u ON u.id=c.user_id
    WHERE c.post_id=? AND c.parent_id IS NULL AND c.is_hidden=0
    ORDER BY c.created_at ASC
");
$cStmt->execute([$post['id']]);
$comments = $cStmt->fetchAll();

// Replies
$replies = [];
if ($comments) {
    $cids = array_column($comments, 'id');
    $in   = implode(',', array_map('intval', $cids));
    $rStmt = $db->query("SELECT c.*, u.username, u.full_name, u.avatar_path, u.initials, u.avatar_color FROM comments c JOIN users u ON u.id=c.user_id WHERE c.parent_id IN ($in) AND c.is_hidden=0 ORDER BY c.created_at ASC");
    foreach ($rStmt->fetchAll() as $r) { $replies[$r['parent_id']][] = $r; }
}

$pageTitle = e($post['title'] ?: truncate($post['content'], 60)) . ' – SocialWave';
$pageDesc  = truncate(strip_tags($post['content']), 160);
$postImages = json_decode($post['images'] ?? '[]', true);
$pageImage = !empty($postImages) ? BASE_URL . '/uploads/posts/' . $postImages[0] : null;
include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:720px;margin:0 auto;">
  <a href="javascript:history.back()" class="btn btn-ghost btn-sm" style="margin-bottom:16px;"><i class="fas fa-arrow-left"></i> Back</a>

  <?php include __DIR__ . '/../includes/post_card.php'; ?>

  <!-- Comments Section (expanded) -->
  <div class="card card-body">
    <h3 style="margin-bottom:16px;"><i class="fas fa-comments"></i> Comments</h3>

    <?php if (!$post['comments_closed']): ?>
    <div class="comment-input-wrap" style="margin-bottom:20px;">
      <?= avatarHtml($cu, '40px') ?>
      <div class="comment-input-box" style="flex:1;position:relative;">
        <input type="text" id="mainCommentInput" placeholder="Write a comment…" style="width:100%;padding:10px 14px;border:1.5px solid var(--border);border-radius:24px;outline:none;" onkeydown="if(event.key==='Enter')addComment()">
        <button type="button" class="comment-emoji-trigger" style="position:absolute;right:46px;top:50%;transform:translateY(-50%);background:transparent;border:none;color:var(--text);cursor:pointer;font-size:18px;" onclick="toggleMainEmojiPicker()"><i class="far fa-smile"></i></button>
        <div id="mainEmojiPicker" class="sw-emoji-picker-mini" style="display:none;position:absolute;right:0;top:50px;z-index:20;padding:10px;background:var(--bg);border:1px solid var(--border);border-radius:10px;box-shadow:0 2px 8px rgba(0,0,0,.15);width:220px;max-height:180px;overflow:auto;"></div>
      </div>
      <button class="comment-send-btn" onclick="addComment()"><i class="fas fa-paper-plane"></i></button>
    </div>
    <?php endif; ?>

    <div id="commentsList">
      <?php foreach ($comments as $c): ?>
      <?php
        $cUser = ['full_name'=>$c['full_name'],'avatar_path'=>$c['avatar_path'],'initials'=>$c['initials'],'avatar_color'=>$c['avatar_color']];
        $isCommentOwner = ($cu['id'] == $c['user_id']);
      ?>
      <div class="comment" id="comment-<?= $c['id'] ?>">
        <?= avatarHtml($cUser, '38px') ?>
        <div class="comment-body">
          <div class="comment-bubble">
            <div class="comment-author"><?= e($c['full_name']) ?> <span style="font-weight:400;color:#9ca3af;font-size:12px;">· <?= timeAgo($c['created_at']) ?></span></div>
            <div class="comment-text" id="ctext-<?= $c['id'] ?>"><?= nl2br(e($c['content'])) ?></div>
          </div>
          <div class="comment-actions">
            <button onclick="toggleReplyForm(<?= $c['id'] ?>)">Reply</button>
            <?php if ($isCommentOwner): ?>
            <button onclick="editComment(<?= $c['id'] ?>)">Edit</button>
            <button onclick="deleteComment(<?= $c['id'] ?>)" style="color:var(--danger);">Delete</button>
            <?php endif; ?>
          </div>
          <!-- Reply form -->
          <div id="replyForm-<?= $c['id'] ?>" style="display:none;margin-top:8px;display:none;gap:8px;flex-wrap:nowrap;" class="comment-input-wrap">
            <?= avatarHtml($cu, '30px') ?>
            <input type="text" placeholder="Write a reply…" style="flex:1;padding:8px 14px;border:1.5px solid var(--border);border-radius:24px;outline:none;font-size:13px;" onkeydown="if(event.key==='Enter')addReply(<?= $c['id'] ?>,this)">
            <button class="comment-send-btn" style="width:30px;height:30px;font-size:12px;" onclick="addReply(<?= $c['id'] ?>,this.previousElementSibling)"><i class="fas fa-paper-plane"></i></button>
          </div>
          <!-- Replies -->
          <?php if (!empty($replies[$c['id']])): ?>
          <div class="comment-replies" style="margin-top:10px;">
            <?php foreach ($replies[$c['id']] as $r): ?>
            <?php $rUser = ['full_name'=>$r['full_name'],'avatar_path'=>$r['avatar_path'],'initials'=>$r['initials'],'avatar_color'=>$r['avatar_color']]; ?>
            <div class="comment" id="comment-<?= $r['id'] ?>">
              <?= avatarHtml($rUser, '30px') ?>
              <div class="comment-body">
                <div class="comment-bubble">
                  <div class="comment-author" style="font-size:12px;"><?= e($r['full_name']) ?> <span style="font-weight:400;color:#9ca3af;">· <?= timeAgo($r['created_at']) ?></span></div>
                  <div class="comment-text" id="ctext-<?= $r['id'] ?>" style="font-size:13px;"><?= nl2br(e($r['content'])) ?></div>
                </div>
              </div>
            </div>
            <?php endforeach; ?>
          </div>
          <?php endif; ?>
        </div>
      </div>
      <?php endforeach; ?>
      <?php if (empty($comments)): ?>
      <div class="empty-state" style="padding:30px 0;"><i class="fas fa-comment-dots"></i><p>No comments yet. Be the first!</p></div>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
const csrf = '<?= csrfToken() ?>';
const postId = <?= $post['id'] ?>;

function parseJsonSafe(response) {
  return response.text().then(text => {
    try {
      return JSON.parse(text);
    } catch (err) {
      console.error('Invalid JSON response:', text);
      return { success: false, error: 'Server returned invalid JSON response.' };
    }
  });
}

function addComment() {
  const input = document.getElementById('mainCommentInput');
  const text = input.value.trim();
  if (!text) return;
  fetch('<?= BASE_URL ?>/api/comment_add.php', {
    method: 'POST',
    headers: {'Content-Type':'application/json'},
    body: JSON.stringify({ post_id: postId, content: text, csrf })
  })
  .then(parseJsonSafe)
  .then(d => {
    if (d.success) {
      input.value='';
      const list = document.getElementById('commentsList');
      const noC = list.querySelector('.empty-state');
      if (noC) noC.remove();
      const newEl = buildCommentItem(d.comment);
      list.insertAdjacentHTML('afterbegin', newEl);
      showFlash('Comment added!');
    } else {
      showFlash(d.error || 'Failed to add comment.', 'error');
    }
  });
}

function buildCommentItem(c) {
  // Simplified version for the single post page, or use a more comprehensive builder
  const avatar = c.avatar_path 
    ? `<img src="<?= BASE_URL ?>/uploads/avatars/${c.avatar_path}" style="width:38px;height:38px;border-radius:50%;object-fit:cover;">`
    : `<div style="width:38px;height:38px;border-radius:50%;background:${c.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:14px;">${c.initials}</div>`;
  
  return `<div class="comment" id="comment-${c.id}">
    ${avatar}
    <div class="comment-body">
      <div class="comment-bubble">
        <div class="comment-author">${c.full_name} <span style="font-weight:400;color:#9ca3af;font-size:12px;">· ${c.time_ago}</span></div>
        <div class="comment-text" id="ctext-${c.id}">${c.content.replace(/\n/g, '<br>')}</div>
      </div>
      <div class="comment-actions">
        <button onclick="toggleReplyForm(${c.id})">Reply</button>
        <button onclick="editComment(${c.id})">Edit</button>
        <button onclick="deleteComment(${c.id})" style="color:var(--danger);">Delete</button>
      </div>
      <div id="replyForm-${c.id}" style="display:none;margin-top:8px;gap:8px;flex-wrap:nowrap;" class="comment-input-wrap">
        <?= avatarHtml($cu, '30px') ?>
        <input type="text" id="replyInput-${c.id}" placeholder="Write a reply…" style="flex:1;padding:8px 14px;border:1.5px solid var(--border);border-radius:24px;outline:none;font-size:13px;" onkeydown="if(event.key==='Enter')addReply(${c.id},this)">
        <button type="button" class="comment-emoji-trigger" style="border:none;background:transparent;cursor:pointer;font-size:18px;" onclick="insertEmojiIntoInput(document.getElementById('replyInput-${c.id}'), '😊')">😊</button>
        <button class="comment-send-btn" style="width:30px;height:30px;font-size:12px;" onclick="addReply(${c.id},document.getElementById('replyInput-${c.id}'))"><i class="fas fa-paper-plane"></i></button>
      </div>
      <div class="comment-replies" id="replies-${c.id}" style="margin-top:10px;"></div>
    </div>
  </div>`;
}

function toggleReplyForm(id) {
  const form = document.getElementById('replyForm-'+id);
  form.style.display = form.style.display==='none'||!form.style.display ? 'flex' : 'none';
  if (form.style.display==='flex') form.querySelector('input').focus();
}

function addReply(parentId, input) {
  const text = input.value.trim();
  if (!text) return;
  fetch('<?= BASE_URL ?>/api/comment_add.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ post_id: postId, content: text, parent_id: parentId, csrf })
  })
  .then(parseJsonSafe)
  .then(d => {
    if (d.success) {
      input.value = '';
      const repliesEl = document.getElementById(`replies-${parentId}`);
      if (repliesEl) repliesEl.insertAdjacentHTML('beforeend', buildCommentItem(d.comment));
      showFlash('Reply posted.');
    } else {
      showFlash(d.error || 'Failed to post reply.', 'error');
    }
  });
}

function deleteComment(id) {
  if (!confirm('Delete this comment?')) return;
  fetch('<?= BASE_URL ?>/api/comment_delete.php', {
    method:'POST',
    headers:{'Content-Type':'application/json'},
    body: JSON.stringify({ comment_id: id, csrf })
  })
  .then(parseJsonSafe)
  .then(d => { if(d.success) document.getElementById('comment-'+id)?.remove(); else showFlash(d.error || 'Failed to delete comment.', 'error'); });
}

function editComment(id) {
  const el = document.getElementById('ctext-'+id);
  const old = el.innerText.trim();
  const input = document.createElement('input');
  input.type='text'; input.value=old; input.style.cssText='width:100%;padding:6px 10px;border:1.5px solid var(--primary);border-radius:8px;outline:none;font-size:13px;';
  el.innerHTML=''; el.appendChild(input); input.focus();
  input.addEventListener('keydown', e => {
    if (e.key==='Enter') {
      fetch('/socialmedia/api/comment_edit.php', {
        method:'POST',
        headers:{'Content-Type':'application/json'},
        body: JSON.stringify({ comment_id: id, content: input.value, csrf })
      }).then(r=>r.json()).then(d => { if(d.success) el.textContent=input.value; else el.textContent=old; });
    }
    if (e.key==='Escape') el.textContent=old;
  });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
