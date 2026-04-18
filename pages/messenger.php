<?php
/**
 * SocialWave – Messenger / Private Chat Page
 */
require_once __DIR__ . '/../includes/functions.php';
requireLogin();
$cu = currentUser();
$db = getDB();

// Get target user if specified
$targetUserId = (int)($_GET['user_id'] ?? 0);
$targetUser = null;
if ($targetUserId) {
    $stmt = $db->prepare("SELECT id, full_name, username, slug, avatar_path, initials, avatar_color FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$targetUserId]);
    $targetUser = $stmt->fetch();
    if (!$targetUser) {
        http_response_code(404);
        echo "User not found.";
        exit;
    }
}

$pageTitle = 'Messenger – SocialWave';
include __DIR__ . '/../includes/header.php';
?>

<div class="container" style="max-width:1000px;margin:0 auto;padding:0;">
  <div class="messenger-layout">
    
    <!-- Conversations Sidebar -->
    <div class="conversations-sidebar" id="conversationsSidebar">
      <div style="padding:16px 20px; border-bottom:1px solid var(--border);">
        <h2 style="font-size:18px; font-family:'Sora',sans-serif;"><i class="fas fa-comment-dots" style="color:var(--primary);"></i> Chats</h2>
        <div style="margin-top:12px;">
          <input type="text" id="chatSearch" placeholder="Search chats or people..." style="width:100%; padding:10px 16px; border-radius:24px; border:1.5px solid var(--border); outline:none; background:var(--surface); color:var(--text); font-size:14px;" oninput="filterConversations()">
        </div>
      </div>
      <div id="conversationsList" style="flex:1; overflow-y:auto;">
        <!-- Conversations loaded here -->
      </div>
      <div id="searchResultsContainer" style="flex:1; overflow-y:auto; display:none;">
        <!-- Search results loaded here -->
      </div>
    </div>

    <!-- Chat Window -->
    <div class="chat-window" id="chatWindow">
      <?php if ($targetUser): ?>
      <div style="height:100%; display:flex; flex-direction:column;">
         <div style="padding:12px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:12px; background:var(--surface2);">
            <button class="btn btn-ghost btn-sm" onclick="backToConversations()"><i class="fas fa-arrow-left"></i></button>
            <div id="chatActiveUser" style="display:flex; align-items:center; gap:8px; font-weight:700;">
              <?= avatarHtml($targetUser, '32px') ?>
              <span><?= e($targetUser['full_name']) ?></span>
              <span id="chatActiveStatus" style="font-size:12px; color:var(--text3);"></span>
            </div>
         </div>
         <div id="chatMessages" style="flex:1; padding:20px; overflow-y:auto; display:flex; flex-direction:column; gap:12px; background:var(--surface2);"></div>
         <div style="padding:12px; border-top:1px solid var(--border); display:flex; gap:10px; background:var(--surface);">
            <input type="text" id="chatInput" placeholder="Write a message..." style="flex:1; padding:10px 16px; border-radius:24px; border:1.5px solid var(--border); outline:none;">
            <button onclick="sendMessage()" class="btn btn-primary" style="width:42px; height:42px; border-radius:50%; padding:0; display:flex; align-items:center; justify-content:center;"><i class="fas fa-paper-plane"></i></button>
         </div>
      </div>
      <?php else: ?>
      <div class="chat-placeholder">
        <i class="fas fa-comment-dots" style="font-size:48px; color:var(--text3);"></i>
        <p style="margin-top:16px; color:var(--text2);">Select a conversation to start chatting</p>
      </div>
      <?php endif; ?>
    </div>

  </div>
</div>

<style>
.messenger-layout {
  display:flex; height:calc(100vh - 80px); border-radius:var(--radius); overflow:hidden; background:var(--surface); border:1px solid var(--border);
}
.conversations-sidebar {
  width:350px; border-right:1px solid var(--border); display:flex; flex-direction:column; background:var(--surface);
}
.chat-window {
  flex:1; display:flex; flex-direction:column;
}
.chat-placeholder {
  flex:1; display:flex; flex-direction:column; align-items:center; justify-content:center; color:var(--text3);
}
.notif-item-v2 {
  padding:12px 20px; display:flex; align-items:center; gap:12px; border-bottom:1px solid var(--border); cursor:pointer; transition:.2s;
}
.notif-item-v2:hover { background:var(--surface2); }
.notif-item-v2.unread { background:rgba(108, 99, 255, 0.05); }

@media(max-width:768px) {
  .messenger-layout { flex-direction:column; height:auto; min-height:100vh; }
  .conversations-sidebar { width:100%; height:300px; border-right:none; border-bottom:1px solid var(--border); }
  .chat-window { height:calc(100vh - 380px); }
}
</style>

<script>
const csrf = '<?= csrfToken() ?>';
const base = '<?= BASE_URL ?>';
let currentChatUserId = <?= $targetUser ? $targetUser['id'] : 'null' ?>;
let currentChatUserName = <?= $targetUser ? "'".addslashes($targetUser['full_name'])."'" : 'null' ?>;

function loadConversations() {
  const list = document.getElementById('conversationsList');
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
        item.onclick = () => openChat(c.sender_id == <?= $cu['id'] ?> ? c.user2_id : c.user1_id, c.full_name);
        const statusDot = c.active_now ? '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:#2ecc71;margin-left:6px;" title="Active now"></span>' : '';
        item.innerHTML = `
          <div style="margin-right:12px;">${c.avatar_path ? `<img src="${base}/uploads/avatars/${c.avatar_path}" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">` : `<div style="width:44px;height:44px;border-radius:50%;background:${c.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;">${c.initials}</div>`}</div>
          <div style="flex:1;">
             <div style="display:flex; justify-content:space-between; align-items:center;"><strong>${c.full_name}</strong> ${statusDot} <span style="font-size:10px; color:var(--text3);">${c.created_at}</span></div>
             <div style="font-size:13px; color:var(--text2); overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:250px;">${c.message}</div>
          </div>
        `;
        list.appendChild(item);
      });
    });
}

function openChat(userId, name) {
  currentChatUserId = userId;
  currentChatUserName = name;
  // On mobile, hide sidebar and show chat
  if (window.innerWidth <= 768) {
    document.getElementById('conversationsSidebar').style.display = 'none';
    document.getElementById('chatWindow').style.display = 'flex';
  }
  document.getElementById('chatWindow').innerHTML = `
    <div style="padding:12px 16px; border-bottom:1px solid var(--border); display:flex; align-items:center; gap:12px; background:var(--surface2);">
      <button class="btn btn-ghost btn-sm" onclick="backToConversations()" style="display:${window.innerWidth <= 768 ? 'block' : 'none'};"><i class="fas fa-arrow-left"></i></button>
      <div id="chatActiveUser" style="display:flex; align-items:center; gap:8px; font-weight:700;"></div>
    </div>
    <div id="chatMessages" style="flex:1; padding:20px; overflow-y:auto; display:flex; flex-direction:column; gap:12px; background:var(--surface2);"></div>
    <div style="padding:12px; border-top:1px solid var(--border); display:flex; gap:10px; background:var(--surface);">
      <input type="text" id="chatInput" placeholder="Write a message..." style="flex:1; padding:10px 16px; border-radius:24px; border:1.5px solid var(--border); outline:none;">
      <button onclick="sendMessage()" class="btn btn-primary" style="width:42px; height:42px; border-radius:50%; padding:0; display:flex; align-items:center; justify-content:center;"><i class="fas fa-paper-plane"></i></button>
    </div>
  `;
  loadMessages();
}

function backToConversations() {
  document.getElementById('conversationsSidebar').style.display = 'flex';
  document.getElementById('chatWindow').innerHTML = '<div class="chat-placeholder"><i class="fas fa-comment-dots" style="font-size:48px; color:var(--text3);"></i><p style="margin-top:16px; color:var(--text2);">Select a conversation to start chatting</p></div>';
  currentChatUserId = null;
  currentChatUserName = null;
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
        msg.textContent = m.content;
        box.appendChild(msg);
      });
      box.scrollTop = box.scrollHeight;
      
      // Update active status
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
    body: JSON.stringify({recipient_id: currentChatUserId, content: text, csrf})
  }).then((response) => {
    if (!response.ok) {
      console.error('Network response was not ok:', response.statusText);
      return response.json().then(err => {
        console.error('API Error:', err);
        throw new Error('API request failed');
      });
    }
    return response.json(); // Assuming API returns JSON
  }).then((data) => {
    if (!data.success) {
      console.error('Message sending failed:', data.error || 'Unknown error');
      // Optionally display an error to the user
    } else {
      input.value = '';
      loadMessages();
      loadConversations(); // Refresh list
    }
  }).catch((error) => {
    console.error('Error in sendMessage:', error);
    // Optionally display an error to the user
  });
}

function filterConversations() {
  const query = document.getElementById('chatSearch').value.toLowerCase();
  const conversationsList = document.getElementById('conversationsList');
  const searchResultsContainer = document.getElementById('searchResultsContainer');

  if (query.length > 0) {
    conversationsList.style.display = 'none';
    searchResultsContainer.style.display = 'block';
    searchResultsContainer.innerHTML = '<div style="padding:40px; text-align:center;"><i class="fas fa-spinner fa-spin"></i></div>';

    // Global user search
    fetch(base + '/api/chat_search_users.php?q=' + encodeURIComponent(query))
      .then(r => r.json())
      .then(d => {
        searchResultsContainer.innerHTML = '';
        if (!d.users || !d.users.length) {
          searchResultsContainer.innerHTML = '<div class="empty-state" style="padding:40px;"><i class="fas fa-search"></i><p>No users found.</p></div>';
          return;
        }
        d.users.forEach(user => {
          const item = document.createElement('div');
          item.className = 'notif-item-v2'; // Re-use existing styling
          item.onclick = () => openChat(user.id, user.full_name);
          item.innerHTML = `
            <div style="margin-right:12px;">${user.avatar_path ? `<img src="${base}/uploads/avatars/${user.avatar_path}" style="width:44px;height:44px;border-radius:50%;object-fit:cover;">` : `<div style="width:44px;height:44px;border-radius:50%;background:${user.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;">${user.initials}</div>`}</div>
            <div style="flex:1;">
              <div style="font-weight:700;">${user.full_name}</div>
              <div style="font-size:13px; color:var(--text2);">@${user.username}</div>
            </div>
            <button class="btn btn-sm btn-primary" onclick="event.stopPropagation(); openChat(${user.id}, '${encodeURIComponent(user.full_name)}')">Chat</button>
          `;
          searchResultsContainer.appendChild(item);
        });
      });
  } else {
    conversationsList.style.display = 'block';
    searchResultsContainer.style.display = 'none';
    loadConversations(); // Reload conversations when search is cleared
  }
}

// Polling
setInterval(() => {
  if (currentChatUserId) loadMessages();
  const query = document.getElementById('chatSearch').value.toLowerCase();
  if (query.length === 0) {
    loadConversations();
  }
}, 8000);

// Initial load
loadConversations();
<?php if ($targetUser): ?>
openChat(<?= $targetUser['id'] ?>, '<?= addslashes($targetUser['full_name']) ?>');
<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>