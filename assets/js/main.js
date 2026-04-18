/**
 * SocialWave – Main JavaScript v2.0
 * Full AJAX: comments (like/edit/delete/reply/report/hide), stories, posts, search
 */

const BASE = document.querySelector('meta[name="base-url"]')?.content || '';
const CSRF = () => document.querySelector('meta[name="csrf"]')?.content || '';

// ── Utility ──────────────────────────────────────────────────
function api(url, data) {
  return fetch(url, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
    body: JSON.stringify(data)
  }).then(r => r.json()).catch(() => ({ success: false, error: 'Network error' }));
}

function showFlash(msg, type = 'success', duration = 4000) {
  document.querySelectorAll('.flash-js').forEach(e => e.remove());
  const el = document.createElement('div');
  el.className = `flash flash-${type} flash-js`;
  const icon = type === 'success' ? 'check-circle' : type === 'error' ? 'times-circle' : 'info-circle';
  el.innerHTML = `<i class="fas fa-${icon}"></i> ${msg} <button onclick="this.parentElement.remove()"><i class="fas fa-times"></i></button>`;
  document.body.appendChild(el);
  if (duration > 0) setTimeout(() => { el.style.animation = 'slideIn .3s reverse forwards'; setTimeout(() => el.remove(), 300); }, duration);
}

// Auto-dismiss server flash
setTimeout(() => {
  const f = document.getElementById('flashMsg');
  if (f) { f.style.animation = 'slideIn .3s reverse forwards'; setTimeout(() => f.remove(), 300); }
}, 3500);

// ── Navbar dropdown ──────────────────────────────────────────
document.addEventListener('click', e => {
  const avatarBtn = document.getElementById('navAvatarBtn');
  const dropdown  = document.getElementById('navDropdown');
  if (avatarBtn && dropdown) {
    if (avatarBtn.contains(e.target)) dropdown.classList.toggle('open');
    else dropdown.classList.remove('open');
  }
  if (!e.target.closest('.post-menu')) {
    document.querySelectorAll('.post-dropdown.open').forEach(d => d.classList.remove('open'));
  }
  if (!e.target.closest('.comment-menu')) {
    document.querySelectorAll('.comment-menu-dropdown.open').forEach(d => d.classList.remove('open'));
  }
});

// ── Search ───────────────────────────────────────────────────
const searchInput   = document.getElementById('globalSearch');
const searchResults = document.getElementById('searchResults');
let searchTimer;
if (searchInput) {
  searchInput.addEventListener('input', () => {
    clearTimeout(searchTimer);
    const q = searchInput.value.trim();
    if (q.length < 2) { searchResults.classList.remove('open'); return; }
    searchTimer = setTimeout(() => {
      fetch(`${BASE}/api/search.php?q=${encodeURIComponent(q)}`)
        .then(r => r.json())
        .then(data => {
          if (!data.length) {
            searchResults.innerHTML = '<div class="search-item" style="color:#9ca3af;font-size:13px;">No results found</div>';
          } else {
            searchResults.innerHTML = data.map(item => {
              if (item.type === 'user') {
                return `<div class="search-item">
                  <a href="${BASE}/pages/profile.php?u=${item.slug}" style="display:flex;align-items:center;gap:10px;flex:1;">
                    <div style="width:36px;height:36px;border-radius:50%;background:${item.avatar_color};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:13px;flex-shrink:0;">${item.initials}</div>
                    <div><div style="font-weight:600;font-size:13px;">${item.full_name}</div><div style="font-size:12px;color:#9ca3af;">@${item.username}</div></div>
                  </a>
                  <button class="btn btn-ghost btn-xs" onclick="openChatWith(${item.id}, '${item.full_name.replace(/'/g, "\\'")}')" title="Message" style="margin-left:8px;"><i class="fas fa-comment-dots"></i></button>
                </div>`;
              } else if (item.type === 'post') {
                const img = item.images ? JSON.parse(item.images)[0] : null;
                const thumb = img ? `<img src="${BASE}/uploads/posts/${img}" style="width:36px;height:36px;border-radius:8px;object-fit:cover;flex-shrink:0;">` : `<div style="width:36px;height:36px;border-radius:8px;background:#eee;display:flex;align-items:center;justify-content:center;"><i class="fas fa-image"></i></div>`;
                return `<div class="search-item">
                  <a href="${BASE}/pages/post.php?p=${item.slug}" style="display:flex;align-items:center;gap:10px;flex:1;">
                    ${thumb}
                    <div style="flex:1;min-width:0;"><div style="font-weight:600;font-size:13px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${item.title || item.content.substring(0,50)}</div><div style="font-size:12px;color:#9ca3af;">by ${item.full_name}</div></div>
                  </a>
                  <button class="btn btn-ghost btn-xs" onclick="window.location='${BASE}/pages/post.php?p=${item.slug}#comments'" title="Comment" style="margin-left:8px;"><i class="fas fa-comment"></i></button>
                </div>`;
              }
            }).join('');
          }
          searchResults.classList.add('open');
        });
    }, 320);
  });
  document.addEventListener('click', e => { if (!searchInput.contains(e.target)) searchResults.classList.remove('open'); });
}

// ── Global Functions ──────────────────────────────────────────
function openChatWith(userId, name) {
  // Prevent self-messaging
  const currentUserId = parseInt(document.querySelector('meta[data-user-id]')?.getAttribute('data-user-id') || '0');
  if (currentUserId > 0 && userId === currentUserId) {
    showFlash('You cannot message yourself', 'error', 3000);
    return;
  }
  window.location.href = `${BASE}/pages/messenger.php?user_id=${userId}`;
}

// ── Smooth Horizontal Scroll Navigation ──────────────────
function smoothScroll(container, direction) {
  if (!container) return;
  const scrollAmount = 240; // Scroll 240px per arrow click
  const currentScroll = container.scrollLeft;
  const targetScroll = direction === 'right' 
    ? currentScroll + scrollAmount 
    : Math.max(0, currentScroll - scrollAmount);
  
  container.scrollTo({
    left: targetScroll,
    behavior: 'smooth'
  });
  
  // Update arrow button states after scroll completes
  setTimeout(() => updateScrollArrows(container), 300);
}

function updateScrollArrows(scrollContainer) {
  if (!scrollContainer) return;
  
  const wrapper = scrollContainer.closest('.scroll-container-wrapper');
  if (!wrapper) return;
  
  const leftArrow = wrapper.querySelector('.scroll-arrow-left');
  const rightArrow = wrapper.querySelector('.scroll-arrow-right');
  
  if (leftArrow) {
    leftArrow.disabled = scrollContainer.scrollLeft <= 0;
  }
  if (rightArrow) {
    const maxScroll = scrollContainer.scrollWidth - scrollContainer.clientWidth;
    rightArrow.disabled = scrollContainer.scrollLeft >= maxScroll - 5; // 5px tolerance
  }
}

function initScrollArrows() {
  // Find all scroll containers
  document.querySelectorAll('.scroll-container-wrapper').forEach(wrapper => {
    const container = wrapper.querySelector('.scroll-container');
    if (!container) return;
    
    const leftArrow = wrapper.querySelector('.scroll-arrow-left');
    const rightArrow = wrapper.querySelector('.scroll-arrow-right');
    
    if (leftArrow && rightArrow) {
      // Add click event listeners
      leftArrow.addEventListener('click', (e) => {
        e.preventDefault();
        smoothScroll(container, 'left');
      });
      rightArrow.addEventListener('click', (e) => {
        e.preventDefault();
        smoothScroll(container, 'right');
      });
      
      // Update arrow state on scroll
      container.addEventListener('scroll', () => updateScrollArrows(container), false);
      
      // Initial state
      updateScrollArrows(container);
    }
  });
}

// Initialize scroll arrows when DOM is ready
if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', initScrollArrows);
} else {
  initScrollArrows();
}

// ── Post Modal ───────────────────────────────────────────────
const createPostModal = document.getElementById('createPostModal');
let isDraft = false;
let isPrivate = false;
let isClosedComments = false;

function togglePostChip(type) { toggleSwitch(type); }
function toggleSwitch(type, el) {
  if (type === 'draft') {
    isDraft = !isDraft;
    const sw = document.getElementById('swDraft');
    if (sw) sw.classList.toggle('sw-on', isDraft);
  } else if (type === 'private') {
    isPrivate = !isPrivate;
    const sw = document.getElementById('swPrivate');
    if (sw) sw.classList.toggle('sw-on', isPrivate);
  } else if (type === 'comments') {
    isClosedComments = !isClosedComments;
    const sw = document.getElementById('swComments');
    if (sw) sw.classList.toggle('sw-on', isClosedComments);
  }
}

