# SocialWave – Setup Instructions

## Requirements
- PHP 8.0 or higher
- MySQL 5.7+ or MariaDB 10.3+
- Apache or Nginx with mod_rewrite
- PHP extensions: PDO, PDO_MySQL, GD (for image handling), fileinfo

---

## Installation Steps

### 1. Upload Files
Upload the entire `socialmedia/` folder to your web server's document root (e.g., `htdocs/` or `www/`).

### 2. Create the Database
1. Open **phpMyAdmin** or your MySQL client.
2. Create a new database named `socialwave`:
   ```sql
   CREATE DATABASE socialwave CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   ```
3. Import the `database.sql` file into the `socialwave` database.

### 3. Configure Database Connection
Edit `includes/config.php`:
```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'socialwave');
define('DB_USER', 'your_mysql_username');
define('DB_PASS', 'your_mysql_password');
define('BASE_URL', 'http://yourdomain.com/socialmedia');
```

### 4. Set Folder Permissions
Make sure these directories are writable by the web server:
```
uploads/
uploads/avatars/
uploads/posts/
uploads/stories/
```
Run: `chmod -R 755 uploads/` on Linux/Mac.

### 5. Apache `.htaccess` (Optional, for clean URLs)
Create a `.htaccess` file in the `socialmedia/` root:
```apache
Options -Indexes
DirectoryIndex index.php

<IfModule mod_rewrite.c>
    RewriteEngine On
    RewriteBase /socialmedia/
</IfModule>
```

---

## Demo Accounts (from database.sql seed data)
| Username | Email             | Password     |
|----------|-------------------|--------------|
| alice    | alice@example.com | Password123! |
| bob      | bob@example.com   | Password123! |
| carol    | carol@example.com | Password123! |

---

## File Structure
```
socialmedia/
├── index.php              ← Home / Feed
├── login.php              ← Login page
├── register.php           ← Registration page
├── logout.php             ← Logout handler
├── database.sql           ← Full DB schema + seed data
├── includes/
│   ├── config.php         ← DB config & constants
│   ├── functions.php      ← All helper functions
│   ├── header.php         ← Navigation & page header
│   ├── footer.php         ← Modals & footer
│   └── post_card.php      ← Reusable post card partial
├── pages/
│   ├── profile.php        ← User profile
│   ├── settings.php       ← 8-tab settings page
│   ├── post.php           ← Single post view
│   ├── edit_post.php      ← Edit a post
│   ├── explore.php        ← Search & trending
│   ├── notifications.php  ← Notifications
│   ├── bookmarks.php      ← Saved posts
│   └── forgot_password.php← Password reset
├── api/
│   ├── post_create.php    ← Create post (AJAX)
│   ├── post_delete.php    ← Delete post (AJAX)
│   ├── post_update.php    ← Update post field (AJAX)
│   ├── like.php           ← Like/unlike (AJAX)
│   ├── comment_add.php    ← Add comment (AJAX)
│   ├── comment_edit.php   ← Edit comment (AJAX)
│   ├── comment_delete.php ← Delete comment (AJAX)
│   ├── comments_get.php   ← Fetch comments HTML (AJAX)
│   ├── follow.php         ← Follow/unfollow (AJAX)
│   ├── search.php         ← Global search (AJAX)
│   ├── story_create.php   ← Create story (AJAX)
│   ├── feed.php           ← Infinite scroll feed (AJAX)
│   ├── share.php          ← Record share (AJAX)
│   ├── report.php         ← Report post (AJAX)
│   └── notif_read.php     ← Mark notification read (AJAX)
└── assets/
    ├── css/main.css       ← Full stylesheet
    ├── js/main.js         ← Full JavaScript
    └── images/logo.svg   ← Brand logo
```

---

## Security Features
- All DB queries use PDO prepared statements (SQL injection prevention)
- Passwords hashed with `password_hash()` / `password_verify()` (bcrypt, cost 12)
- CSRF tokens on all forms and AJAX mutations
- Session regeneration after login
- Secure HttpOnly cookies
- File upload validation (type + size checks using `mime_content_type`)
- Input sanitization with `htmlspecialchars()` on all output
- `is_active` flag for account suspension

## Key Features
- ✅ Registration with avatar upload + initials fallback
- ✅ Login with Remember Me (30-day cookie)
- ✅ Full social feed with infinite scroll
- ✅ Stories (text + image, 24h expiry)
- ✅ Post creation with multi-image slider
- ✅ Like, comment, share, report actions
- ✅ Threaded comments with replies
- ✅ Follow / Unfollow system
- ✅ Profile pages with followers/following tabs
- ✅ 8-section settings page
- ✅ Post manager (view/edit/delete all your posts)
- ✅ Notifications with badge counter
- ✅ Explore page with full-text search
- ✅ Trending posts sidebar
- ✅ Mobile-responsive with bottom navigation
- ✅ Non-intrusive flash notifications
- ✅ Full-screen image modal on click

---

## Production Checklist
- [ ] Change `DB_PASS` and `DB_USER` in `config.php`
- [ ] Set `BASE_URL` to your actual domain
- [ ] Enable HTTPS and set cookie flags to `secure`
- [ ] Set up a proper email system for password resets
- [ ] Configure server-side upload limits (`upload_max_filesize`, `post_max_size` in `php.ini`)
- [ ] Set `display_errors = Off` in `php.ini` for production
- [ ] Consider adding rate limiting on API endpoints
- [ ] Set up automated backups for `uploads/` and the database
