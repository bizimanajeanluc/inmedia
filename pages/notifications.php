<?php
/**
 * SocialWave – Notifications & Chat Page v3.0
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu = currentUser();
$db = getDB();

// Handle bulk actions via POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrf   = $_POST['csrf'] ?? '';
    if (!verifyCsrf($csrf)) { http_response_code(403); echo json_encode(['error'=>'Invalid token']); exit; }

    if ($action === 'bulk_delete') {
        $nids = $_POST['nids'] ?? '';
        if ($nids) {
            $ids = array_map('intval', explode(',', $nids));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("DELETE FROM notifications WHERE user_id=? AND id IN ($placeholders)")->execute(array_merge([$cu['id']], $ids));
        }
        echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'bulk_mark_read') {
        $nids = $_POST['nids'] ?? '';
        if ($nids) {
            $ids = array_map('intval', explode(',', $nids));
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND id IN ($placeholders)")->execute(array_merge([$cu['id']], $ids));
        }
        echo json_encode(['ok' => true]); exit;
    }
    if ($action === 'clear_all') {
        $db->prepare("DELETE FROM notifications WHERE user_id=?")->execute([$cu['id']]);
        echo json_encode(['ok' => true]); exit;
    }
}

// Fetch notifications
$stmt = $db->prepare("
    SELECT n.*, u.full_name, u.username, u.slug, u.avatar_path, u.initials, u.avatar_color
    FROM notifications n
    LEFT JOIN users u ON u.id = n.from_user_id
    WHERE n.user_id = ?
    ORDER BY n.created_at DESC LIMIT 80
");
$stmt->execute([$cu['id']]);
$notifs = $stmt->fetchAll();

$iconMap = [
    'like'    => ['icon' => 'fas fa-heart',      'msg' => 'liked your post',        'bg' => '#ffebee', 'color' => '#FF4757'],
    'comment' => ['icon' => 'fas fa-comment-alt', 'msg' => 'commented on your post', 'bg' => '#e8f5e9', 'color' => '#2ED573'],
    'follow'  => ['icon' => 'fas fa-user-plus',   'msg' => 'started following you',  'bg' => '#e3f2fd', 'color' => '#1976d2'],
    'share'   => ['icon' => 'fas fa-share-alt',   'msg' => 'shared your post',       'bg' => '#f3e5f5', 'color' => '#8e24aa'],
];

$pageTitle = 'Inbox – SocialWave';
include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:720px;margin:0 auto;padding-top:16px;">
  <div class="card" id="inboxContainer" style="min-height:600px; display:flex; flex-direction:column;">
    
    <!-- Bulk Action Bar -->
    <div id="notifActionBar" style="display:none; align-items:center; justify-content:space-between; padding:12px 20px; background:var(--primary); color:#fff; border-radius:var(--radius) var(--radius) 0 0; position:sticky; top:0; z-index:100;">
      <div style="display:flex; align-items:center; gap:12px;">
        <input type="checkbox" id="selectAllNotifs" style="width:18px; height:18px;">
        <span id="selectedCount">0 selected</span>
      </div>
      <div style="display:flex; gap:8px;">
        <button onclick="bulkMarkRead()" class="btn btn-sm" style="background:rgba(255,255,255,0.2); color:#fff; border:none;">Mark Read</button>
        <button onclick="bulkDelete()" class="btn btn-sm" style="background:var(--danger); color:#fff; border:none;">Delete</button>
        <button onclick="cancelSelection()" class="btn btn-sm" style="background:none; color:#fff; border:1px solid #fff;">Cancel</button>
      </div>
    </div>

    <!-- Top Tabs -->
    <div style="padding:16px 20px; border-bottom:1px solid var(--border);">
      <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:16px;">
         <h2 style="font-size:20px; font-family:'Sora',sans-serif;"><i class="fas fa-inbox" style="color:var(--primary);"></i> Inbox</h2>
         <button onclick="clearAllNotifs()" class="btn btn-ghost btn-sm" style="color:var(--text3);"><i class="fas fa-trash"></i> Clear All</button>
      </div>
      <div class="notif-filter-tabs">
        <button class="notif-filter-tab active" data-tab="notifications" onclick="switchMainTab('notifications', this)">
          <i class="fas fa-bell"></i> Notifications
        </button>
        <button class="notif-filter-tab" data-tab="chat" onclick="switchMainTab('chat', this)">
          <i class="fas fa-comment-dots"></i> Chat / Messages
        </button>
      </div>
    </div>

    <!-- Tab 1: Notifications -->
    <div id="notificationsTabView" style="flex:1;">
      <div id="notifList">
        <?php if (empty($notifs)): ?>
        <div class="empty-state" style="padding:80px 20px;"><i class="fas fa-bell-slash"></i><p>No notifications yet.</p></div>
        <?php else: ?>
        <?php foreach ($notifs as $n): 
          $meta = $iconMap[$n['type']] ?? ['icon'=>'fas fa-bell','msg'=>'interacted','bg'=>'#eee','color'=>'#666'];
        ?>
        <div class="notif-item-v2 <?= $n['is_read'] ? '' : 'unread' ?>" data-nid="<?= $n['id'] ?>" data-type="<?= $n['type'] ?>">
           <input type="checkbox" class="notif-checkbox" value="<?= $n['id'] ?>" onchange="updateSelectedCount()" style="margin-right:12px;">
           <div style="position:relative; margin-right:12px;">
              <?= avatarHtml(['full_name'=>$n['full_name'],'avatar_path'=>$n['avatar_path'],'initials'=>$n['initials'],'avatar_color'=>$n['avatar_color']], '44px') ?>
              <div style="position:absolute; bottom:-2px; right:-2px; width:18px; height:18px; border-radius:50%; background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>; font-size:9px; display:flex; align-items:center; justify-content:center; border:2px solid var(--surface);"><i class="<?= $meta['icon'] ?>"></i></div>
           </div>
           <div style="flex:1;">
              <div style="font-size:14px;"><strong><?= e($n['full_name'] ?? 'Someone') ?></strong> <?= $meta['msg'] ?></div>
              <div style="font-size:11px; color:var(--text3); margin-top:3px;"><?= timeAgo($n['created_at']) ?></div>
           </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </div>

    <!-- Tab 2: Chat -->
    <div id="chatTabView" style="display:none; flex:1; flex-direction:column;">
      <div id="chatConversationList" style="flex:1;"></div>
      
      <div id="chatMessageWindow" style="display:none; flex:1; flex-direction:column;">
         <div style="padding:12px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:12px; background:var(--surface2);">
            <button class="btn btn-ghost btn-sm" onclick="backToChats()"><i class="fas fa-arrow-left"></i></button>
            <div id="chatActiveUser" style="display:flex; align-items:center; gap:8px; font-weight:700;"></div>
         </div>
         <div id="chatMessages" style="flex:1; padding:20px; overflow-y:auto; display:flex; flex-direction:column; gap:12px; background:var(--surface2);"></div>
         <div style="padding:12px; border-top:1px solid var(--border); display:flex; gap:10px; background:var(--surface);">
            <input type="text" id="chatInput" placeholder="Write a message..." style="flex:1; padding:10px 16px; border-radius:24px; border:1.5px solid var(--border); outline:none;">
            <button onclick="sendMessage()" class="btn btn-primary" style="width:42px; height:42px; border-radius:50%; padding:0; display:flex; align-items:center; justify-content:center;"><i class="fas fa-paper-plane"></i></button>
         </div>
      </div>
    </div>

  </div>
</div>

<script>
const csrf = '<?= csrfToken() ?>';
const base = '<?= BASE_URL ?>';
let currentChatUserId = null;

function switchMainTab(tab, btn) {
  document.querySelectorAll('.notif-filter-tab').forEach(t => t.classList.remove('active'));
  btn.classList.add('active');
  document.getElementById('notificationsTabView').style.display = tab === 'notifications' ? 'block' : 'none';
  document.getElementById('chatTabView').style.display = tab === 'chat' ? 'flex' : 'none';
  if (tab === 'chat') {
    loadConversations();
    activateChatPolling();
  }
  else if (chatPollInterval) {
    clearInterval(chatPollInterval);
    chatPollInterval = null;
  }
}

// Notifications logic
function updateSelectedCount() {
  const checked = document.querySelectorAll('.notif-checkbox:checked');
  const bar = document.getElementById('notifActionBar');
  bar.style.display = checked.length > 0 ? 'flex' : 'none';
  document.getElementById('selectedCount').textContent = checked.length + ' selected';
}
function cancelSelection() {
  document.querySelectorAll('.notif-checkbox').forEach(c => c.checked = false);
  updateSelectedCount();
}
function bulkDelete() {
  const ids = Array.from(document.querySelectorAll('.notif-checkbox:checked')).map(c => c.value);
  if (!ids.length || !confirm('Delete selected?')) return;
  fetch(window.location.href, {
    method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({action:'bulk_delete', nids:ids.join(','), csrf})
  }).then(() => location.reload());
}
function bulkMarkRead() {
  const ids = Array.from(document.querySelectorAll('.notif-checkbox:checked')).map(c => c.value);
  if (!ids.length) return;
  fetch(window.location.href, {
    method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
    body: new URLSearchParams({action:'bulk_mark_read', nids:ids.join(','), csrf})
  }).then(() => location.reload());
}
function clearAllNotifs() {
  if (confirm('Clear everything?')) {
    fetch(window.location.href, {
      method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
      body: new URLSearchParams({action:'clear_all', csrf})
    }).then(() => location.reload());
  }
}

// Chat logic
let chatPollInterval = null;

function loadConversations() {
  const list = document.getElementById('chatConversationList');
  list.innerHTML = '<div style="padding:40px; text-align:center;"><i class="fas fa-spinner fa-spin"></i></div>';
  fetch(base + '/api/chat_get.php?action=list')
    .then(r => r.json())
    .then(d => {
      list.innerHTML = '';
      if (!d.chats || !d.chats.length) {
        list.innerHTML = '<div class="empty-state" style="padding:40px;"><i class="fas fa-comment-slash"></i><p>No messages yet.</p></div>';
        return;
      }
      d.chats.forEach(c => {
        const item = document.createElement('div');
        item.className = 'notif-item-v2';
        item.style.cursor = 'pointer';
        item.onclick = () => openChat(c.sender_id == <?= $cu['id'] ?> ? c.receiver_id : c.sender_id, c.full_name);

        const statusDot = c.active_now ? '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#2ecc71;margin-left:6px;" title="Active now"></span>' : '';

        item.innerHTML = `
          <div style="margin-right:12px;">${c.avatar_path ? `<img src="${base}/uploads/avatars/${c.avatar_path}" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">` : `<div style="width:44px;height:44px;border-radius:50%;background:${c.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;">${c.initials}</div>`}</div>
          <div style="flex:1;">
             <div style="display:flex; justify-content:space-between; align-items:center;"><strong>${c.full_name}</strong> ${statusDot} <span style="font-size:10px; color:var(--text3);">${c.created_at}</span></div>
             <div style="font-size:13px; color:var(--text2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:400px;">${c.message}</div>
          </div>
        `;
        list.appendChild(item);
      });
    });
}

function activateChatPolling() {
  if (chatPollInterval) clearInterval(chatPollInterval);
  chatPollInterval = setInterval(() => {
    if (document.querySelector('.notif-filter-tab.active')?.dataset.tab !== 'chat') return;
    if (currentChatUserId) {
      loadMessages();
    }
    loadConversations();
  }, 8000);
}


function openChat(userId, name) {
  currentChatUserId = userId;
  document.getElementById('chatConversationList').style.display = 'none';
  document.getElementById('chatMessageWindow').style.display = 'flex';
  document.getElementById('chatActiveUser').innerHTML = `${name} <span id="chatActiveStatus" style="font-size:12px; color:var(--text3);"></span>`;
  loadMessages();
  // refresh presence state by reloading conversations too
  loadConversations();
}

function backToChats() {
  document.getElementById('chatConversationList').style.display = 'block';
  document.getElementById('chatMessageWindow').style.display = 'none';
  currentChatUserId = null;
}

function loadMessages() {
  const box = document.getElementById('chatMessages');
  fetch(base + '/api/chat_get.php?action=get_messages&user_id=' + currentChatUserId)
    .then(r => r.json())
    .then(d => {
      box.innerHTML = '';
      d.messages.forEach(m => {
        const isMe = m.sender_id == <?= $cu['id'] ?>;
        const msg = document.createElement('div');
        msg.style.cssText = `max-width:80%; padding:10px 14px; border-radius:18px; font-size:14px; line-height:1.4; ${isMe ? 'align-self:flex-end; background:var(--primary); color:#fff; border-bottom-right-radius:4px;' : 'align-self:flex-start; background:var(--surface); color:var(--text); border-bottom-left-radius:4px; border:1px solid var(--border);'}`;
        msg.textContent = m.message;
        box.appendChild(msg);
      });
      box.scrollTop = box.scrollHeight;
      
      // Update active status text
      const statusEl = document.getElementById('chatActiveStatus');
      if (d.partner_last_seen) {
        const lastSeen = new Date(d.partner_last_seen).getTime();
        const now = Date.now();
        const diffMin = Math.floor((now - lastSeen) / 60000);
        if (diffMin < 5) {
          statusEl.textContent = 'Active now';
          statusEl.style.color = '#2ecc71';
        } else if (diffMin < 60) {
          statusEl.textContent = `Last seen ${diffMin}m ago`;
          statusEl.style.color = 'var(--text3)';
        } else if (diffMin < 1440) {
          const hours = Math.floor(diffMin / 60);
          statusEl.textContent = `Last seen ${hours}h ago`;
          statusEl.style.color = 'var(--text3)';
        } else {
          const days = Math.floor(diffMin / 1440);
          statusEl.textContent = `Last seen ${days}d ago`;
          statusEl.style.color = 'var(--text3)';
        }
      } else {
        statusEl.textContent = 'Offline';
        statusEl.style.color = 'var(--text3)';
      }
    });
}

function sendMessage() {
  const input = document.getElementById('chatInput');
  const text = input.value.trim();
  if (!text || !currentChatUserId) return;
  fetch(base + '/api/chat_send.php', {
    method:'POST', headers:{'Content-Type':'application/json'},
    body: JSON.stringify({receiver_id: currentChatUserId, message: text, csrf})
  }).then(() => {
    input.value = '';
    loadMessages();
  });
}
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