function openPostModal() { if (createPostModal) createPostModal.style.display = 'flex'; }
function closePostModal() {
  if (!createPostModal) return;
  createPostModal.style.display = 'none';
  const pc = document.getElementById('postContent');
  const pt = document.getElementById('postTitle');
  const pa = document.getElementById('imgPreviewArea');
  const pi = document.getElementById('postImages');
  if (pc) pc.value = '';
  if (pt) pt.value = '';
  if (pa) pa.innerHTML = '';
  if (pi) pi.value = '';
  isDraft = false; isPrivate = false; isClosedComments = false;
  ['swDraft','swPrivate','swComments'].forEach(id => {
    const el = document.getElementById(id);
    if (el) el.classList.remove('sw-on');
  });
  const sc = document.getElementById('seoCharCount');
  if (sc) sc.textContent = '0';
  const sw = document.getElementById('seoMetaWrap');
  if (sw) sw.style.display = 'none';
  const sm = document.getElementById('postSeoMeta');
  if (sm) sm.value = '';
}

document.querySelectorAll('.open-post-modal, #mobileCreatePost').forEach(el => {
  el.addEventListener('click', e => { e.preventDefault(); openPostModal(); });
});

function insertEmoji(em, target) {
  const ta = (typeof target === 'string') ? document.getElementById(target) : target;
  if (!ta) return;
  const start = ta.selectionStart;
  const end   = ta.selectionEnd;
  const before = ta.value.slice(0, start);
  const after  = ta.value.slice(end);
  ta.value = before + em + after;
  const newPos = start + em.length;
  ta.setSelectionRange(newPos, newPos);
  ta.focus();
  ta.dispatchEvent(new Event('input', { bubbles: true }));
}

function toggleMiniEmojiPicker(id) {
  const p = document.getElementById(`emojiPicker-${id}`);
  if (p) p.style.display = p.style.display === 'none' ? 'grid' : 'none';
}

function previewImages(input) {
  const area = document.getElementById('imgPreviewArea');
  const files = input.files;
  
  // Validate files
  if (!files || files.length === 0) {
    area.innerHTML = '';
    return;
  }
  
  const validTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
  const maxSize = 10 * 1024 * 1024; // 10MB
  
  let isValid = true;
  Array.from(files).forEach((file, idx) => {
    if (!validTypes.includes(file.type)) {
      showFlash(`File ${idx + 1} (${file.name}) is not a supported format. Use JPG, PNG, GIF, or WebP.`, 'error');
      isValid = false;
    }
    if (file.size > maxSize) {
      showFlash(`File ${idx + 1} (${file.name}) exceeds 10MB limit.`, 'error');
      isValid = false;
    }
  });
  
  if (!isValid) {
    input.value = '';
    area.innerHTML = '';
    return;
  }
  
  area.innerHTML = '';
  Array.from(files).forEach((file, idx) => {
    const wrap = document.createElement('div');
    wrap.style.cssText = 'position:relative; display:inline-block; margin-right:8px; margin-bottom:8px;';
    
    const img = document.createElement('img');
    img.src = URL.createObjectURL(file);
    img.style.cssText = 'height:80px; max-width:120px; border-radius:8px; object-fit:cover; border:2px solid var(--border);';
    
    const removeBtn = document.createElement('button');
    removeBtn.type = 'button';
    removeBtn.innerHTML = '<i class="fas fa-times" style="color:#fff;"></i>';
    removeBtn.style.cssText = 'position:absolute; top:-6px; right:-6px; width:24px; height:24px; border-radius:50%; background:var(--danger); border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; font-size:11px;';
    removeBtn.onclick = (e) => {
      e.preventDefault();
      // Remove file from input
      const dt = new DataTransfer();
      Array.from(input.files).forEach((f, i) => {
        if (i !== idx) dt.items.add(f);
      });
      input.files = dt.files;
      previewImages(input);
    };
    
    wrap.appendChild(img);
    wrap.appendChild(removeBtn);
    area.appendChild(wrap);
  });
}

function submitPost() {
  const content = document.getElementById('postContent')?.value.trim();
  const title   = document.getElementById('postTitle')?.value.trim();
  const seoMeta = document.getElementById('postSeoMeta')?.value?.trim();
  const files   = document.getElementById('postImages')?.files;
  
  if (!content) { 
    showFlash('Please write something before posting.', 'error'); 
    return; 
  }
  
  const fd = new FormData();
  fd.append('content', content);
  fd.append('title', title || '');
  fd.append('is_private', isPrivate ? '1' : '0');
  fd.append('is_draft', isDraft ? '1' : '0');
  fd.append('close_comments', isClosedComments ? '1' : '0');
  fd.append('seo_meta', seoMeta || '');
  fd.append('csrf', CSRF());
  
  if (files && files.length > 0) {
    if (files.length > 10) {
      showFlash('Maximum 10 images allowed per post.', 'error');
      return;
    }
    Array.from(files).forEach(f => fd.append('images[]', f));
  }
  
  const btn = document.getElementById('submitPostBtn');
  if (btn) { 
    btn.disabled = true; 
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Posting...'; 
  }
  
  fetch(`${BASE}/api/post_create.php`, { method: 'POST', body: fd })
    .then(r => r.text())
    .then(text => {
      try {
        return JSON.parse(text);
      } catch (err) {
        console.error('Invalid JSON response:', text);
        throw new Error('Server response was invalid');
      }
    })
    .then(data => {
      if (data.success) {
        closePostModal();
        showFlash(isDraft ? 'Draft saved!' : 'Post published!');
        setTimeout(() => location.reload(), 900);
      } else {
        showFlash(data.error || 'Failed to create post.', 'error');
        if (btn) { 
          btn.disabled = false; 
          btn.innerHTML = '<i class="fas fa-paper-plane"></i> Post'; 
        }
      }
    })
    .catch(err => {
      console.error('Post creation error:', err);
      showFlash('Error publishing post. Please try again.', 'error');
      if (btn) { 
        btn.disabled = false; 
        btn.innerHTML = '<i class="fas fa-paper-plane"></i> Post'; 
      }
    });
}

// ── Image Sliders ─────────────────────────────────────────────
function initSliders() {
  document.querySelectorAll('.post-images[data-slider]:not([data-slider-init])').forEach(slider => {
    slider.dataset.sliderInit = '1';
    const track = slider.querySelector('.slider-track');
    const dots  = slider.querySelectorAll('.slider-dot');
    if (!track) return;
    let cur = 0, total = track.children.length;
    if (total < 2) { slider.querySelectorAll('.slider-btn,.slider-dots').forEach(e => e.style.display = 'none'); return; }
    function go(n) {
      cur = (n + total) % total;
      track.style.transform = `translateX(-${cur * 100}%)`;
      dots.forEach((d, i) => d.classList.toggle('active', i === cur));
    }
    slider.querySelector('.prev')?.addEventListener('click', e => { e.stopPropagation(); go(cur - 1); });
    slider.querySelector('.next')?.addEventListener('click', e => { e.stopPropagation(); go(cur + 1); });
    dots.forEach((d, i) => d.addEventListener('click', () => go(i)));
    // Swipe support
    let tx = 0;
    track.addEventListener('touchstart', e => { tx = e.touches[0].clientX; }, { passive: true });
    track.addEventListener('touchend', e => {
      const dx = tx - e.changedTouches[0].clientX;
      if (Math.abs(dx) > 40) go(dx > 0 ? cur + 1 : cur - 1);
    });
  });
}
document.addEventListener('DOMContentLoaded', initSliders);

// ── Image Viewer (Split View) ────────────────────────────────
let ivCurrentPostId = null;
let ivCurrentIndex = 0;
let ivImages = [];

function openIv(postId, index) {
  const slider = document.getElementById(`slider-${postId}`);
  if (!slider) return;
  
  ivCurrentPostId = postId;
  ivCurrentIndex = index;
  ivImages = Array.from(slider.querySelectorAll('.slider-track img')).map(img => ({
    src: img.src,
    postId: img.dataset.postId,
    postSlug: img.dataset.postSlug,
    authorName: img.dataset.authorName,
    authorSlug: img.dataset.authorSlug,
    authorAvatar: img.dataset.authorAvatarHtml,
    postTime: img.dataset.postTime,
    liked: img.dataset.liked === '1'
  }));

  const m = document.getElementById('imageModal');
  if (m) {
    m.style.display = 'flex';
    document.body.style.overflow = 'hidden';
    renderIv();
  }
}

