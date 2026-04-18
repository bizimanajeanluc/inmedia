<?php
/**
 * SocialWave - Helper Functions
 */

require_once __DIR__ . '/config.php';

// ─── Session ─────────────────────────────────────────────────
function startSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

function isLoggedIn(): bool {
    startSession();
    // Check remember-me cookie
    if (!isset($_SESSION['user_id']) && isset($_COOKIE['sw_remember'])) {
        $token = $_COOKIE['sw_remember'];
        $db = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE remember_token = ? AND is_active = 1 LIMIT 1");
        $stmt->execute([$token]);
        $user = $stmt->fetch();
        if ($user) {
            loginUser($user);
            return true;
        }
    }
    return isset($_SESSION['user_id']);
}

function requireLogin(): void {
    if (!isLoggedIn()) {
        $redirect = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '';
        $queryChar = strpos($redirect, '?') === false ? '?' : '&';
        header('Location: ' . BASE_URL . '/login.php' . ($redirect ? $queryChar . 'return=' . urlencode($redirect) : ''));
        exit;
    }
}

function loginUser(array $user): void {
    startSession();
    session_regenerate_id(false);
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['slug']     = $user['slug'];
    $_SESSION['full_name']= $user['full_name'];
    $_SESSION['avatar']   = $user['avatar_path'];
    $_SESSION['initials'] = $user['initials'];
    $_SESSION['color']    = $user['avatar_color'];
    updateLastSeen($user['id']);
}

function currentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("SELECT * FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

function updateLastSeen(int $userId): void {
    $db = getDB();
    $db->prepare("UPDATE users SET last_seen = NOW() WHERE id = ?")->execute([$userId]);
}

// ─── Slugs ───────────────────────────────────────────────────
function makeSlug(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9\s-]/', '', $text);
    $text = preg_replace('/[\s-]+/', '-', $text);
    return trim($text, '-');
}

function uniqueSlug(string $table, string $base, ?int $excludeId = null): string {
    $db   = getDB();
    $slug = makeSlug($base);
    $orig = $slug;
    $i    = 1;
    while (true) {
        $sql = "SELECT id FROM $table WHERE slug = ?";
        $params = [$slug];
        if ($excludeId) { $sql .= " AND id != ?"; $params[] = $excludeId; }
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        if (!$stmt->fetch()) break;
        $slug = $orig . '-' . $i++;
    }
    return $slug;
}

// ─── Formatting ──────────────────────────────────────────────
function formatCount(int $n): string {
    if ($n >= 1_000_000) return round($n / 1_000_000, 1) . 'M';
    if ($n >= 1_000)     return round($n / 1_000, 1) . 'K';
    return (string)$n;
}

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60) . 'm ago';
    if ($diff < 86400)  return floor($diff/3600) . 'h ago';
    if ($diff < 604800) return floor($diff/86400) . 'd ago';
    return date('M j, Y', strtotime($datetime));
}

function truncate(string $text, int $len = 40): string {
    return mb_strlen($text) > $len ? mb_substr($text, 0, $len) . '…' : $text;
}

function e(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

// ─── Avatar ──────────────────────────────────────────────────
function avatarHtml(array $user, string $size = '40px', string $class = ''): string {
    if (!empty($user['avatar_path'])) {
        $src = BASE_URL . '/uploads/avatars/' . e($user['avatar_path']);
        return "<img src=\"$src\" alt=\"" . e($user['full_name']) . "\" class=\"avatar $class\" style=\"width:$size;height:$size;border-radius:50%;object-fit:cover;\">";
    }
    $initials = e($user['initials'] ?? 'U');
    $color    = e($user['avatar_color'] ?? '#6C63FF');
    $fs       = (int)$size * 0.4 . 'px';
    return "<div class=\"avatar avatar-initials $class\" style=\"width:$size;height:$size;border-radius:50%;background:$color;display:flex;align-items:center;justify-content:center;font-size:$fs;font-weight:700;color:#fff;flex-shrink:0;\">$initials</div>";
}

function getInitials(string $name): string {
    $parts = explode(' ', trim($name));
    $ini   = strtoupper(substr($parts[0], 0, 1));
    if (count($parts) > 1) $ini .= strtoupper(substr(end($parts), 0, 1));
    return $ini;
}

function randomAvatarColor(): string {
    $colors = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#FFEAA7','#DDA0DD',
               '#98D8C8','#F7DC6F','#BB8FCE','#52BE80','#F1948A','#85C1E9'];
    return $colors[array_rand($colors)];
}

