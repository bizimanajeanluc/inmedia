<!-- Global Lightbox Structure -->
<div id="swLightbox" class="sw-lightbox" onclick="swCloseLightbox()">
  <button class="lightbox-close" onclick="swCloseLightbox()"><i class="fas fa-times"></i></button>
  <img id="swLightboxImg" class="lightbox-img" src="" alt="Viewer" onerror="this.onerror=null; this.src='data:image/svg+xml,%3Csvg xmlns=\'http://www.w3.org/2000/svg\' width=\'100\' height=\'100\' viewBox=\'0 0 100 100\'%3E%3Crect width=\'100\' height=\'100\' fill=\'%23ddd\'/%3E%3Ctext x=\'50\' y=\'55\' text-anchor=\'middle\' fill=\'%23999\' font-size=\'14\'%3ENo Image%3C/text%3E%3C/svg%3E';">
</div>

<script src="<?= BASE_URL ?>/assets/js/main.js"></script>

<script>
/**
 * Global Lightbox Logic
 */
function swExpandImage(src, element = null) {
  const lightbox = document.getElementById('swLightbox');
  const lbImg = document.getElementById('swLightboxImg');
  
  // If no direct src, try to extract from element (e.g. background-image or text-based avatars)
  if (!src && element) {
    // If it's a div avatar, we can't really "expand" it as an image unless we generate a canvas,
    // but for this spec, we will assume we only expand actual images or covers.
    return; 
  }

  if (src) {
    lbImg.src = src;
    lightbox.classList.add('active');
    document.body.style.overflow = 'hidden'; // Prevent background scroll
  }
}

function swCloseLightbox() {
  const lightbox = document.getElementById('swLightbox');
  lightbox.classList.remove('active');
  document.body.style.overflow = '';
}

// Close on ESC key
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape') swCloseLightbox();
});

// Support swipe down to close (Simplified)
let touchStartY = 0;
document.getElementById('swLightbox').addEventListener('touchstart', e => {
  touchStartY = e.touches[0].clientY;
});
document.getElementById('swLightbox').addEventListener('touchend', e => {
  const touchEndY = e.changedTouches[0].clientY;
  if (touchEndY - touchStartY > 100) { // Swipe down 100px
    swCloseLightbox();
  }
});

/**
 * Global Image Error Handler
 * Prevents infinite loops and provides fallback for all images
 */
window.addEventListener('error', function(e) {
  if (e.target.tagName === 'IMG') {
    e.target.onerror = null;
    e.target.src = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='100' height='100' viewBox='0 0 100 100'%3E%3Crect width='100' height='100' fill='%23ddd'/%3E%3Ctext x='50' y='55' text-anchor='middle' fill='%23999' font-size='14'%3ENo Image%3C/text%3E%3C/svg%3E";
  }
}, true);
</script>