function renderIv() {
  const imgData = ivImages[ivCurrentIndex];
  if (!imgData) return;

  const mi = document.getElementById('modalImage');
  if (mi) mi.src = imgData.src;

  const authInfo = document.getElementById('ivAuthorInfo');
  if (authInfo) {
    authInfo.innerHTML = `
      <a href="${BASE}/pages/profile.php?u=${imgData.authorSlug}">${imgData.authorAvatar}</a>
      <a href="${BASE}/pages/profile.php?u=${imgData.authorSlug}" class="username" style="color:var(--text);text-decoration:none;">${imgData.authorName}</a>
    `;
  }

  const timeInfo = document.getElementById('ivPostTime');
  if (timeInfo) timeInfo.textContent = imgData.postTime;

  const likeBtn = document.getElementById('ivLikeBtn');
  if (likeBtn) {
    likeBtn.classList.toggle('liked', imgData.liked);
    likeBtn.innerHTML = imgData.liked ? '<i class="fas fa-heart"></i>' : '<i class="far fa-heart"></i>';
  }

  const viewPostBtn = document.getElementById('ivViewPostBtn');
  if (viewPostBtn) {
    viewPostBtn.onclick = () => { location.href = `${BASE}/pages/post.php?p=${imgData.postSlug}`; };
  }

  // Photo counter
  const counter = document.getElementById('ivPhotoCounter');
  if (counter) {
    counter.textContent = `${ivCurrentIndex + 1} / ${ivImages.length}`;
  }

  // Nav buttons visibility
  document.getElementById('ivPrevBtn').style.display = ivImages.length > 1 ? 'flex' : 'none';
  document.getElementById('ivNextBtn').style.display = ivImages.length > 1 ? 'flex' : 'none';
}

function ivNext() {
  ivCurrentIndex = (ivCurrentIndex + 1) % ivImages.length;
  renderIv();
}

function ivPrev() {
  ivCurrentIndex = (ivCurrentIndex - 1 + ivImages.length) % ivImages.length;
  renderIv();
}

function ivToggleLike() {
  const imgData = ivImages[ivCurrentIndex];
  const postId = imgData.postId;
  
  api(`${BASE}/api/like.php`, { post_id: postId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        // Update local state
        imgData.liked = data.liked;
        
        // Update all images in this post (since they all belong to same post)
        ivImages.forEach(img => img.liked = data.liked);
        
        // Update post card in background
        const postCardBtn = document.querySelector(`#post-${postId} .action-btn.liked, #post-${postId} .action-btn:not(.liked)`);
        if (postCardBtn) {
           postCardBtn.classList.toggle('liked', data.liked);
           const icon = postCardBtn.querySelector('i');
           if (icon) icon.className = data.liked ? 'fas fa-heart' : 'far fa-heart';
           const cnt = postCardBtn.querySelector('.like-count');
           if (cnt) cnt.textContent = data.count;
        }
        
        renderIv();
      }
    });
}

function closeImageModal() {
  const m = document.getElementById('imageModal');
  if (m) {
    m.style.display = 'none';
    document.body.style.overflow = '';
  }
}

// ── Keyboard & Outside Clicks ────────────────────────────────
document.addEventListener('keydown', e => {
  if (e.key === 'Escape') { closeImageModal(); closeStoryViewer(); closePostModal(); }
  if (e.key === 'ArrowRight' && document.getElementById('imageModal').style.display === 'flex') ivNext();
  if (e.key === 'ArrowLeft' && document.getElementById('imageModal').style.display === 'flex') ivPrev();
});
document.addEventListener('click', e => {
  if (e.target.id === 'imageModal') closeImageModal();
});

// ── Like Post ─────────────────────────────────────────────────
function toggleLike(postId, btn) {
  api(`${BASE}/api/like.php`, { post_id: postId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        btn.classList.toggle('liked', data.liked);
        const icon = btn.querySelector('i');
        if (icon) { icon.className = data.liked ? 'fas fa-heart' : 'far fa-heart'; }
        const cnt = btn.querySelector('.like-count, span:not(.fas):not(.far)');
        if (cnt) cnt.textContent = data.count;
        if (data.liked && icon) { icon.style.animation = 'none'; void icon.offsetWidth; icon.style.animation = 'heartPop .35s ease'; }
      } else if (data.redirect) { location.href = data.redirect; }
    });
}

function reactToPost(postId, type, el) {
  api(`${BASE}/api/like.php`, { post_id: postId, type: type, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        // Update UI similarly
        const btn = el.closest('.reaction-container').querySelector('.action-btn');
        btn.classList.toggle('liked', data.liked);
        const icon = btn.querySelector('i');
        if (icon) { icon.className = data.liked ? 'fas fa-heart' : 'far fa-heart'; }
        const cnt = btn.querySelector('.like-count, span:not(.fas):not(.far)');
        if (cnt) cnt.textContent = data.count;
        if (data.liked && icon) { icon.style.animation = 'none'; void icon.offsetWidth; icon.style.animation = 'heartPop .35s ease'; }
      }
    });
}

// ── Comment Like ──────────────────────────────────────────────
function toggleCommentLike(commentId, btn) {
  api(`${BASE}/api/comment_like.php`, { comment_id: commentId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        btn.classList.toggle('liked', data.liked);
        const icon = btn.querySelector('i');
        if (icon) icon.className = data.liked ? 'fas fa-heart' : 'far fa-heart';
        const cnt = btn.querySelector('.like-count');
        if (cnt) cnt.textContent = data.count > 0 ? data.count : '';
      }
    });
}

// ── Toggle Comments ───────────────────────────────────────────
function toggleComments(postId) {
  const section = document.getElementById(`comments-${postId}`);
  if (!section) return;
  if (section.classList.contains('hidden')) {
    section.classList.remove('hidden');
    if (!section.dataset.loaded) loadComments(postId);
  } else {
    section.classList.add('hidden');
  }
}

function loadComments(postId, offset = 0) {
  const section = document.getElementById(`comments-${postId}`);
  if (!section) return;
  const list = section.querySelector('.comments-list');
  if (!list) return;
  if (offset === 0) {
    section.dataset.loaded = '1';
    list.innerHTML = `<div class="comments-loading"><i class="fas fa-spinner fa-spin"></i> Loading comments...</div>`;
  }
  fetch(`${BASE}/api/comments_get.php?post_id=${postId}&offset=${offset}`)
    .then(r => r.json())
    .then(data => {
      if (offset === 0) list.innerHTML = '';
      if (data.comments && data.comments.length) {
        data.comments.forEach(c => list.appendChild(buildCommentEl(c, postId)));
      } else if (offset === 0) {
        list.innerHTML = '<div class="no-comments"><i class="far fa-comment-dots" style="font-size:24px;display:block;margin-bottom:8px;opacity:.3;"></i>No comments yet. Be the first!</div>';
      }
      // Load more button
      const existingLM = section.querySelector('.load-more-comments');
      if (existingLM) existingLM.remove();
      if (data.has_more) {
        const lm = document.createElement('button');
        lm.className = 'load-more-comments';
        lm.innerHTML = `<i class="fas fa-chevron-down"></i> Load more comments`;
        lm.onclick = () => { lm.remove(); loadComments(postId, (data.next_offset)); };
        list.after(lm);
      }
    });
}