// ─── File Upload ──────────────────────────────────────────────
function uploadImage(array $file, string $dir): ?string {
    if ($file['error'] !== UPLOAD_ERR_OK) return null;
    if ($file['size'] > MAX_FILE_SIZE) return null;
    
    $tmpPath = $file['tmp_name'];
    $mime = mime_content_type($tmpPath);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES)) return null;

    // Get extension from MIME
    $extMap = ['image/jpeg'=>'jpg', 'image/png'=>'png', 'image/gif'=>'gif', 'image/webp'=>'webp'];
    $ext = $extMap[$mime] ?? 'jpg';
    
    $name = bin2hex(random_bytes(12)) . '.' . $ext;
    $dest = $dir . $name;
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    // Process Image (Rotation/Fix for Mobile)
    if ($mime === 'image/jpeg' || $mime === 'image/png' || $mime === 'image/webp') {
        try {
            $img = null;
            if ($mime === 'image/jpeg') $img = imagecreatefromjpeg($tmpPath);
            elseif ($mime === 'image/png') $img = imagecreatefrompng($tmpPath);
            elseif ($mime === 'image/webp') $img = imagecreatefromwebp($tmpPath);

            if ($img) {
                // Fix orientation for JPEGs
                if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                    $exif = @exif_read_data($tmpPath);
                    if ($exif && !empty($exif['Orientation'])) {
                        switch ($exif['Orientation']) {
                            case 3: $img = imagerotate($img, 180, 0); break;
                            case 6: $img = imagerotate($img, -90, 0); break;
                            case 8: $img = imagerotate($img, 90, 0); break;
                        }
                    }
                }

                // Save processed image
                if ($mime === 'image/jpeg') imagejpeg($img, $dest, 85);
                elseif ($mime === 'image/png') {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                    imagepng($img, $dest, 8);
                }
                elseif ($mime === 'image/webp') imagewebp($img, $dest, 80);
                
                imagedestroy($img);
                return $name;
            }
        } catch (Exception $e) {
            // Fallback to simple move if GD fails
        }
    }

    if (move_uploaded_file($tmpPath, $dest)) return $name;
    return null;
}

// ─── CSRF ────────────────────────────────────────────────────
function csrfToken(): string {
    startSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrf(string $token): bool {
    startSession();
    return isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

// ─── Validation ──────────────────────────────────────────────
function validatePassword(string $p): bool {
    return strlen($p) >= 8 && preg_match('/[A-Z]/', $p) && preg_match('/[0-9]/', $p);
}

// ─── Notifications ───────────────────────────────────────────
function setFlash(string $type, string $msg): void {
    startSession();
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): ?array {
    startSession();
    if (!empty($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

// ─── Post Helpers ─────────────────────────────────────────────
function getPostLikeCount(int $postId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM likes WHERE post_id = ?");
    $stmt->execute([$postId]);
    return (int)$stmt->fetchColumn();
}

function userLikedPost(int $postId, int $userId): bool {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM likes WHERE post_id = ? AND user_id = ? LIMIT 1");
    $stmt->execute([$postId, $userId]);
    return (bool)$stmt->fetch();
}

function getCommentCount(int $postId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM comments WHERE post_id = ? AND is_hidden = 0");
    $stmt->execute([$postId]);
    return (int)$stmt->fetchColumn();
}

function getShareCount(int $postId): int {
    $db = getDB();
    $stmt = $db->prepare("SELECT COUNT(*) FROM shares WHERE post_id = ?");
    $stmt->execute([$postId]);
    return (int)$stmt->fetchColumn();
}

function normalizeCommentsClosed(array &$post): void {
    // For compatibility with older/alternate dumps that use close_comments column.
    $post['comments_closed'] = (!empty($post['comments_closed']) || !empty($post['close_comments'])) ? 1 : 0;
}

function isFollowing(int $followerId, int $followingId): bool {
    $db = getDB();
    $stmt = $db->prepare("SELECT id FROM followers WHERE follower_id = ? AND following_id = ? LIMIT 1");
    $stmt->execute([$followerId, $followingId]);
    return (bool)$stmt->fetch();
}
