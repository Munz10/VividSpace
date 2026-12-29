# VividSpace

A photo-sharing social network for photographers: post photos, follow people, and find pictures by hashtag. Built with PHP, CodeIgniter 3 and MySQL.

![PHP 8.2 and 8.4](https://img.shields.io/badge/PHP-8.2%20%7C%208.4-777BB4)
![CodeIgniter 3](https://img.shields.io/badge/CodeIgniter-3.1.13-EF4223)
![MySQL](https://img.shields.io/badge/MySQL-MariaDB%2010.4-4479A1)
![License: MIT](https://img.shields.io/badge/license-MIT-green)

![The feed, showing photos from people you follow](screenshots/feed.png)

| A post with likes, comments and mentions | A profile |
|---|---|
| ![A post page with its photo, hashtags and comments](screenshots/post.png) | ![A profile with bio, follower counts and photos](screenshots/profile.png) |
| **Admins reviewing a report** | **Login** |
| ![The report review page, with buttons to keep, delete or suspend](screenshots/reports.png) | ![The login page](screenshots/login.png) |

The people and pictures in these screenshots are made up.

---

## What It Does

- **Photos:** upload, caption, tag, edit and delete. Photos are resized and turned the right way up.
- **Social:** follow people, like, comment, `@mention`, save posts, and get notified.
- **Discovery:** a feed of people you follow with infinite scroll, hashtag pages, and live user search.
- **Phones:** every page fits small screens.
- **Accounts:** email confirmation, forgot password, profile editing, and full account deletion.
- **Safety:** block people, report posts and comments, and an admin page to review reports and suspend accounts.

## Technical Highlights

- **Photo privacy.** JPG and PNG uploads are drawn again before saving, which removes hidden data such as the GPS location. See [`Photo.php`](CodeIgniter_3/application/libraries/Photo.php).
- **Blocking in one place.** Blocked and suspended people must disappear from the feed, search, comments, counts and notifications. [`Block_model.php`](CodeIgniter_3/application/models/Block_model.php) holds that rule once, and the other queries use it.
- **Safe one-time links.** Password and confirmation links expire, work once, and only a SHA-256 hash of each is stored. See [`Email_token_model.php`](CodeIgniter_3/application/models/Email_token_model.php).
- **Rules kept by the database.** Unique keys stop duplicate likes and emails even when two requests arrive together, and changes that touch several tables run in transactions.
- **56 end-to-end tests, no test framework.** [`tests/run.php`](CodeIgniter_3/tests/run.php) starts a temporary copy of the app with its own private MySQL and mail server, uses it over HTTP like a browser, then removes it all.

### Security

| Risk | How it is handled |
|---|---|
| Cross-site scripting (XSS) | Text is stored as typed and escaped when shown |
| Cross-site request forgery (CSRF) | Every POST, AJAX included, needs a valid token |
| SQL injection | Query Builder and bound values |
| Password theft | BCrypt hashes |
| Password guessing | Login attempts are limited |
| Session fixation | The session ID changes at login |
| Harmful uploads | Image types only, 10 MB limit, random file names, and upload folders that only serve images |

### Tech Stack

PHP 8.4, CodeIgniter 3.1.13, MySQL/MariaDB, jQuery 3.6, Bootstrap 4.5, Bootstrap Icons, and PHP GD for images.

---

## Run It Yourself

You need [XAMPP](https://www.apachefriends.org/) with PHP 8.2 or newer, with the `gd` and `exif` extensions turned on in `php.ini`.

1. Clone the project into XAMPP's `htdocs` folder:

   ```
   git clone https://github.com/Munz10/VividSpace.git C:/xampp/htdocs/VividSpace/VividSpace
   ```

2. Start Apache and MySQL, then open `http://localhost/phpmyadmin` and run:

   ```sql
   CREATE DATABASE vivid_space_db CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
   ```

3. Select that database and import `CodeIgniter_3/db/schema.sql`.

4. Open `http://localhost/VividSpace/VividSpace/CodeIgniter_3/` and sign up.

5. Confirm your email. Emails are not really sent on your own computer: open the newest file in `CodeIgniter_3/application/cache/emails/` to find the link.

If your folder or database login is different, change `base_url` in `application/config/config.php` or the login in `application/config/database.php`.

### Run the Tests

From the `CodeIgniter_3` folder. Apache and MySQL do not need to be running, and your own data is not touched:

```
C:\xampp\php\php.exe tests/run.php
```

Add words to run only matching tests, for example `tests/run.php login photos`. They pass on PHP 8.2 and 8.4.

---

## More Details

<details>
<summary><b>Going live</b></summary>

1. Copy the project without `.git`, `docs`, `tests` and `db`, and point the domain at the `CodeIgniter_3` folder. Import `db/schema.sql` into the live database.
2. Copy `application/config/production/live.example.php` to `live.php` in the same folder and fill in the address, database login and the email account that sends password and confirmation links. Do this **only on the live server**: the file switches the site to production.
3. Use a database user that can only reach this database, not `root`.
4. Turn on HTTPS and "force HTTPS" at your host. With an `https://` address, login only works over HTTPS.
5. Choose PHP 8.4. PHP 8.2 gets no security fixes after 31 December 2026. Turn on the PHP extensions `gd` and `exif`, and set `upload_max_filesize` to at least `10M` and `post_max_size` to at least `12M`.
6. Let the web server write to `uploads/`, `profile_pics/`, `application/cache/` and `application/logs/`.
7. Check that `/docs/`, `/uploads/.htaccess` and `/application/` are refused. The `.htaccess` files need Apache with `AllowOverride All`; on nginx, write the same rules in its own config.

In production visitors never see error details; they are saved in `application/logs/`.

</details>

<details>
<summary><b>Admins, reports and suspended accounts</b></summary>

People can report posts and comments. Reports wait on a page that only admins can open, from the flag in the header. To make someone an admin, run this in phpMyAdmin with their username:

```sql
UPDATE users SET is_admin = 1 WHERE username = 'their_username';
```

Admins can also suspend someone, from a report or from the person's profile. That logs them out and hides their profile, posts and comments from everyone, until an admin lifts it at `/suspension`. Nothing is deleted. Admins cannot be suspended.

</details>

<details>
<summary><b>Upgrading an older database</b></summary>

Back it up, then import these files from `CodeIgniter_3/db/` in order:

1. `utf8mb4.sql` stores emojis correctly.
2. `tags_and_unique_rules.sql` moves hashtags into their own tables and blocks duplicate likes and emails.
3. `mention_notifications.sql` allows notifications about @mentions.
4. `email_verification.sql` adds email verification and password reset links. Existing accounts count as verified.
5. `blocks_and_reports.sql` adds blocking and reports.
6. `suspended_accounts.sql` lets admins suspend accounts.

</details>

<details>
<summary><b>Page addresses</b></summary>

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

</details>

<details>
<summary><b>Notes for developers</b></summary>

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

### Blocking in new queries
`Block_model` knows who is looking. A new query that lists people or their posts needs `$this->Block_model->hide('users.id')` (or the column that holds the person's id), otherwise blocked and suspended people show up in it.

</details>

<details>
<summary><b>Troubleshooting</b></summary>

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

</details>

The full file list and request flows are in [Project Structure](CodeIgniter_3/docs/PROJECT_STRUCTURE.md). There are also guides to the [CSRF protection](CodeIgniter_3/docs/CSRF_IMPLEMENTATION_GUIDE.md) and [how to test it](CodeIgniter_3/docs/CSRF_TESTING_GUIDE.md).

---

## License

[MIT](CodeIgniter_3/license.txt)