function buildCommentEl(c, postId, isReply = false) {
  const wrap = document.createElement('div');
  wrap.className = isReply ? 'reply-item' : 'comment-item';
  wrap.id = `comment-${c.id}`;
  const initials = c.initials || c.full_name?.split(' ').map(w => w[0]).join('').toUpperCase() || '?';
  const avatarHtml = c.avatar_path
    ? `<img src="${BASE}/uploads/avatars/${c.avatar_path}" style="width:${isReply?'30px':'38px'};height:${isReply?'30px':'38px'};border-radius:50%;object-fit:cover;flex-shrink:0;" alt="">`
    : `<div style="width:${isReply?'30px':'38px'};height:${isReply?'30px':'38px'};border-radius:50%;background:${c.avatar_color||'#6C63FF'};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:${isReply?'11px':'13px'};flex-shrink:0;">${initials}</div>`;
  const likeCount = parseInt(c.like_count || 0);
  const likeCountHtml = likeCount > 0 ? ` <span class="like-count">${likeCount}</span>` : `<span class="like-count"></span>`;
  const actionsHtml = `
    <button class="comment-action-btn ${c.user_liked ? 'liked' : ''}" onclick="toggleCommentLike(${c.id}, this)" title="Like">
      <i class="${c.user_liked ? 'fas' : 'far'} fa-heart"></i>${likeCountHtml}
    </button>
    ${!isReply ? `<button class="comment-action-btn" onclick="toggleReply(${c.id})" title="Reply"><i class="far fa-comment"></i> Reply</button>` : ''}
  `;
  const menuItems = buildCommentMenu(c, postId, isReply);
  const replySection = !isReply && c.reply_count > 0 ? `
    <div class="comment-replies-wrap">
      <button class="toggle-replies-btn" id="toggleReplies-${c.id}" onclick="toggleReplies(${c.id})">
        <i class="fas fa-chevron-right"></i>
        View ${c.reply_count} repl${c.reply_count === 1 ? 'y' : 'ies'}
      </button>
      <div class="comment-replies" id="replies-${c.id}"></div>
    </div>
  ` : (!isReply ? `<div class="comment-replies-wrap"><div class="comment-replies" id="replies-${c.id}" style="display:none;"></div></div>` : '');
  const replyInputHtml = !isReply ? `
    <div class="reply-input-wrap hidden" id="replyInput-${c.id}">
      <input type="text" class="reply-text-input" placeholder="Write a reply..." onkeydown="if(event.key==='Enter')submitReply(${c.id},${postId},this)">
      <button class="reply-send-btn" onclick="submitReply(${c.id},${postId},this.previousElementSibling)" title="Send"><i class="fas fa-paper-plane"></i></button>
    </div>
  ` : '';
  const textDisplay = c.is_hidden ? '<em style="color:var(--text3);font-size:12px;">[Hidden by post owner]</em>' : escHtml(c.content);
  wrap.innerHTML = `
    ${avatarHtml}
    <div class="comment-right">
      <div class="comment-bubble">
        <div class="comment-author-row">
          <a href="${BASE}/pages/profile.php?u=${c.username}" class="comment-author">${escHtml(c.full_name)}</a>
          <span class="comment-time">${c.time_ago}</span>
        </div>
        <div class="comment-text" id="commentText-${c.id}">${textDisplay}</div>
        <div class="comment-edit-wrap" id="commentEditWrap-${c.id}">
          <textarea class="comment-edit-input" id="commentEditInput-${c.id}">${escHtml(c.content)}</textarea>
          <div class="comment-edit-actions">
            <button class="comment-edit-cancel" onclick="cancelEditComment(${c.id})">Cancel</button>
            <button class="comment-edit-save" onclick="saveEditComment(${c.id},${postId})">Save</button>
          </div>
        </div>
      </div>
      <div class="comment-action-row">
        ${actionsHtml}
        <div class="comment-menu">
          <button class="comment-menu-btn" onclick="toggleCommentMenu(${c.id})" title="More"><i class="fas fa-ellipsis-h"></i></button>
          <div class="comment-menu-dropdown" id="commentMenu-${c.id}">
            ${menuItems}
          </div>
        </div>
      </div>
      ${replySection}
      ${replyInputHtml}
    </div>
  `;
  return wrap;
}

function buildCommentMenu(c, postId, isReply) {
  let html = '';
  // Always: report
  html += `<button onclick="reportComment(${c.id});toggleCommentMenu(${c.id})"><i class="fas fa-flag"></i> Report</button>`;
  if (c.is_own) {
    html += `<button onclick="startEditComment(${c.id});toggleCommentMenu(${c.id})"><i class="fas fa-pencil-alt"></i> Edit</button>`;
    html += `<button class="danger" onclick="deleteComment(${c.id},${postId});toggleCommentMenu(${c.id})"><i class="fas fa-trash"></i> Delete</button>`;
  }
  if (c.is_post_owner) {
    html += `<button onclick="hideComment(${c.id},${postId});toggleCommentMenu(${c.id})"><i class="fas fa-eye-slash"></i> ${c.is_hidden ? 'Unhide' : 'Hide'}</button>`;
    if (!c.is_own) {
      html += `<button class="danger" onclick="deleteComment(${c.id},${postId});toggleCommentMenu(${c.id})"><i class="fas fa-trash"></i> Delete</button>`;
    }
  }
  return html;
}

function escHtml(str) {
  if (!str) return '';
  return str.replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;');
}

function toggleCommentMenu(id) {
  const menu = document.getElementById(`commentMenu-${id}`);
  if (!menu) return;
  document.querySelectorAll('.comment-menu-dropdown.open').forEach(m => { if (m !== menu) m.classList.remove('open'); });
  menu.classList.toggle('open');
}

// ── Submit Comment ─────────────────────────────────────────────
function submitComment(postId) {
  const section = document.getElementById(`comments-${postId}`);
  const input   = section?.querySelector('.comment-text-input');
  const text    = input?.value.trim();
  if (!text) return;
  const btn = section?.querySelector('.comment-send-btn');
  if (btn) btn.disabled = true;
  api(`${BASE}/api/comment_add.php`, { post_id: postId, content: text, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        input.value = '';
        input.style.height = '';
        const list = section.querySelector('.comments-list');
        const noC  = list?.querySelector('.no-comments');
        if (noC) noC.remove();
        // Build new comment element
        const newEl = buildCommentEl(data.comment, postId);
        newEl.classList.add('new-comment');
        list?.appendChild(newEl);
        setTimeout(() => newEl.classList.remove('new-comment'), 2500);
        newEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        // Update count
        const countEl = document.querySelector(`[data-post-comments="${postId}"]`);
        if (countEl) countEl.textContent = parseInt(countEl.textContent || 0) + 1;
      } else {
        showFlash(data.error || 'Failed to add comment.', 'error');
      }
      if (btn) btn.disabled = false;
    });
}

function insertEmojiIntoInput(input, emoji) {
  if (!input) return;
  const start = input.selectionStart || 0;
  const end = input.selectionEnd || 0;
  const value = input.value || '';
  input.value = value.slice(0, start) + emoji + value.slice(end);
  const newPos = start + emoji.length;
  input.selectionStart = input.selectionEnd = newPos;
  input.focus();
}

function toggleMainEmojiPicker() {
  const picker = document.getElementById('mainEmojiPicker');
  const input  = document.getElementById('mainCommentInput');
  if (!picker || !input) return;

  if (picker.style.display === 'block') {
    picker.style.display = 'none';
    return;
  }

  const emojis = ['😊','❤️','😂','🔥','👏','😍','🙌','✨','💯','🎉','😢','💪','🤔','😎','😉','😄','🙂','😱','😜','😇'];
  picker.innerHTML = emojis.map(e => `<button type="button" class="emoji-btn" style="background:transparent;border:none;padding:4px 6px;margin:2px;font-size:18px;cursor:pointer;" onclick="insertEmojiIntoInput(document.getElementById('mainCommentInput'), '${e}')">${e}</button>`).join('');
  picker.style.display = 'block';
}

document.addEventListener('click', e => {
  const picker = document.getElementById('mainEmojiPicker');
  if (!picker) return;
  const target = e.target;
  if (target.closest('#mainEmojiPicker') || target.closest('.comment-emoji-trigger')) return;
  picker.style.display = 'none';
});

// Auto-resize comment textarea
document.addEventListener('input', e => {
  if (e.target.classList.contains('comment-text-input') || e.target.classList.contains('comment-edit-input')) {
    e.target.style.height = 'auto';
    e.target.style.height = Math.min(e.target.scrollHeight, 140) + 'px';
  }
});
// Enter to submit (Shift+Enter for newline)
document.addEventListener('keydown', e => {
  if (e.target.classList.contains('comment-text-input') && e.key === 'Enter' && !e.shiftKey) {
    e.preventDefault();
    const section = e.target.closest('.comments-section');
    const postId  = section?.id.replace('comments-', '');
    if (postId) submitComment(postId);
  }
});

// ── Edit Comment ──────────────────────────────────────────────
function startEditComment(id) {
  const textEl = document.getElementById(`commentText-${id}`);
  const editWrap= document.getElementById(`commentEditWrap-${id}`);
  if (!textEl || !editWrap) return;
  textEl.style.display = 'none';
  editWrap.style.display = 'block';
  const input = document.getElementById(`commentEditInput-${id}`);
  if (input) { input.focus(); input.selectionEnd = input.value.length; }
}

function cancelEditComment(id) {
  document.getElementById(`commentText-${id}`)?.style && (document.getElementById(`commentText-${id}`).style.display = '');
  document.getElementById(`commentEditWrap-${id}`)?.style && (document.getElementById(`commentEditWrap-${id}`).style.display = 'none');
}

function saveEditComment(id, postId) {
  const input = document.getElementById(`commentEditInput-${id}`);
  const text  = input?.value.trim();
  if (!text) { showFlash('Comment cannot be empty.', 'error'); return; }
  api(`${BASE}/api/comment_edit.php`, { comment_id: id, content: text, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        document.getElementById(`commentText-${id}`).innerHTML = escHtml(text);
        cancelEditComment(id);
        showFlash('Comment updated.');
      } else {
        showFlash(data.error || 'Failed to edit.', 'error');
      }
    });
}

