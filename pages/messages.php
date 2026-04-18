<?php
/**
 * SocialWave - Messenger (Chat Page)
 * Real-time chat with Facebook-style UI
 */
$pageTitle = 'Messenger';
$pageDesc  = 'Send and receive messages in real-time';
require_once __DIR__ . '/../includes/header.php';
requireLogin();

$db = getDB();
$cu = currentUser();

// Ensure messages/conversations schema is present
function tableExists($db, $name) {
  $nameEscaped = str_replace("'", "''", $name);
  $result = $db->query("SHOW TABLES LIKE '" . $nameEscaped . "'");
  return $result && $result->fetchColumn() !== false;
}

$hasMessagesSchema = tableExists($db, 'messages') && tableExists($db, 'conversations');
if (!$hasMessagesSchema) {
  $conversations = [];
  $schemaMissing = true;
} else {
  $schemaMissing = false;
  // Get all conversations for current user
  $conversationStmt = $db->prepare("SELECT * FROM conversations WHERE user1_id = ? OR user2_id = ? ORDER BY updated_at DESC");
  $conversationStmt->execute([$cu['id'], $cu['id']]);
  $conversations = [];

  while ($conv = $conversationStmt->fetch()) {
    $otherUserId = ($conv['user1_id'] == $cu['id']) ? $conv['user2_id'] : $conv['user1_id'];

    $userStmt = $db->prepare("SELECT id, full_name, username, slug, avatar_color, initials FROM users WHERE id = ?");
    $userStmt->execute([$otherUserId]);
    $otherUser = $userStmt->fetch();
    if (!$otherUser) continue;

    $unreadStmt = $db->prepare("SELECT COUNT(*) FROM messages WHERE sender_id = ? AND (recipient_id = ? OR receiver_id = ?) AND is_read = 0");
    $unreadStmt->execute([$otherUserId, $cu['id'], $cu['id']]);
    $unreadCount = (int)$unreadStmt->fetchColumn();

    $lastMsgStmt = $db->prepare("SELECT COALESCE(content, message) AS last_message, created_at FROM messages 
      WHERE (sender_id = ? AND (recipient_id = ? OR receiver_id = ?)) OR (sender_id = ? AND (recipient_id = ? OR receiver_id = ?))
      ORDER BY created_at DESC LIMIT 1");
    $lastMsgStmt->execute([$cu['id'], $otherUserId, $otherUserId, $otherUserId, $cu['id'], $cu['id']]);
    $lastMessageData = $lastMsgStmt->fetch();

    $conversations[] = [
      'id' => $otherUser['id'],
      'full_name' => $otherUser['full_name'],
      'username' => $otherUser['username'],
      'slug' => $otherUser['slug'],
      'avatar_color' => $otherUser['avatar_color'],
      'initials' => $otherUser['initials'],
      'unread' => $unreadCount,
      'last_message' => $lastMessageData['last_message'] ?? '(No messages yet)',
      'last_msg_time' => $lastMessageData['created_at'] ?? null,
      'is_conversation_blocked' => $conv['is_blocked'] ?? 0,
    ];
  }
}

$selectedUserId = (int)($_GET['u'] ?? 0);
$selectedUser = null;
$messages = [];

if ($selectedUserId && !$schemaMissing) {
  // Get selected user details
  $userStmt = $db->prepare("SELECT id, full_name, username, slug, avatar_color, initials FROM users WHERE id=?");
  $userStmt->execute([$selectedUserId]);
  $selectedUser = $userStmt->fetch();
  
  if ($selectedUser) {
    // Get messages in this conversation
    $msgStmt = $db->prepare("
      SELECT id, sender_id, COALESCE(recipient_id, receiver_id) AS recipient_id, COALESCE(content, message) AS content, media_path, media_type, is_read, created_at
      FROM messages 
      WHERE (sender_id = ? AND (recipient_id = ? OR receiver_id = ?)) OR (sender_id = ? AND (recipient_id = ? OR receiver_id = ?))
      ORDER BY created_at ASC
      LIMIT 100
    ");
    $msgStmt->execute([$cu['id'], $selectedUserId, $selectedUserId, $selectedUserId, $cu['id'], $cu['id']]);
    $messages = $msgStmt->fetchAll();
    
    // Mark as read
    $readStmt = $db->prepare("UPDATE messages SET is_read=1, read_at=NOW() WHERE (recipient_id=? OR receiver_id=?) AND sender_id=? AND is_read=0");
    $readStmt->execute([$cu['id'], $cu['id'], $selectedUserId]);
  }
}
?>

<div class="messenger-container">
  <?php if ($schemaMissing): ?>
    <div class="schema-missing-message" style="padding:16px;position:absolute;top:var(--nav-h);left:0;right:0;background:#fef3c7;color:#92400e;z-index:999;display:flex;align-items:center;justify-content:center;border-bottom:1px solid #fcd34d;">
      <i class="fas fa-exclamation-triangle" style="margin-right:10px;"></i>
      Message system tables are missing. Run the migration SQL to create `messages` and `conversations` and reload this page.
    </div>
  <?php endif; ?>

  <!-- Sidebar: Conversations List -->
  <div class="messenger-list-panel">
    <div class="messenger-list-header">
      <h2>Messages</h2>
      <button class="icon-btn" onclick="openNewChatModal()"><i class="fas fa-edit"></i></button>
    </div>
    
    <div class="messenger-search">
      <input type="text" placeholder="Search conversations..." class="search-input" id="msgSearch">
    </div>
    
    <div class="messenger-convs" id="conversationsList">
      <?php if (empty($conversations)): ?>
        <div class="empty-state">
          <i class="fas fa-inbox"></i>
          <p>No messages yet</p>
          <button class="btn btn-primary btn-sm" onclick="openNewChatModal()">Start a conversation</button>
        </div>
      <?php else: ?>
        <?php foreach ($conversations as $conv): ?>
          <a href="?u=<?= $conv['id'] ?>" class="conversation-item <?= $selectedUserId === (int)$conv['id'] ? 'active' : '' ?>">
            <div class="conv-avatar" style="background:<?= e($conv['avatar_color']) ?>;color:#fff;">
              <?= e($conv['initials']) ?>
            </div>
            <div class="conv-info">
              <div class="conv-name"><?= e($conv['full_name']) ?></div>
              <div class="conv-preview">
                <?= htmlspecialchars(substr($conv['last_message'] ?? '(No messages)', 0, 45), ENT_QUOTES, 'UTF-8') ?>
                <?php if ((int)$conv['unread'] > 0): ?>
                  <span class="badge-muted"><?= $conv['unread'] ?></span>
                <?php endif; ?>
              </div>
            </div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <!-- Chat Panel -->
  <div class="messenger-chat-panel">
    <?php if ($selectedUser): ?>
      <!-- Chat Header -->
      <div class="chat-header">
        <div class="chat-header-info">
          <div class="chat-avatar" style="background:<?= e($selectedUser['avatar_color']) ?>;color:#fff;">
            <?= e($selectedUser['initials']) ?>
          </div>
          <div>
            <div class="chat-name"><?= e($selectedUser['full_name']) ?></div>
            <div class="chat-status">Active now</div>
          </div>
        </div>
        <div class="chat-header-actions">
          <button class="icon-btn" title="Video call"><i class="fas fa-video"></i></button>
          <button class="icon-btn" title="Audio call"><i class="fas fa-phone"></i></button>
          <button class="icon-btn" title="Info"><i class="fas fa-info-circle"></i></button>
        </div>
      </div>

      <!-- Messages Area -->
      <div class="messages-area" id="messagesArea">
        <?php if (empty($messages)): ?>
          <div class="messages-empty">
            <div class="chat-avatar-lg" style="background:<?= e($selectedUser['avatar_color']) ?>;color:#fff;">
              <?= e($selectedUser['initials']) ?>
            </div>
            <h3><?= e($selectedUser['full_name']) ?></h3>
            <p>You've been friends since <?= date('M Y') ?></p>
          </div>
        <?php else: ?>
          <?php foreach ($messages as $msg): ?>
            <div class="message-group <?= $msg['sender_id'] === $cu['id'] ? 'sent' : 'received' ?>">
              <div class="message-bubble">
                <?php if ($msg['media_type']): ?>
                  <div class="message-media">
                    <?php if ($msg['media_type'] === 'image'): ?>
                      <img src="<?= e($msg['media_path']) ?>" alt="Image">
                    <?php elseif ($msg['media_type'] === 'video'): ?>
                      <video controls><source src="<?= e($msg['media_path']) ?>" type="video/mp4"></video>
                    <?php elseif ($msg['media_type'] === 'voice'): ?>
                      <audio controls><source src="<?= e($msg['media_path']) ?>" type="audio/mpeg"></audio>
                    <?php endif; ?>
                  </div>
                <?php endif; ?>
                <?php if ($msg['content']): ?>
                  <p><?= nl2br(htmlspecialchars($msg['content'], ENT_QUOTES, 'UTF-8')) ?></p>
                <?php endif; ?>
              </div>
              <div class="message-time">
                <?= date('M d, g:i A', strtotime($msg['created_at'])) ?>
                <?php if ($msg['sender_id'] === $cu['id']): ?>
                  <i class="fas fa-check<?= $msg['is_read'] ? '-double' : '' ?>" style="margin-left:4px;font-size:11px;"></i>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Message Input -->
      <div class="chat-input-area">
        <div class="message-composer">
          <textarea id="messageInput" placeholder="Aa" class="message-textarea"></textarea>
          <div class="composer-actions">
            <button class="composer-btn" onclick="attachMedia('image')" title="Photo"><i class="fas fa-image"></i></button>
            <button class="composer-btn" onclick="attachMedia('voice')" title="Voice message"><i class="fas fa-microphone"></i></button>
            <button class="composer-btn" onclick="insertEmoji()" title="Emoji"><i class="fas fa-smile"></i></button>
            <button class="composer-btn btn-primary" onclick="sendMessage(<?= $selectedUserId ?>)" title="Send"><i class="fas fa-paper-plane"></i></button>
          </div>
        </div>
      </div>
    <?php else: ?>
      <div class="empty-chat">
        <i class="fas fa-comments"></i>
        <p>Select a conversation or start a new chat</p>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- New Chat Modal -->
<div class="modal-overlay" id="newChatModal" style="display:none;">
  <div class="modal-box" style="max-width:480px;">
    <div class="modal-head">
      <h3>Start a new conversation</h3>
      <button onclick="document.getElementById('newChatModal').style.display='none'" class="close-btn"><i class="fas fa-times"></i></button>
    </div>
    <div class="modal-body">
      <input type="text" placeholder="Search people..." id="newChatSearch" class="form-control">
      <div id="searchResults" class="search-results-modal"></div>
    </div>
  </div>
</div>

<style>
.messenger-container { display: flex; height: calc(100vh - var(--nav-h)); background: var(--bg); }

.messenger-list-panel {
  width: 360px; background: var(--surface); border-right: 1px solid var(--border);
  display: flex; flex-direction: column; overflow: hidden;
}

.messenger-list-header { padding: 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.messenger-list-header h2 { font-size: 24px; font-weight: 700; margin: 0; }
.icon-btn { background: none; border: none; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--primary); cursor: pointer; font-size: 18px; transition: var(--transition); }
.icon-btn:hover { background: var(--surface2); }

.messenger-search { padding: 12px 12px; }
.search-input { width: 100%; padding: 9px 12px; background: var(--surface2); border: 1px solid var(--border); border-radius: 20px; outline: none; color: var(--text); font-size: 14px; }
.search-input:focus { border-color: var(--primary); }

.messenger-convs { flex: 1; overflow-y: auto; }

.empty-state { padding: 40px 20px; text-align: center; color: var(--text3); }
.empty-state i { font-size: 48px; margin-bottom: 12px; }
.empty-state p { margin: 12px 0; font-size: 14px; }

.conversation-item {
  display: flex; gap: 12px; padding: 12px; border-bottom: 1px solid var(--border); text-decoration: none;
  color: var(--text); transition: var(--transition); cursor: pointer;
}
.conversation-item:hover { background: var(--surface2); }
.conversation-item.active { background: var(--primary-lt); border-left: 3px solid var(--primary); }

.conv-avatar { width: 48px; height: 48px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
.conv-info { flex: 1; min-width: 0; }
.conv-name { font-weight: 600; font-size: 14px; color: var(--text); }
.conv-preview { font-size: 12px; color: var(--text3); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: flex; justify-content: space-between; align-items: center; }
.badge-muted { background: var(--primary); color: #fff; font-size: 11px; padding: 2px 6px; border-radius: 10px; flex-shrink: 0; margin-left: 8px; }

.messenger-chat-panel { flex: 1; background: var(--surface); display: flex; flex-direction: column; }
.empty-chat { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; color: var(--text3); }
.empty-chat i { font-size: 64px; margin-bottom: 16px; }

.chat-header { padding: 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.chat-header-info { display: flex; align-items: center; gap: 12px; }
.chat-avatar { width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; flex-shrink: 0; }
.chat-name { font-weight: 600; font-size: 15px; }
.chat-status { font-size: 12px; color: var(--text3); }
.chat-header-actions { display: flex; gap: 8px; }

.messages-area {
  flex: 1; overflow-y: auto; padding: 16px; display: flex; flex-direction: column; gap: 8px;
}

.messages-empty { display: flex; flex-direction: column; align-items: center; justify-content: center; height: 100%; color: var(--text3); }
.chat-avatar-lg { width: 80px; height: 80px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 32px; margin-bottom: 16px; }

.message-group { display: flex; align-items: flex-end; gap: 8px; margin-bottom: 4px; }
.message-group.sent { justify-content: flex-end; }
.message-group.received { justify-content: flex-start; }

.message-bubble {
  background: var(--surface2); padding: 10px 14px; border-radius: 18px; max-width: 60%; word-wrap: break-word;
  box-shadow: 0 1px 3px rgba(0,0,0,.1);
}
.message-group.sent .message-bubble { background: var(--primary); color: #fff; border-radius: 18px 4px 18px 18px; }

.message-bubble p { margin: 0; font-size: 14px; }
.message-media { margin: 8px 0; }
.message-media img { max-width: 200px; border-radius: 8px; }
.message-media video, .message-media audio { max-width: 200px; width: 100%; }

.message-time { font-size: 11px; color: var(--text3); margin-top: 4px; }
.message-group.sent .message-time { text-align: right; }

.chat-input-area { padding: 16px; border-top: 1px solid var(--border); background: var(--surface); }
.message-composer { display: flex; gap: 8px; align-items: flex-end; }
.message-textarea { flex: 1; min-height: 40px; max-height: 120px; padding: 10px 14px; background: var(--surface2); border: 1.5px solid var(--border); border-radius: 20px; outline: none; color: var(--text); font-size: 14px; font-family: inherit; resize: none; }
.message-textarea:focus { border-color: var(--primary); }
.composer-actions { display: flex; gap: 4px; }
.composer-btn { background: none; border: none; width: 36px; height: 36px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--text2); cursor: pointer; font-size: 18px; transition: var(--transition); }
.composer-btn:hover { background: var(--surface2); }
.composer-btn.btn-primary { background: var(--primary); color: #fff; }

.search-results-modal { margin-top: 12px; max-height: 300px; overflow-y: auto; }

.form-control { width: 100%; padding: 11px 14px; background: var(--surface2); border: 1.5px solid var(--border); border-radius: 8px; outline: none; color: var(--text); font-size: 14px; }
.form-control:focus { border-color: var(--primary); }

.modal-box { background: var(--surface); border-radius: 12px; box-shadow: 0 8px 40px rgba(0,0,0,.15); animation: popIn .2s ease; }
.modal-head { padding: 16px; border-bottom: 1px solid var(--border); display: flex; justify-content: space-between; align-items: center; }
.modal-head h3 { margin: 0; font-size: 16px; font-weight: 600; }
.close-btn { background: none; border: none; font-size: 20px; color: var(--text2); cursor: pointer; }
.modal-body { padding: 20px; }

@media(max-width:768px) {
  .messenger-container { flex-direction: column; }
  .messenger-list-panel { width: 100%; height: auto; border-right: none; border-bottom: 1px solid var(--border); max-height: 200px; }
  .messenger-chat-panel { flex: 1; }
  .message-bubble { max-width: 85%; }
}

@media(prefers-color-scheme: dark) {
  .message-bubble { background: #242740; color: #e8eaf6; }
  .message-group.sent .message-bubble { background: #6C63FF; color: #fff; }
}
</style>

<script>
function sendMessage(recipientId) {
  const textarea = document.getElementById('messageInput');
  const content = textarea.value.trim();
  
  if (!content) {
    showFlash('Type a message', 'error');
    return;
  }
  
  fetch('<?= BASE_URL ?>/api/message_send.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify({
      recipient_id: recipientId,
      content: content,
      csrf: document.querySelector('meta[name="csrf"]')?.content
    })
  })
  .then(r => r.json())
  .then(data => {
    if (data.success) {
      textarea.value = '';
      textarea.style.height = '40px';
      // Reload messages
      location.reload();
    } else {
      showFlash(data.error || 'Error sending message', 'error');
    }
  })
  .catch(err => showFlash('Network error', 'error'));
}

function openNewChatModal() {
  document.getElementById('newChatModal').style.display = 'flex';
}

document.getElementById('newChatSearch')?.addEventListener('input', function() {
  const q = this.value.trim();
  if (q.length < 2) {
    document.getElementById('searchResults').innerHTML = '';
    return;
  }
  
  fetch(`<?= BASE_URL ?>/api/search_users.php?q=${encodeURIComponent(q)}`)
    .then(r => r.json())
    .then(users => {
      const html = users.map(u => `
        <a href="?u=${u.id}" class="search-item" onclick="document.getElementById('newChatModal').style.display='none'">
          <div style="width:36px;height:36px;border-radius:50%;background:${u.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0;">${u.initials}</div>
          <div><div style="font-weight:600;font-size:13px;">${u.full_name}</div></div>
        </a>
      `).join('');
      document.getElementById('searchResults').innerHTML = html;
    });
});

// Textarea auto-expand
const textarea = document.getElementById('messageInput');
if (textarea) {
  textarea.addEventListener('input', function() {
    this.style.height = 'auto';
    this.style.height = Math.min(this.scrollHeight, 120) + 'px';
  });
}

// Close modal on outside click
document.getElementById('newChatModal')?.addEventListener('click', e => {
  if (e.target.id === 'newChatModal') e.target.style.display = 'none';
});

// Auto-scroll to latest message
const messagesArea = document.getElementById('messagesArea');
if (messagesArea) messagesArea.scrollTop = messagesArea.scrollHeight;
</script>
