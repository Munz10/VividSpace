# VividSpace

A photography-focused social media platform built with CodeIgniter 3. Share photos, follow creators, and explore moments.

![CSRF Protection](https://img.shields.io/badge/CSRF-Enabled-blue)
![XSS Protection](https://img.shields.io/badge/XSS-Protected-blue)
![PHP](https://img.shields.io/badge/PHP-7.0%2B-blue)
![CodeIgniter](https://img.shields.io/badge/CodeIgniter-3-orange)

---

## Quick Start

### Prerequisites
- XAMPP (Apache + MySQL + PHP 7.0+)
- MySQL 5.0.7+
- Modern web browser

### Installation

1. **Clone / copy** the project into `C:/xampp/htdocs/VividSpace/`

2. **Database setup** — open phpMyAdmin at `http://localhost/phpmyadmin`, create database `vivid_space_db`, then run the full schema from the [Database Setup](#database-setup) section below.

3. **Configure base URL** — already set in `application/config/config.php`:
   ```
   http://localhost/VividSpace/VividSpace/CodeIgniter_3/
   ```

4. **Open the app:**
   ```
   http://localhost/VividSpace/VividSpace/CodeIgniter_3/
   ```

---

## Emails on Your Own Computer

Without mail settings, emails are not sent. They are saved as text files in `application/cache/emails/`, so open the newest one to find the link.

---

## Going Live

1. Copy the project without `.git`, `docs`, `tests` and `db`, and point the domain at the `CodeIgniter_3` folder. Import `db/schema.sql` into the live database.
2. Copy `application/config/production/live.example.php` to `live.php` in the same folder and fill in the address, database login and the email account that sends password and confirmation links. Do this **only on the live server**: the file switches the site to production.
3. Use a database user that can only reach this database, not `root`.
4. Turn on HTTPS and "force HTTPS" at your host. With an `https://` address, login only works over HTTPS.
5. Choose PHP 8.4. PHP 8.2 gets no security fixes after 31 December 2026. Turn on the PHP extensions `gd` and `exif`, and set `upload_max_filesize` to at least `10M` and `post_max_size` to at least `12M`.
6. Let the web server write to `uploads/`, `profile_pics/`, `application/cache/` and `application/logs/`.
7. Check that `/docs/`, `/uploads/.htaccess` and `/application/` are refused. The `.htaccess` files need Apache with `AllowOverride All`; on nginx, write the same rules in its own config.

In production visitors never see error details; they are saved in `application/logs/`.

---

## Reviewing Reports and Suspending Accounts

People can report posts and comments. Reports wait on a page that only admins can open, from the flag in the header. To make someone an admin, run this in phpMyAdmin with their username:

```sql
UPDATE users SET is_admin = 1 WHERE username = 'their_username';
```

Admins can also suspend someone, from a report or from the person's profile. That logs them out and hides their profile, posts and comments from everyone, until an admin lifts it at `/suspension`. Nothing is deleted. Admins cannot be suspended.

---

## Features

### Accounts & Profiles
- Secure registration — username/email uniqueness checked live via AJAX
- BCrypt password hashing
- Login / logout with server-side session management
- Forgot password: a one-time link by email, valid for 1 hour
- New accounts confirm their email before they can post or comment
- Edit profile: display name, bio, profile picture (auto-resized with GD)
- Follow / unfollow users; self-follow prevented
- View follower / following counts on any profile
- Delete account (password confirmation required)

### Posts
- Upload photos (JPG, PNG, GIF — max 10 MB, auto-resized to 1280 px wide, turned the right way up)
- Location and other camera data removed from every JPG and PNG
- Add caption and hashtags
- Edit or delete your own posts
- Like / unlike with animated icon states
- Comment system with `@mention` linking
- Delete your own comments, or any comment on your own posts
- Bookmark / save posts to a private collection
- Individual post detail page

### Discovery
- Personalized feed — posts from followed users, newest first
- Infinite scroll on feed and profile grids (Intersection Observer)
- Hashtag pages — all posts with exactly that hashtag, 12 per page
- Saved Posts page — your bookmarked posts
- User search — full results page + live header autocomplete (self excluded)

### Safety
- Block someone from their profile: you no longer see each other, and you stop following each other
- Their comments also disappear from your posts, for everyone, until you unblock them
- Post and hashtag pages are public, so a blocked person can still see those while logged out
- Report a post or comment; the person reported is not told who did it
- Admins keep or delete what was reported, and can suspend accounts

### Notifications
- Bell icon in header with unread badge count
- Notifications for: new follower, like on your post, comment on your post, @mention in a comment
- Mark all as read on visit

### UI / UX
- Brand colour: vivid purple (`#7C3AED`)
- Bootstrap 4.5.2 responsive grid
- Bootstrap Icons 1.11.3 (loaded via shared CSS — no per-page CDN link needed)
- Shared header partial with home, create, search, notifications, and profile links
- Post preview modal (Bootstrap modal + AJAX) — open any post without leaving the page
- Dark-gradient auth pages with integrated logo card
- Lazy-loaded post images

---

## Security

### CSRF Protection
All POST requests (including every AJAX call) require a valid CodeIgniter CSRF token. The shared `assets/js/csrf-ajax.js` helper injects the token automatically.

### XSS Prevention
- User text is stored as typed; `sanitize_input()` only trims it. Views must escape it.
- `esc()` / `htmlspecialchars()` used on all user-generated output
- `linkify_mentions()` builds `@mention` links from pre-escaped HTML — no second-pass injection risk

### Password Security
BCrypt (`PASSWORD_BCRYPT`) — passwords are never stored or logged in plain text.

### SQL Injection
CodeIgniter Query Builder throughout — no raw SQL with user input.

### File Upload
Whitelist validation (image types only), 10 MB size cap, random filenames. JPG and PNG photos are drawn again, which removes hidden data such as GPS location. The `.htaccess` files in `uploads/` and `profile_pics/` serve only images, so an uploaded script cannot run.

### Session Security
Session fixation prevented — session ID regenerated on login.

### Self-follow / Self-search
Users cannot follow themselves; the logged-in user is excluded from all search results.

---

## Project Structure

```
VividSpace/
├── README.md
└── CodeIgniter_3/
    ├── index.php                          # Application entry point
    ├── application/
    │   ├── config/
    │   │   ├── config.php                 # Base URL, CSRF settings
    │   │   ├── database.php               # DB credentials
    │   │   ├── autoload.php               # Auto-loaded helpers/models
    │   │   └── routes.php                 # URL routing
    │   ├── core/
    │   │   └── MY_Controller.php          # Base controller — injects notif count
    │   ├── controllers/
    │   │   ├── LandingPage.php            # Public landing page
    │   │   ├── Login.php                  # Authentication
    │   │   ├── Signup.php                 # Registration + live validation
    │   │   ├── Password.php               # Forgot password
    │   │   ├── Verify.php                 # Email confirmation
    │   │   ├── Profile.php                # Own profile, feed, AJAX endpoints
    │   │   ├── Post.php                   # Post CRUD, like, comment, bookmark
    │   │   ├── Follow.php                 # Follow / unfollow
    │   │   ├── Block.php                  # Block / unblock
    │   │   ├── Report.php                 # Report posts and comments; admin review page
    │   │   ├── Suspension.php             # Suspend accounts (admins)
    │   │   ├── Search.php                 # Full search + live autocomplete
    │   │   ├── Notifications.php          # Notification list + mark-read
    │   │   ├── Test_csrf.php              # Dev: CSRF testing tool
    │   │   └── Test_xss.php               # Dev: XSS testing tool
    │   ├── models/
    │   │   ├── User_model.php             # Users, follows, search
    │   │   ├── Post_model.php             # Posts, likes, comments, hashtags
    │   │   ├── Bookmark_model.php         # Bookmarks (toggle, list)
    │   │   ├── Block_model.php            # Blocks; hides blocked and suspended people from other queries
    │   │   ├── Report_model.php           # Reports
    │   │   └── Notification_model.php     # Notifications (create, list, mark-read)
    │   ├── views/
    │   │   ├── partials/
    │   │   │   ├── header.php             # Shared page header
    │   │   │   ├── post_card.php          # Full interactive post card
    │   │   │   ├── feed_cards.php         # Minimal card for feed AJAX append
    │   │   │   ├── comment.php            # One comment, with its delete button
    │   │   │   ├── profile_cards.php      # Minimal card for profile AJAX append
    │   │   │   └── post_scripts.php       # Loads the scripts for pages with posts
    │   │   ├── landing_page.php           # Public homepage
    │   │   ├── login.php                  # Login
    │   │   ├── signup.php                 # Registration
    │   │   ├── account/                   # Forgot password and confirm email pages
    │   │   ├── profile.php                # Own profile + post grid
    │   │   ├── user_profile.php           # Another user's profile
    │   │   ├── edit_profile.php           # Edit profile form
    │   │   ├── delete_account.php         # Account deletion confirmation
    │   │   ├── feed.php                   # Followed-users feed
    │   │   ├── create_post.php            # New post form
    │   │   ├── post_detail.php            # Individual post page
    │   │   ├── post_edit.php              # Edit post form
    │   │   ├── search_result.php          # Search results (people + posts)
    │   │   ├── hashtag_posts.php          # Posts by hashtag
    │   │   ├── saved_posts.php            # Bookmarked posts
    │   │   ├── notifications.php          # Notification list
    │   │   ├── reset_password.php         # Password reset
    │   │   ├── test_csrf.php              # Dev: CSRF test UI
    │   │   └── test_xss.php               # Dev: XSS test UI
    │   └── helpers/
    │       └── xss_helper.php             # esc(), sanitize_input(), linkify_mentions()
    ├── assets/
    │   ├── css/
    │   │   └── app.css                    # Shared styles + Bootstrap Icons import
    │   └── js/
    │       ├── csrf-ajax.js               # csrfPost() AJAX helper
    │       ├── post-actions.js            # Like, bookmark, comment, post pop-up
    │       └── photo-picker.js            # Photo preview and size check
    ├── Images/
    │   ├── vividSpace_Logo.png            # Icon only — used in app header
    │   ├── vividSpace_Intro.png           # Logo + name — used on login/signup
    │   ├── default_profile_pic.png        # Fallback avatar
    │   └── user_icon.jpg                  # Fallback header profile icon
    ├── uploads/                           # User post images
    ├── profile_pics/                      # User profile pictures
    ├── docs/                              # Developer documentation
    └── system/                            # CodeIgniter core (do not modify)
```

---

## Database Setup

1. Create the database:

   ```sql
   CREATE DATABASE vivid_space_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```

2. Select it in phpMyAdmin and import `CodeIgniter_3/db/schema.sql`, which creates all twelve tables.

**Upgrading an older database?** Back it up, then import these files from `CodeIgniter_3/db/` in order:

1. `utf8mb4.sql` stores emojis correctly.
2. `tags_and_unique_rules.sql` moves hashtags into their own tables and blocks duplicate likes and emails.
3. `mention_notifications.sql` allows notifications about @mentions.
4. `email_verification.sql` adds email verification and password reset links. Existing accounts count as verified.
5. `blocks_and_reports.sql` adds blocking and reports.
6. `suspended_accounts.sql` lets admins suspend accounts.

---

## Automated Tests

Run this from the `CodeIgniter_3` folder. XAMPP's Apache and MySQL do not need to be running:

```
C:\xampp\php\php.exe tests/run.php
```

The tests cover login, signup, password reset, email verification, photos, posts, profile edits, hashtags, blocking, reports, suspended accounts, account deletion and public pages. They run on a temporary copy of the app with its own private MySQL server, and remove both afterwards, so your own data, uploads and MySQL are not touched. Add one or more words to run only matching tests, for example `tests/run.php login photos`. They pass on PHP 8.2 and 8.4.

---

## URL Reference

| Page | URL |
|------|-----|
| Landing page | `/` |
| Login | `/login` |
| Sign up | `/signup` |
| Forgot password | `/password/forgot` |
| Confirm email | `/verify` |
| My profile | `/profile` |
| My feed | `/profile/feed` |
| Create post | `/profile/create_post` |
| Edit profile | `/profile/edit` |
| Saved posts | `/profile/saved` |
| Delete account | `/profile/delete_account` |
| Another user's profile | `/profile/view/{username}` |
| Post detail | `/post/detail/{id}` |
| Search | `/search/result?query=...` |
| Hashtag page | `/search/hashtag/{tag}` |
| Notifications | `/notifications` |
| Blocked accounts | `/block` |
| Review reports (admins) | `/report` |
| Suspended accounts (admins) | `/suspension` |
| CSRF test (dev) | `/test_csrf` |
| XSS test (dev) | `/test_xss` |

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| Backend framework | CodeIgniter 3 |
| Language | PHP 7.0+ |
| Database | MySQL (MySQLi driver) |
| Auth | BCrypt (`PASSWORD_BCRYPT`) |
| Sessions | Server-side (CI session library) |
| Image processing | PHP GD (resize on upload) |
| CSS framework | Bootstrap 4.5.2 |
| Icons | Bootstrap Icons 1.11.3 |
| JavaScript | jQuery 3.6.0 |
| AJAX security | Custom `csrfPost()` helper |
| Infinite scroll | Intersection Observer API |

---

## Developer Notes

### Adding a new AJAX endpoint
1. Create the controller method and return `$this->output->set_content_type('application/json')->set_output(json_encode($data))`.
2. Call it from JS with `csrfPost(url, payload, successFn)` — CSRF token is injected automatically.

### Using `csrfPost()`
```javascript
csrfPost(
    '<?= site_url('controller/method'); ?>',
    { key: value },
    function(response) { /* success */ },
    function()         { /* error   */ }
);
```

### XSS helper functions (auto-loaded)
| Function | Use |
|----------|-----|
| `esc($str)` | Escape HTML for display |
| `esc_attr($str)` | Escape HTML attribute values |
| `esc_url($url)` | Sanitize URL output |
| `esc_js($str)` | Escape for inline JavaScript |
| `sanitize_input($str)` | Trim text before DB insert (does not remove HTML — escape on output) |
| `linkify_mentions($html)` | Convert `@user` to profile links (input must already be HTML-escaped) |
| `clean_filename($name)` | Sanitize uploaded file names |

### Notification count in all views
`MY_Controller` loads `Notification_model` and injects `$notif_unread_count` into every view via `$this->load->vars()`. Any view that includes `partials/header.php` gets the live badge automatically.

---

### Blocking in new queries
`Block_model` knows who is looking. A new query that lists people or their posts needs `$this->Block_model->hide('users.id')` (or the column that holds the person's id), otherwise blocked and suspended people show up in it.

---

## Troubleshooting

**CSRF error ("The action you have requested is not allowed")**
Include `assets/js/csrf-ajax.js` and use `csrfPost()` for all AJAX calls. Plain `$.post()` will be rejected.

**Database connection error**
Check `application/config/database.php`:
```php
'hostname' => 'localhost',
'username' => 'root',
'password' => '',
'database' => 'vivid_space_db',
```

**Uploaded images not showing**
Ensure these directories exist and Apache has write permission:
- `CodeIgniter_3/uploads/`
- `CodeIgniter_3/profile_pics/`

**Bootstrap Icons not rendering**
`app.css` imports the CDN at the top. Every page that loads `app.css` gets the icons — no separate `<link>` tag needed.

---

## Security Checklist

| Feature | Status |
|---------|--------|
| CSRF — all POST/AJAX | Enabled |
| XSS — input sanitize + output escape | Active |
| SQL injection — Query Builder | Protected |
| Password — BCrypt | Hashed |
| Session fixation — ID regenerated on login | Fixed |
| File upload — type + size validation | Active |
| Self-follow prevention | Enforced |
| Self-search exclusion | Enforced |

---

## Documentation

Full guides are in `CodeIgniter_3/docs/`:

- [CSRF Implementation Guide](CodeIgniter_3/docs/CSRF_IMPLEMENTATION_GUIDE.md)
- [CSRF Testing Guide](CodeIgniter_3/docs/CSRF_TESTING_GUIDE.md)
- [Project Structure](CodeIgniter_3/docs/PROJECT_STRUCTURE.md)

---

## License

MIT — free to use and modify for educational and commercial purposes.

---

**VividSpace** — The Photographer's Social Network  
**Version:** 1.2.0 | **Last updated:** June 2026