// ── Delete Comment ─────────────────────────────────────────────
function deleteComment(id, postId) {
  if (!confirm('Delete this comment permanently?')) return;
  api(`${BASE}/api/comment_delete.php`, { comment_id: id, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        const el = document.getElementById(`comment-${id}`);
        if (el) { el.style.transition = 'opacity .25s,transform .25s'; el.style.opacity = '0'; el.style.transform = 'translateY(-6px)'; setTimeout(() => el.remove(), 250); }
        const countEl = document.querySelector(`[data-post-comments="${postId}"]`);
        if (countEl) countEl.textContent = Math.max(0, parseInt(countEl.textContent || 1) - 1);
        showFlash('Comment deleted.');
      } else {
        showFlash(data.error || 'Failed to delete.', 'error');
      }
    });
}

// ── Hide Comment ──────────────────────────────────────────────
function hideComment(id, postId) {
  api(`${BASE}/api/comment_hide.php`, { comment_id: id, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        const textEl = document.getElementById(`commentText-${id}`);
        if (textEl) textEl.innerHTML = data.hidden
          ? '<em style="color:var(--text3);font-size:12px;">[Hidden by post owner]</em>'
          : textEl.dataset.original || textEl.innerHTML;
        showFlash(data.hidden ? 'Comment hidden.' : 'Comment visible.');
      }
    });
}

// ── Report Comment ─────────────────────────────────────────────
function reportComment(id) {
  api(`${BASE}/api/report.php`, { comment_id: id, reason: 'inappropriate', csrf: CSRF() })
    .then(() => showFlash('Comment reported. Thank you.'));
}

// ── Replies ───────────────────────────────────────────────────
function toggleReply(commentId) {
  const wrap = document.getElementById(`replyInput-${commentId}`);
  if (!wrap) return;
  const isHidden = wrap.classList.contains('hidden');
  wrap.classList.toggle('hidden', !isHidden);
  if (isHidden) wrap.querySelector('input')?.focus();
}

function toggleReplies(commentId) {
  const repliesEl = document.getElementById(`replies-${commentId}`);
  const btn       = document.getElementById(`toggleReplies-${commentId}`);
  if (!repliesEl) return;
  const isOpen = repliesEl.classList.contains('open');
  if (!isOpen && !repliesEl.dataset.loaded) {
    loadReplies(commentId);
  } else {
    repliesEl.classList.toggle('open', !isOpen);
    if (btn) btn.classList.toggle('open', !isOpen);
  }
}

function loadReplies(commentId) {
  const repliesEl = document.getElementById(`replies-${commentId}`);
  const btn       = document.getElementById(`toggleReplies-${commentId}`);
  if (!repliesEl) return;
  repliesEl.innerHTML = '<div style="padding:8px 0;color:var(--text3);font-size:12px;"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
  repliesEl.classList.add('open');
  if (btn) btn.classList.add('open');
  fetch(`${BASE}/api/replies_get.php?comment_id=${commentId}`)
    .then(r => r.json())
    .then(data => {
      repliesEl.innerHTML = '';
      repliesEl.dataset.loaded = '1';
      if (data.replies && data.replies.length) {
        data.replies.forEach(r => repliesEl.appendChild(buildCommentEl(r, r.post_id, true)));
      }
    });
}

function submitReply(commentId, postId, inputEl) {
  const text = inputEl?.value.trim();
  if (!text) return;
  inputEl.disabled = true;
  api(`${BASE}/api/comment_add.php`, { post_id: postId, content: text, parent_id: commentId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        inputEl.value = '';
        inputEl.disabled = false;
        // Show replies
        const repliesEl = document.getElementById(`replies-${commentId}`);
        if (repliesEl) {
          repliesEl.classList.add('open');
          const newReply = buildCommentEl(data.comment, postId, true);
          repliesEl.appendChild(newReply);
          if (!repliesEl.dataset.loaded) repliesEl.dataset.loaded = '1';
        }
        // Update toggle btn text
        const btn = document.getElementById(`toggleReplies-${commentId}`);
        if (btn) {
          const current = parseInt(btn.textContent.match(/\d+/) || 0) + 1;
          btn.innerHTML = `<i class="fas fa-chevron-right"></i> View ${current} repl${current === 1 ? 'y' : 'ies'}`;
          btn.classList.add('open');
        }
        toggleReply(commentId);
        // Update count
        const countEl = document.querySelector(`[data-post-comments="${postId}"]`);
        if (countEl) countEl.textContent = parseInt(countEl.textContent || 0) + 1;
      } else {
        showFlash(data.error || 'Failed to post reply.', 'error');
        inputEl.disabled = false;
      }
    });
}

// ── Share ─────────────────────────────────────────────────────
function sharePost(postId, slug, title) {
  const url = `${location.origin}${BASE}/pages/post.php?p=${slug}`;
  const text = encodeURIComponent(title || `Check out this post on SocialWave: ${slug}`);
  const encodedUrl = encodeURIComponent(url);
  
  const shareModal = document.createElement('div');
  shareModal.style.cssText = `
    position: fixed; top: 0; left: 0; right: 0; bottom: 0; 
    background: rgba(0,0,0,0.5); display: flex; align-items: center; 
    justify-content: center; z-index: 9999; animation: fadeIn .25s;
  `;
  shareModal.innerHTML = `
    <div style="background:var(--bg); border-radius:16px; padding:24px; max-width:360px; box-shadow:0 10px 40px rgba(0,0,0,0.2); animation: slideUp .25s;">
      <h3 style="margin:0 0 16px 0; font-size:18px;"><i class="fas fa-share-alt"></i> Share This Post</h3>
      <p style="color:var(--text2); font-size:13px; margin:0 0 16px 0;">Share with your friends on:</p>
      <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
        <a href="https://wa.me/?text=${text}%20${encodedUrl}" target="_blank" rel="noopener" class="share-btn" style="background:#25D366; color:#fff; padding:12px; border-radius:10px; text-align:center; text-decoration:none; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fab fa-whatsapp"></i> WhatsApp
        </a>
        <a href="https://www.facebook.com/sharer/sharer.php?u=${encodedUrl}" target="_blank" rel="noopener" class="share-btn" style="background:#1877F2; color:#fff; padding:12px; border-radius:10px; text-align:center; text-decoration:none; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fab fa-facebook"></i> Facebook
        </a>
        <a href="https://twitter.com/intent/tweet?url=${encodedUrl}&text=${text}" target="_blank" rel="noopener" class="share-btn" style="background:#1DA1F2; color:#fff; padding:12px; border-radius:10px; text-align:center; text-decoration:none; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fab fa-twitter"></i> Twitter
        </a>
        <a href="mailto:?subject=${encodeURIComponent(title || 'Check this post')}&body=${text}%20${encodedUrl}" class="share-btn" style="background:#EA4335; color:#fff; padding:12px; border-radius:10px; text-align:center; text-decoration:none; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fas fa-envelope"></i> Email
        </a>
        <a href="https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}" target="_blank" rel="noopener" class="share-btn" style="background:#0A66C2; color:#fff; padding:12px; border-radius:10px; text-align:center; text-decoration:none; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fab fa-linkedin"></i> LinkedIn
        </a>
        <button onclick="copyShareLink('${url}')" class="share-btn" style="background:var(--border); color:var(--text); padding:12px; border:none; border-radius:10px; text-align:center; font-weight:500; font-size:14px; display:flex; align-items:center; justify-content:center; gap:8px; cursor:pointer;">
          <i class="fas fa-copy"></i> Copy Link
        </button>
      </div>
      <button onclick="this.closest('div').parentElement.remove()" style="width:100%; padding:8px; margin-top:16px; background:var(--border); border:none; border-radius:8px; cursor:pointer; color:var(--text); font-weight:500;">Close</button>
    </div>
  `;
  document.body.appendChild(shareModal);
  shareModal.onclick = (e) => { if (e.target === shareModal) shareModal.remove(); };
  
  fetch(`${BASE}/api/share.php`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ post_id: postId })
  });
}

function copyShareLink(url) {
  navigator.clipboard?.writeText(url).then(() => {
    showFlash('Link copied to clipboard!');
    document.querySelector('.share-btn')?.closest('div').parentElement.remove();
  });
}

// ── Post Menu ─────────────────────────────────────────────────
function togglePostMenu(id) {
  const d = document.getElementById(`postMenu-${id}`);
  document.querySelectorAll('.post-dropdown.open').forEach(o => { if (o !== d) o.classList.remove('open'); });
  d?.classList.toggle('open');
}

