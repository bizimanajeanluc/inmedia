<?php
/**
 * SocialWave API – Create Post
 */
require_once __DIR__ . '/../includes/functions.php';
startSession();
header('Content-Type: application/json');

if (!isLoggedIn()) { echo json_encode(['success'=>false,'error'=>'Login required.']); exit; }

$cu  = currentUser();
$db  = getDB();

// Handle multipart form (with images)
$csrf             = $_POST['csrf'] ?? '';
$content          = trim($_POST['content'] ?? '');
$title            = trim($_POST['title'] ?? '');
$is_private       = (int)($_POST['is_private'] ?? 0);
$is_draft         = (int)($_POST['is_draft'] ?? 0);
$close_comments   = (int)($_POST['close_comments'] ?? 0);
$seo_meta         = substr(trim($_POST['seo_meta'] ?? ''), 0, 160);

if (!verifyCsrf($csrf))  { echo json_encode(['success'=>false,'error'=>'Invalid CSRF.']); exit; }
if (empty($content))     { echo json_encode(['success'=>false,'error'=>'Content cannot be empty.']); exit; }

// Handle image uploads with validation
$images = [];
$maxImages = 10;
if (!empty($_FILES['images'])) {
    $files = $_FILES['images'];
    $count = is_array($files['name']) ? count($files['name']) : 1;
    
    if ($count > $maxImages) {
        echo json_encode(['success'=>false,'error'=>"Maximum $maxImages images allowed per post."]); 
        exit;
    }
    
    for ($i = 0; $i < $count; $i++) {
        $file = [
            'name'     => is_array($files['name'])     ? $files['name'][$i]     : $files['name'],
            'type'     => is_array($files['type'])     ? $files['type'][$i]     : $files['type'],
            'tmp_name' => is_array($files['tmp_name']) ? $files['tmp_name'][$i] : $files['tmp_name'],
            'error'    => is_array($files['error'])    ? $files['error'][$i]    : $files['error'],
            'size'     => is_array($files['size'])     ? $files['size'][$i]     : $files['size'],
        ];
        
        // Validate file error
        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errorMsg = match($file['error']) {
                UPLOAD_ERR_INI_SIZE => 'File exceeds PHP upload limit',
                UPLOAD_ERR_FORM_SIZE => 'File exceeds form upload limit',
                UPLOAD_ERR_PARTIAL => 'File was only partially uploaded',
                UPLOAD_ERR_NO_FILE => 'No file was uploaded',
                UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder',
                UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk',
                UPLOAD_ERR_EXTENSION => 'File upload stopped by extension',
                default => 'Unknown upload error'
            };
            echo json_encode(['success'=>false,'error'=>"Upload error: $errorMsg"]); 
            exit;
        }
        
        $name = uploadImage($file, POST_IMG_PATH);
        if ($name) {
            $images[] = $name;
        } else {
            echo json_encode(['success'=>false,'error'=>"Failed to upload image: {$file['name']}"]); 
            exit;
        }
    }
}

// Generate slug
$base = $title ?: substr($content, 0, 60);
$slug = uniqueSlug('posts', $base . '-' . $cu['id']);

// Detect links for preview (simplified)
$linkPreview = null;
if (preg_match('/https?:\/\/[^\s]+/', $content, $m)) {
    $linkPreview = ['url' => $m[0], 'title' => parse_url($m[0], PHP_URL_HOST)];
}

$stmt = $db->prepare("INSERT INTO posts (user_id,slug,title,content,images,is_private,is_draft,comments_closed,seo_meta,link_preview) VALUES (?,?,?,?,?,?,?,?,?,?)");
$stmt->execute([
    $cu['id'], $slug, $title, $content,
    $images ? json_encode($images) : null,
    $is_private, $is_draft, $close_comments, $seo_meta ?: null,
    $linkPreview ? json_encode($linkPreview) : null
]);

echo json_encode(['success' => true, 'slug' => $slug]);