function deletePost(postId) {
  if (!confirm('Delete this post permanently? This cannot be undone.')) return;
  api(`${BASE}/api/post_delete.php`, { post_id: postId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        const el = document.getElementById(`post-${postId}`);
        if (el) { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }
        showFlash('Post deleted.');
      } else { showFlash(data.error || 'Failed to delete.', 'error'); }
    });
}

function hidePost(postId) {
  const el = document.getElementById(`post-${postId}`);
  if (el) { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }
  togglePostMenu(postId);
}

function closeComments(postId) {
  api(`${BASE}/api/post_update.php`, { post_id: postId, field: 'comments_closed', value: 1, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        showFlash('Comments closed.');
        const section = document.getElementById(`comments-${postId}`);
        if (section) { section.innerHTML = '<div class="comments-closed-note"><i class="fas fa-ban"></i> Comments are closed for this post.</div>'; }
      }
      togglePostMenu(postId);
    });
}

// Report Post
let currentReportPostId = null;
function reportPost(postId) {
  currentReportPostId = postId;
  const m = document.getElementById('reportModal');
  if (m) m.style.display = 'flex';
  document.querySelectorAll('[name="reportReason"]').forEach(r => r.checked = false);
  const rd = document.getElementById('reportDetails');
  if (rd) rd.value = '';
  togglePostMenu(postId);
}
function submitReport() {
  const reason = document.querySelector('[name="reportReason"]:checked')?.value;
  if (!reason) { showFlash('Please select a reason.', 'error'); return; }
  const details = document.getElementById('reportDetails')?.value || '';
  api(`${BASE}/api/report.php`, { post_id: currentReportPostId, reason, details, csrf: CSRF() })
    .then(() => {
      const m = document.getElementById('reportModal');
      if (m) m.style.display = 'none';
      showFlash('Report submitted. Thank you.');
    });
}

// ── See More / Less ───────────────────────────────────────────
document.addEventListener('click', e => {
  if (e.target.classList.contains('see-more-btn')) {
    const card    = e.target.closest('.post-card');
    const full    = card?.querySelector('.post-content-full');
    const preview = card?.querySelector('.post-content-preview');
    const isExpanded = !full?.classList.contains('hidden');
    if (full)    full.classList.toggle('hidden', isExpanded);
    if (preview) preview.classList.toggle('hidden', !isExpanded);
  }
});

// ── Follow ────────────────────────────────────────────────────
function toggleFollow(userId, btn) {
  api(`${BASE}/api/follow.php`, { user_id: userId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        btn.classList.toggle('following', data.following);
        // Handle icon-only buttons (follow-icon-btn)
        if (btn.classList.contains('follow-icon-btn')) {
          btn.innerHTML = data.following
            ? '<i class="fas fa-check"></i>'
            : '<i class="fas fa-user-plus"></i>';
          btn.title = data.following ? 'Unfollow' : 'Follow';
        } else {
          btn.innerHTML = data.following
            ? '<i class="fas fa-check"></i> Following'
            : '<i class="fas fa-user-plus"></i> Follow';
        }
      } else if (data.redirect) { location.href = data.redirect; }
    });
}

// ── Stories ───────────────────────────────────────────────────
let currentStories = [], storyIndex = 0, storyTimer;

function openStory(stories, index = 0) {
  currentStories = stories;
  storyIndex = index;
  const overlay = document.getElementById('storyViewerOverlay');
  if (overlay) overlay.style.display = 'flex';
  renderStory();
}

function renderStory() {
  if (!currentStories.length) return;
  clearTimeout(storyTimer);
  const s = currentStories[storyIndex];
  // Progress bars
  const segWrap = document.getElementById('storyProgressBars');
  if (segWrap) {
    segWrap.innerHTML = currentStories.map((_, i) =>
      `<div class="story-progress-seg"><div class="fill" id="storyFill-${i}" style="width:${i < storyIndex ? '100%' : '0%'};transition:${i === storyIndex ? 'width 5s linear' : 'none'};"></div></div>`
    ).join('');
    if (storyIndex < currentStories.length) {
      setTimeout(() => {
        const fill = document.getElementById(`storyFill-${storyIndex}`);
        if (fill) fill.style.width = '100%';
      }, 60);
    }
  }
  // User info
  const ua = document.getElementById('storyUserInfo');
  if (ua) {
    ua.innerHTML = `
      <div style="width:34px;height:34px;border-radius:50%;background:${s.avatar_color||'#6C63FF'};display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:12px;flex-shrink:0;">${s.initials||'U'}</div>
      <div><strong>${escHtml(s.username)}</strong><br><span>${s.time_ago}</span></div>
    `;
  }
  // Content
  const ca = document.getElementById('storyContentArea');
  if (ca) {
    ca.style.background = '';
    if (s.type === 'image') {
      ca.innerHTML = `<img src="${BASE}/uploads/stories/${s.image_path}" alt="story">`;
    } else {
      ca.style.background = s.bg_color || '#6C63FF';
      const fontStyle = s.text_style_css || 'normal';
      ca.innerHTML = `<div class="story-text-content" style="font-style:${fontStyle.includes('italic')?'italic':'normal'};font-family:${fontStyle}">${escHtml(s.content)}</div>`;
    }
  }
  // Views
  const vb = document.getElementById('storyViewsBar');
  if (vb && s.views !== undefined) vb.innerHTML = `<i class="fas fa-eye"></i> ${s.views} view${s.views !== 1 ? 's' : ''}`;
  storyTimer = setTimeout(nextStory, 5000);
  // Record view
  if (s.id) {
    fetch(`${BASE}/api/story_view.php`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ story_id: s.id })
    });
  }
}

function nextStory() {
  if (storyIndex < currentStories.length - 1) { storyIndex++; renderStory(); }
  else closeStoryViewer();
}
function prevStory() {
  if (storyIndex > 0) { storyIndex--; renderStory(); }
}
function closeStoryViewer() {
  clearTimeout(storyTimer);
  const overlay = document.getElementById('storyViewerOverlay');
  if (overlay) overlay.style.display = 'none';
}

// Tap to next/prev
document.addEventListener('click', e => {
  if (e.target.id === 'storyTapPrev') prevStory();
  if (e.target.id === 'storyTapNext') nextStory();
  if (e.target.id === 'storyViewerOverlay') closeStoryViewer();
});

// ── Create Story ──────────────────────────────────────────────
let storyType = 'text', selectedBgColor = '#6C63FF', selectedTextStyle = 'Inter, sans-serif';
let storyImageFile = null;

function openCreateStory() {
  const m = document.getElementById('createStoryModal');
  if (m) { m.style.display = 'flex'; setStoryType('text'); }
}
function closeStoryModal() {
  const m = document.getElementById('createStoryModal');
  if (m) m.style.display = 'none';
  // reset
  storyType = 'text'; selectedBgColor = '#6C63FF'; storyImageFile = null;
  const tc = document.getElementById('storyTextContent'); if (tc) tc.value = '';
  const ic = document.getElementById('storyImgTextContent'); if (ic) ic.value = '';
  const pt = document.getElementById('storyPreviewText'); if (pt) pt.textContent = '';
  const il = document.getElementById('storyImgBgLayer'); if (il) { il.src=''; il.style.display='none'; }
  const io = document.getElementById('storyImgOverlay'); if (io) io.style.display='none';
  const pr = document.getElementById('storyPreview'); if (pr) pr.style.background='linear-gradient(135deg,#6C63FF,#FF6B6B)';
  const btn = document.getElementById('submitStoryBtn'); if (btn) { btn.disabled=false; btn.innerHTML='<i class="fas fa-paper-plane"></i> Share Story'; }
}

function setStoryType(t) {
  storyType = t;
  const textArea  = document.getElementById('storyTextArea');
  const imageArea = document.getElementById('storyImageArea');
  const preview   = document.getElementById('storyPreview');
  const imgLayer  = document.getElementById('storyImgBgLayer');
  const imgOverlay= document.getElementById('storyImgOverlay');
  if (textArea)  { textArea.style.display  = t === 'text'  ? 'flex' : 'none'; textArea.style.flexDirection='column'; }
  if (imageArea) { imageArea.style.display = t === 'image' ? 'flex' : 'none'; imageArea.style.flexDirection='column'; }
  if (t === 'text') {
    if (imgLayer)  imgLayer.style.display  = 'none';
    if (imgOverlay) imgOverlay.style.display = 'none';
    if (preview)   preview.style.background = selectedBgColor;
  }
  // update pill button styles
  document.querySelectorAll('.story-type-btn').forEach(b => {
    const on = b.dataset.type === t;
    b.classList.toggle('stp-active', on);
  });
}

function activateStoryTextEditor() {
  const panel = document.getElementById('storyTextOnImagePanel');
  if (panel) { panel.style.display = 'block'; document.getElementById('storyImgTextContent') && document.getElementById('storyImgTextContent').focus(); }
  const addBtn = document.getElementById('addTextHintBtn');
  if (addBtn) addBtn.style.display = 'none';
}

function updateStoryPreviewText(val) {
  const el = document.getElementById('storyPreviewText');
  if (el) el.textContent = val || '';
}

function pickStoryColor(color, el) {
  selectedBgColor = color;
  const preview = document.getElementById('storyPreview');
  if (preview) {
    if (storyType === 'text') { preview.style.background = color; }
    else {
      // on image mode, tint slightly
      const overlay = document.getElementById('storyImgOverlay');
      if (overlay) { overlay.style.display = 'block'; overlay.style.background = 'linear-gradient(to bottom,rgba(0,0,0,.3) 0%,transparent 40%,transparent 60%,rgba(0,0,0,.4) 100%)'; }
    }
  }
  document.querySelectorAll('.sc-color-dot').forEach(s => s.classList.remove('active'));
  if (el) el.classList.add('active');
}

function pickTextStyle(style, el) {
  selectedTextStyle = style;
  document.querySelectorAll('.sc-font-chip').forEach(s => s.classList.remove('active'));
  if (el) el.classList.add('active');
  const preview = document.getElementById('storyPreviewText');
  if (preview) preview.style.fontFamily = style;
}

function previewStoryImage(input) {
  if (!input.files[0]) return;
  storyImageFile = input.files[0];
  const reader = new FileReader();
  reader.onload = function(e) {
    const imgLayer = document.getElementById('storyImgBgLayer');
    if (imgLayer) { imgLayer.src = e.target.result; imgLayer.style.display = 'block'; }
    const zone = document.getElementById('storyUploadZone');
    if (zone) {
      zone.innerHTML = '<i class="fas fa-check-circle" style="font-size:28px;color:var(--primary);margin-bottom:8px;"></i>' +
        '<span style="font-size:14px;font-weight:600;color:var(--primary);">Photo ready!</span>' +
        '<span style="font-size:12px;color:var(--text3);margin-top:4px;">' + input.files[0].name + '</span>' +
        '<input type="file" id="storyImageFile" accept="image/*" style="display:none" onchange="previewStoryImage(this)">';
    }
    const addBtn = document.getElementById('addTextHintBtn');
    if (addBtn) addBtn.style.display = 'flex';
    const textPanel = document.getElementById('storyTextOnImagePanel');
    if (textPanel) textPanel.style.display = 'block';
  };
  reader.readAsDataURL(input.files[0]);
}

function submitStory() {
  const fd = new FormData();
  fd.append('type', storyType);
  fd.append('csrf', CSRF());
  if (storyType === 'text') {
    const content = document.getElementById('storyTextContent') ? document.getElementById('storyTextContent').value.trim() : '';
    if (!content) { showFlash('Please write something.', 'error'); return; }
    fd.append('content', content);
    fd.append('bg_color', selectedBgColor);
    fd.append('text_style', selectedTextStyle);
  } else {
    const fileInput = document.getElementById('storyImageFile');
    const f = (fileInput && fileInput.files[0]) || storyImageFile;
    if (!f) { showFlash('Please choose a photo.', 'error'); return; }
    fd.append('image', f);
    const overlayText = document.getElementById('storyImgTextContent') ? document.getElementById('storyImgTextContent').value.trim() : '';
    if (overlayText) fd.append('overlay_text', overlayText);
  }
  const btn = document.getElementById('submitStoryBtn');
  if (btn) { btn.disabled = true; btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sharing...'; }
  fetch(BASE + '/api/story_create.php', { method: 'POST', body: fd })
    .then(function(r) { return r.json(); })
    .then(function(d) {
      if (d.success) {
        document.getElementById('createStoryModal').style.display = 'none';
        showFlash('Story shared!');
        setTimeout(function() { location.reload(); }, 900);
      } else {
        showFlash(d.error || 'Failed to share story.', 'error');
        if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Share Story'; }
      }
    }).catch(function() {
      showFlash('Network error. Please try again.', 'error');
      if (btn) { btn.disabled = false; btn.innerHTML = '<i class="fas fa-paper-plane"></i> Share Story'; }
    });
}

document.querySelectorAll('.notif-item').forEach(item => {
  item.addEventListener('click', () => {
    const nid = item.dataset.nid;
    if (nid) fetch(`${BASE}/api/notif_read.php?id=${nid}`);
    item.classList.remove('unread');
  });
});

// ── Infinite Scroll ───────────────────────────────────────────
let isFetching = false, feedPage = 1;
const feedContainer = document.getElementById('feedContainer');
if (feedContainer) {
  window.addEventListener('scroll', () => {
    if (isFetching) return;
    if (window.innerHeight + window.scrollY >= document.body.offsetHeight - 400) {
      isFetching = true; feedPage++;
      fetch(`${BASE}/api/feed.php?page=${feedPage}`)
        .then(r => r.json())
        .then(data => {
          if (data.html) { feedContainer.insertAdjacentHTML('beforeend', data.html); initSliders(); }
          if (!data.html || !data.has_more) {
            if (feedPage > 2 && !document.getElementById('feedEnd')) {
              const end = document.createElement('div');
              end.id = 'feedEnd';
              end.style.cssText = 'text-align:center;padding:24px;color:var(--text3);font-size:13px;';
              end.innerHTML = '<i class="fas fa-check-circle"></i> You\'re all caught up!';
              feedContainer.after(end);
            }
          }
          isFetching = false;
        })
        .catch(() => { isFetching = false; });
    }
  }, { passive: true });
}

// ── Bookmark ──────────────────────────────────────────────────
function toggleBookmark(postId, btn) {
  api(`${BASE}/api/bookmark.php`, { post_id: postId, csrf: CSRF() })
    .then(data => {
      if (data.success) {
        const icon = btn.querySelector('i');
        if (icon) icon.className = data.bookmarked ? 'fas fa-bookmark' : 'far fa-bookmark';
        btn.title = data.bookmarked ? 'Remove bookmark' : 'Bookmark';
        showFlash(data.bookmarked ? 'Post bookmarked!' : 'Bookmark removed.');
      }
    });
}

// ═══════════════════════════════════════════════════════════════

// ═══════════════════════════════════════════════════════════════
// SW ADDITIONS — theme, follow fix, dropdowns, story, confirm
// ═══════════════════════════════════════════════════════════════

// ── Theme system ──────────────────────────────────────────────
function swApplyTheme(t) {
  document.documentElement.setAttribute('data-theme', t);
  localStorage.setItem('sw_theme', t);
  document.querySelectorAll('.theme-card').forEach(c => {
    c.classList.toggle('sw-active', c.dataset.theme === t);
  });
  showFlash(t.charAt(0).toUpperCase() + t.slice(1) + ' mode applied', 'success', 2000);
}
// Apply on every page load
(function() {
  var t = localStorage.getItem('sw_theme');
  if (t) document.documentElement.setAttribute('data-theme', t);
  document.addEventListener('DOMContentLoaded', function() {
    var t2 = localStorage.getItem('sw_theme') || 'auto';
    document.documentElement.setAttribute('data-theme', t2);
    document.querySelectorAll('.theme-card').forEach(function(c) {
      c.classList.toggle('sw-active', c.dataset.theme === t2);
    });
  });
})();

// ── Follow button — handles all button types correctly ────────
window.toggleFollow = function(userId, btn) {
  btn.disabled = true;
  api(`${BASE}/api/follow.php`, { user_id: userId, csrf: CSRF() })
    .then(data => {
      btn.disabled = false;
      if (data.success) {
        const isFollowing = data.following;
        // Icon-only round button (sidebar suggested users)
        if (btn.classList.contains('follow-icon-btn')) {
          btn.innerHTML = isFollowing
            ? '<i class="fas fa-check"></i>'
            : '<i class="fas fa-user-plus"></i>';
          btn.title = isFollowing ? 'Unfollow' : 'Follow';
          btn.classList.toggle('following', isFollowing);
          return;
        }
        // Explore inline style button (no btn class)
        if (btn.style.border || !btn.classList.contains('btn')) {
          btn.textContent = isFollowing ? '✓ Following' : '+ Follow';
          btn.style.color = isFollowing ? 'var(--text3)' : 'var(--primary)';
          btn.style.background = isFollowing ? 'var(--surface2)' : 'transparent';
          return;
        }
        // Standard btn button (profile, explore grid)
        btn.innerHTML = isFollowing
          ? '<i class="fas fa-check"></i> Following'
          : '<i class="fas fa-user-plus"></i> Follow';
        btn.classList.toggle('btn-ghost', isFollowing);
        btn.classList.toggle('btn-primary', !isFollowing);
      } else if (data.redirect) {
        location.href = data.redirect;
      }
    })
    .catch(() => { btn.disabled = false; });
};

// ── Dropdown positioning — fixed coords so they escape overflow ──
function _swPositionDropdown(menu, btn, dropUp) {
  const r = btn.getBoundingClientRect();
  menu.style.position = 'fixed';
  menu.style.left = 'auto';
  menu.style.right = (window.innerWidth - r.right) + 'px';
  if (dropUp) {
    menu.style.top = 'auto';
    menu.style.bottom = (window.innerHeight - r.top + 4) + 'px';
  } else {
    menu.style.bottom = 'auto';
    menu.style.top = (r.bottom + 4) + 'px';
  }
}

// Override post menu
window.togglePostMenu = function(id) {
  const d = document.getElementById(`postMenu-${id}`);
  document.querySelectorAll('.post-dropdown.open').forEach(o => { if (o !== d) o.classList.remove('open'); });
  if (d && !d.classList.contains('open')) {
    _swPositionDropdown(d, d.previousElementSibling, false);
  }
  d?.classList.toggle('open');
};

// Override comment menu — drop UP
window.toggleCommentMenu = function(id) {
  const menu = document.getElementById(`commentMenu-${id}`);
  if (!menu) return;
  document.querySelectorAll('.comment-menu-dropdown.open').forEach(m => { if (m !== menu) m.classList.remove('open'); });
  if (!menu.classList.contains('open')) {
    _swPositionDropdown(menu, menu.previousElementSibling, true);
  }
  menu.classList.toggle('open');
};

// Close all dropdowns on outside click
document.addEventListener('click', e => {
  if (!e.target.closest('.post-menu'))
    document.querySelectorAll('.post-dropdown.open').forEach(d => d.classList.remove('open'));
  if (!e.target.closest('.comment-menu'))
    document.querySelectorAll('.comment-menu-dropdown.open').forEach(d => d.classList.remove('open'));
  if (!e.target.closest('.story-actions-wrap'))
    document.querySelectorAll('.story-actions-menu.open').forEach(d => d.classList.remove('open'));
}, true);

// ── Confirm dialog (replaces browser confirm) ─────────────────
function swConfirm(msg, onYes, yesLabel) {
  document.querySelectorAll('.sw-confirm').forEach(e => e.remove());
  const el = document.createElement('div');
  el.className = 'sw-confirm';
  el.innerHTML = `<div class="sw-confirm-box">
    <p>${msg}</p>
    <div class="sw-confirm-btns">
      <button class="sw-confirm-cancel">Cancel</button>
      <button class="sw-confirm-ok">${yesLabel || 'Delete'}</button>
    </div>
  </div>`;
  document.body.appendChild(el);
  el.querySelector('.sw-confirm-cancel').onclick = () => el.remove();
  el.querySelector('.sw-confirm-ok').onclick = () => { el.remove(); onYes(); };
  el.onclick = e => { if (e.target === el) el.remove(); };
}

// Override deletePost
window.deletePost = function(postId) {
  swConfirm('Delete this post permanently?', () => {
    api(`${BASE}/api/post_delete.php`, { post_id: postId, csrf: CSRF() }).then(data => {
      if (data.success) {
        const el = document.getElementById(`post-${postId}`);
        if (el) { el.style.transition = 'opacity .3s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 300); }
        showFlash('Post deleted.');
      } else showFlash(data.error || 'Failed.', 'error');
    });
  }, 'Delete Post');
};

// Override deleteComment
window.deleteComment = function(id, postId) {
  swConfirm('Delete this comment?', () => {
    api(`${BASE}/api/comment_delete.php`, { comment_id: id, csrf: CSRF() }).then(data => {
      if (data.success) {
        const el = document.getElementById(`comment-${id}`);
        if (el) { el.style.transition = 'opacity .25s'; el.style.opacity = '0'; setTimeout(() => el.remove(), 250); }
        const cnt = document.querySelector(`[data-post-comments="${postId}"]`);
        if (cnt) cnt.textContent = Math.max(0, parseInt(cnt.textContent || 1) - 1);
        showFlash('Comment deleted.');
      } else showFlash(data.error || 'Failed.', 'error');
    });
  }, 'Delete');
};

// ── Story: pause + actions ────────────────────────────────────
let _swStoryPaused = false;

function swStoryPause() {
  _swStoryPaused = !_swStoryPaused;
  const btn = document.getElementById('swPauseBtn');
  if (btn) btn.innerHTML = `<i class="fas fa-${_swStoryPaused ? 'play' : 'pause'}"></i>`;
  if (_swStoryPaused) {
    clearTimeout(storyTimer);
    document.querySelectorAll('.story-progress-seg .fill').forEach(f => {
      const w = getComputedStyle(f).width;
      f.style.transition = 'none';
      f.style.width = w;
    });
  } else {
    _swStoryPaused = false;
    renderStory();
  }
}

function swStoryActionsMenu() {
  document.getElementById('swStoryActionsMenu')?.classList.toggle('open');
}

function swStoryDelete(id) {
  swConfirm('Delete this story permanently?', () => {
    fetch(`${BASE}/api/story_view.php`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ story_id: id, action: 'delete', csrf: CSRF() })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // Remove deleted story from array
        currentStories = currentStories.filter(s => s.id !== id);
        if (currentStories.length === 0) {
          // No more stories — close viewer and reload page to remove ring
          closeStoryViewer();
          showFlash('Story deleted.');
          setTimeout(() => location.reload(), 600);
        } else {
          // Adjust index and show next/prev
          if (storyIndex >= currentStories.length) storyIndex = currentStories.length - 1;
          showFlash('Story deleted.');
          renderStory();
        }
      } else {
        showFlash(data.error || 'Failed to delete story.', 'error');
      }
    });
  }, 'Delete Story');
  document.getElementById('swStoryActionsMenu')?.classList.remove('open');
}

function swStoryHide(id, isHidden) {
  const action = isHidden ? 'unhide' : 'hide';
  swConfirm((isHidden ? 'Unhide' : 'Hide') + ' this story?', () => {
    fetch(`${BASE}/api/story_view.php`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ story_id: id, action, csrf: CSRF() })
    })
    .then(r => r.json())
    .then(data => {
      if (data.success) {
        // Update the is_hidden flag in the current stories array
        const s = currentStories.find(s => s.id === id);
        if (s) s.is_hidden = !isHidden;
        showFlash(isHidden ? 'Story is now visible.' : 'Story hidden from followers.');
        renderStory();
      } else {
        showFlash(data.error || 'Failed.', 'error');
      }
    });
  }, isHidden ? 'Unhide' : 'Hide');
  document.getElementById('swStoryActionsMenu')?.classList.remove('open');
}

// Patch renderStory to inject bottom bar
const _swOrigRenderStory = window.renderStory;
window.renderStory = function() {
  _swStoryPaused = false;
  _swOrigRenderStory.call(this);
  const s = currentStories[storyIndex];
  if (!s) return;
  const bb = document.getElementById('storyBottomBar');
  if (!bb) return;
  const isOwn = s.is_own === true || s.is_own === 1;
  const isHidden = s.is_hidden === true || s.is_hidden === 1;
  bb.innerHTML = `
    <div style="display:flex;align-items:center;gap:12px;">
      <button id="swPauseBtn" class="story-ctrl-btn" onclick="swStoryPause()">
        <i class="fas fa-pause"></i>
      </button>
      <span style="color:rgba(255,255,255,.8);font-size:13px;display:flex;align-items:center;gap:4px;">
        <i class="fas fa-eye"></i> ${s.views || 0}
      </span>
    </div>
    ${isOwn ? `
    <div class="story-actions-wrap">
      <button class="story-ctrl-btn" onclick="swStoryActionsMenu()">
        <i class="fas fa-ellipsis-v"></i>
      </button>
      <div id="swStoryActionsMenu" class="story-actions-menu">
        <button onclick="swStoryHide(${s.id}, ${isHidden})">
          <i class="fas fa-${isHidden ? 'eye' : 'eye-slash'}"></i>
          ${isHidden ? 'Unhide' : 'Hide'} Story
        </button>
        <button class="sw-danger" onclick="swStoryDelete(${s.id})">
          <i class="fas fa-trash-alt"></i> Delete Story
        </button>
      </div>
    </div>` : ''}`;
};
