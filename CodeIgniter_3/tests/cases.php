<?php
/** The tests. Each one creates its own users and posts. */

function profile_fields($user, array $changes = []) {
    return $changes + ['first_name' => 'Ann', 'last_name' => 'Lee', 'bio' => 'Hello', 'email' => $user->email];
}

return [

    // ---- Login and signup ----

    'login: correct password opens the feed' => function () {
        $browser = log_in(new_user());
        check_same(200, $browser->get('profile/feed')->status, 'feed status');
    },

    'login: wrong password is refused' => function () {
        $browser = browser();
        $result = $browser->post('login/process', ['username' => new_user()->name, 'password' => 'wrong'])->json();
        check_same('error', $result['status'], 'login');
        check(strpos($browser->get('profile/feed')->location, 'login') !== false, 'the feed should redirect to login');
    },

    'login: blocked after five wrong passwords' => function () {
        $user = new_user();
        $browser = browser();
        for ($i = 1; $i <= 5; $i++) {
            $browser->post('login/process', ['username' => $user->name, 'password' => 'wrong']);
            check_same(200, $browser->status, "attempt $i");
        }
        $browser->post('login/process', ['username' => $user->name, 'password' => PASSWORD]);
        check_same(429, $browser->status, 'sixth attempt, even with the right password');
    },

    'signup: creates an account that can log in' => function () {
        $browser = browser();
        $result = $browser->post('signup/create', ['username' => 'newcomer', 'email' => 'newcomer@example.com', 'password' => PASSWORD])->json();
        check_same(true, $result['success'], 'signup');
        log_in((object) ['name' => 'newcomer']);
    },

    'signup: short password is refused' => function () {
        $result = browser()->post('signup/create', ['username' => 'shorty', 'email' => 'shorty@example.com', 'password' => '1234567'])->json();
        check_same(false, $result['success'], 'signup');
        check_same(0, count_rows('users', "username = 'shorty'"), 'accounts created');
    },

    'signup: used username or email is refused' => function () {
        $user = new_user();
        $before = count_rows('users', '1');
        $same_name = browser()->post('signup/create', ['username' => $user->name, 'email' => 'other@example.com', 'password' => PASSWORD])->json();
        check_same(false, $same_name['success'], 'same username');
        $same_email = browser()->post('signup/create', ['username' => 'someone_else', 'email' => $user->email, 'password' => PASSWORD])->json();
        check_same(false, $same_email['success'], 'same email');
        check_same($before, count_rows('users', '1'), 'number of accounts');
    },

    // ---- Forgot password ----

    'password reset: the emailed link sets a new password once' => function () {
        $user = new_user();
        $old_login = log_in($user);
        $browser = browser();
        $browser->post('password/forgot', ['email' => $user->email]);
        list($link) = emailed_links($user->email);
        check(strpos($link, 'password/reset/') === 0, "unexpected link $link");
        check_same(0, count_rows('email_tokens', "token_hash = '" . basename($link) . "'"), 'tokens stored in plain text');

        $new = ['new_password' => 'a new password', 'confirm_password' => 'a new password'];
        $browser->post($link, ['confirm_password' => 'different'] + $new);
        check(strpos($browser->body, 'alert-danger') !== false, 'different passwords should be refused');
        $browser->post($link, ['new_password' => 'short', 'confirm_password' => 'short']);
        check(strpos($browser->body, 'alert-danger') !== false, 'a short password should be refused');

        $browser->post($link, $new);
        check(strpos($browser->location, 'login') !== false, 'should go to login');
        check(strpos($browser->get('login')->body, 'Your password is changed') !== false, 'login should confirm it');
        $login = function ($password) use ($user) {
            return browser()->post('login/process', ['username' => $user->name, 'password' => $password])->json()['status'];
        };
        check_same('success', $login('a new password'), 'new password');
        check_same('error', $login(PASSWORD), 'old password');
        check(strpos($old_login->get('profile/feed')->location, 'login') !== false, 'earlier logins should be ended');
        check(strpos($browser->post($link, $new)->body, 'no longer works') !== false, 'the link should work only once');
    },

    'password reset: expired, replaced and made-up links are refused' => function () {
        $user = new_user();
        $browser = browser();
        $browser->post('password/forgot', ['email' => $user->email]);
        $browser->post('password/forgot', ['email' => $user->email]);
        list($first, $second) = emailed_links($user->email);
        check(strpos($browser->get($second)->body, 'new_password') !== false, 'the newest link should work');
        $GLOBALS['db']->query("UPDATE email_tokens SET expires_at = NOW() - INTERVAL 1 SECOND WHERE user_id = $user->id");
        foreach ([$first, $second, 'password/reset/' . str_repeat('0', 64), 'password/reset'] as $link) {
            check(strpos($browser->get($link)->body, 'no longer works') !== false, "$link should be refused");
        }
    },

    'password reset: same answer for unknown emails, and few emails per person' => function () {
        $user = new_user();
        $strip = function ($body) {
            return preg_replace('/\s+/', ' ', strip_tags($body));
        };
        $known = $strip(browser()->post('password/forgot', ['email' => $user->email])->body);
        $unknown = $strip(browser()->post('password/forgot', ['email' => 'nobody@example.com'])->body);
        check_same($known, $unknown, 'answer');
        check_same([], emailed_links('nobody@example.com'), 'emails to a stranger');
        for ($i = 0; $i < 4; $i++) {
            browser()->post('password/forgot', ['email' => $user->email]);
        }
        check_same(3, count(emailed_links($user->email)), 'emails sent');
    },

    'password change: other logins end, this one stays' => function () {
        $user = new_user();
        $here = log_in($user);
        $elsewhere = log_in($user);
        $here->post('profile/reset_password', ['old_password' => PASSWORD, 'new_password' => 'a new password', 'confirm_new_password' => 'a new password']);
        check_same(200, $here->get('profile/feed')->status, 'this login');
        check(strpos($elsewhere->get('profile/feed')->location, 'login') !== false, 'the other login should be ended');
    },

    // ---- Email verification ----

    'email verification: needed to post and comment' => function () {
        $post = new_post(new_user());
        browser()->post('signup/create', ['username' => 'fresh_one', 'email' => 'fresh_one@example.com', 'password' => PASSWORD]);
        $browser = log_in((object) ['name' => 'fresh_one']);
        $comment = function () use ($browser, $post) {
            return $browser->post('post/add_comment', ['post_id' => $post->id, 'content' => 'Hi'])->json()['status'];
        };
        $id = value("SELECT id FROM users WHERE username = 'fresh_one'");

        check(strpos($browser->get('profile/feed')->body, 'confirm your email') !== false, 'the feed should show a reminder');
        check_same('error', $comment(), 'comment before');
        check(strpos($browser->post('profile/save_post', ['post_image' => png()])->location, 'verify') !== false, 'posting should lead to the confirm page');
        check_same(0, count_rows('posts', "user_id = $id"), 'posts before');

        $browser->post('verify/resend');
        list($first, $second) = emailed_links('fresh_one@example.com');
        check(strpos(browser()->get($first)->body, 'no longer works') !== false, 'the older link should be replaced');
        check(strpos(browser()->get($second)->body, 'Email confirmed') !== false, 'the link should work without being logged in');

        check_same('success', $comment(), 'comment after');
        $browser->post('profile/save_post', ['post_image' => png()]);
        check_same(1, count_rows('posts', "user_id = $id"), 'posts after');
        check(strpos($browser->get('profile/feed')->body, 'confirm your email') === false, 'the reminder should be gone');
    },

    'email verification: changing the address needs a new confirmation' => function () {
        $user = new_user();
        $browser = log_in($user);
        $browser->post('password/forgot', ['email' => $user->email]);
        $browser->post('profile/update', profile_fields($user, ['email' => 'moved@example.com', 'current_password' => PASSWORD]));
        check_same('0', value("SELECT email_verified FROM users WHERE id = $user->id"), 'verified after the change');
        check(strpos($browser->get(emailed_links($user->email)[0])->body, 'no longer works') !== false, 'links to the old address should stop working');
        $browser->get(emailed_links('moved@example.com')[0]);
        check_same('1', value("SELECT email_verified FROM users WHERE id = $user->id"), 'verified after the link');
    },

    // ---- Posts ----

    'post deletion: owner can delete, including likes, comments and image' => function () {
        $owner = new_user();
        $other = new_user();
        $post = new_post($owner);
        insert('likes', ['post_id' => $post->id, 'user_id' => $other->id]);
        insert('comments', ['post_id' => $post->id, 'user_id' => $other->id, 'content' => 'Nice']);

        log_in($owner)->post("profile/delete_post/$post->id");
        check_same(0, count_rows('posts', "id = $post->id"), 'posts left');
        check_same(0, count_rows('likes', "post_id = $post->id"), 'likes left');
        check_same(0, count_rows('comments', "post_id = $post->id"), 'comments left');
        check(!file_there($post->image), 'the image file should be gone');
    },

    'post deletion: a link cannot delete a post' => function () {
        $owner = new_user();
        $post = new_post($owner);
        check_same(405, log_in($owner)->get("profile/delete_post/$post->id")->status, 'status');
        check_same(1, count_rows('posts', "id = $post->id"), 'posts left');
    },

    'post deletion: needs a CSRF token' => function () {
        $owner = new_user();
        $post = new_post($owner);
        check_same(403, log_in($owner)->postWithoutToken("profile/delete_post/$post->id", ['x' => '1'])->status, 'status');
        check_same(1, count_rows('posts', "id = $post->id"), 'posts left');
    },

    'post deletion: other users are refused' => function () {
        $post = new_post(new_user());
        check_same(403, log_in(new_user())->post("profile/delete_post/$post->id")->status, 'status');
        check_same(1, count_rows('posts', "id = $post->id"), 'posts left');
        check(file_there($post->image), 'the image file should still be there');
    },

    'comments: text is kept as typed and shown safely' => function () {
        $user = new_user();
        $post = new_post($user);
        $text = "I <3 this \u{1F600} <script>alert(1)</script>";
        $browser = log_in($user);
        $browser->post('post/add_comment', ['post_id' => $post->id, 'content' => $text]);
        check_same($text, value("SELECT content FROM comments WHERE post_id = $post->id"), 'saved comment');
        $browser->get("post/detail/$post->id");
        check(strpos($browser->body, '<script>alert(1)') === false, 'the script must not run');
        check(strpos($browser->body, "I &lt;3 this \u{1F600} &lt;script&gt;") !== false, 'the comment should be shown as text');
    },

    'comments: writer and post owner can delete, others cannot' => function () {
        $owner = new_user();
        $writer = new_user();
        $other = new_user();
        $post = new_post($owner);
        $add = function () use ($post, $writer) {
            return insert('comments', ['post_id' => $post->id, 'user_id' => $writer->id, 'content' => 'Hi']);
        };
        $first = $add();
        $second = $add();
        $delete = function ($user, $id) use ($post) {
            $browser = log_in($user);
            $button = strpos($browser->get("post/detail/$post->id")->body, "deleteComment($id,") !== false;
            $status = $browser->post('post/delete_comment', ['comment_id' => $id])->json()['status'];
            return [$button, $status, count_rows('comments', "id = $id")];
        };
        check_same([false, 'error', 1], $delete($other, $first), 'someone else: button, result, comments left');
        check_same([true, 'success', 0], $delete($writer, $first), 'writer: button, result, comments left');
        check_same([true, 'success', 0], $delete($owner, $second), 'post owner: button, result, comments left');
    },

    'comments: logged-out visitors cannot delete' => function () {
        $user = new_user();
        $post = new_post($user);
        $id = insert('comments', ['post_id' => $post->id, 'user_id' => $user->id, 'content' => 'Hi']);
        $browser = browser();
        check(strpos($browser->get("post/detail/$post->id")->body, 'deleteComment(') === false, 'no delete button');
        $browser->post('post/delete_comment', ['comment_id' => $id]);
        check_same(1, count_rows('comments', "id = $id"), 'comments left');
    },

    'mentions: notify each mentioned person once' => function () {
        list($owner, $writer, $friend, $email) = [new_user(), new_user(), new_user(), new_user()];
        $post = new_post($owner);
        $text = '@' . strtoupper($friend->name) . ", @$friend->name @$owner->name @$writer->name @nobody_here me@$email->name";
        $result = log_in($writer)->post('post/add_comment', ['post_id' => $post->id, 'content' => $text])->json();
        check_same('success', $result['status'], 'comment');
        check(strpos($result['html'], "profile/view/$friend->name") !== false, 'the new comment should link the mention');

        $types = function ($user) {
            return value("SELECT GROUP_CONCAT(type) FROM notifications WHERE user_id = $user->id");
        };
        check_same('mention', $types($friend), 'mentioned friend');
        check_same('comment', $types($owner), 'mentioned post owner');
        check_same(null, $types($writer), 'writer mentioning themself');
        check_same(null, $types($email), 'name inside an email address');

        $page = log_in($friend)->get('notifications')->body;
        check(strpos($page, 'mentioned you in a comment') !== false, 'the notification should be shown');
        check(strpos($page, "post/detail/$post->id") !== false, 'the notification should link to the post');
    },

    'notifications: liking again does not notify again' => function () {
        $owner = new_user();
        $post = new_post($owner);
        $browser = log_in(new_user());
        for ($i = 0; $i < 3; $i++) { // like, unlike, like
            $browser->post('post/toggle_like', ['post_id' => $post->id]);
        }
        check_same(1, count_rows('likes', "post_id = $post->id"), 'likes');
        check_same(1, count_rows('notifications', "user_id = $owner->id"), 'notifications');
    },

    'notifications: show how long ago they happened' => function () {
        $user = new_user();
        $actor = new_user();
        foreach (['0 MINUTE', '5 MINUTE', '3 HOUR', '2 DAY'] as $age) {
            insert('notifications', ['user_id' => $user->id, 'actor_id' => $actor->id, 'type' => 'follow',
                'created_at' => value("SELECT NOW() - INTERVAL $age")]);
        }
        preg_match_all('/notif-time">([^<]*)</', log_in($user)->get('notifications')->body, $found);
        check_same(['just now', '5m ago', '3h ago', '2d ago'], $found[1], 'times');
    },

    // ---- Hashtags ----

    'hashtags: only exact matches are found' => function () {
        $browser = log_in(new_user());
        $add = function ($caption, $hashtags) use ($browser) {
            $browser->post('profile/save_post', ['caption' => $caption, 'hashtags' => $hashtags, 'post_image' => png()]);
        };
        $add('about art', '#Art, #art #museum');
        $add('about a party', '#party');
        $add('about coffee', "#caf\u{E9} #\u{1F600}");
        $shown = function ($tag) {
            $body = browser()->get('search/hashtag/' . rawurlencode($tag))->body;
            preg_match_all('/about (?:art|a party|coffee)/', $body, $found);
            return $found[0];
        };
        check_same(['about art'], $shown('art'), '#art');
        check_same(['about art'], $shown('MUSEUM'), '#MUSEUM');
        check_same(['about a party'], $shown('party'), '#party');
        check_same(['about coffee'], $shown("caf\u{E9}"), 'accented hashtag');
        check_same(['about coffee'], $shown("\u{1F600}"), 'emoji hashtag');
        check_same([], $shown("\u{1F602}"), 'a different emoji');
    },

    'hashtags: editing a post changes where it is found' => function () {
        $user = new_user();
        $post = new_post($user, 'moved post');
        $browser = log_in($user);
        $browser->post('post/update', ['id' => $post->id, 'caption' => 'moved post', 'hashtags' => '#before']);
        $browser->post('post/update', ['id' => $post->id, 'caption' => 'moved post', 'hashtags' => '#after']);
        check(strpos($browser->get('search/hashtag/before')->body, 'moved post') === false, 'should leave the old hashtag');
        check(strpos($browser->get('search/hashtag/after')->body, 'moved post') !== false, 'should join the new hashtag');
    },

    'hashtags: every post can be reached through the pages' => function () {
        $user = new_user();
        $tag = insert('tags', ['name' => 'many']);
        for ($i = 1; $i <= 25; $i++) {
            insert('post_tags', ['post_id' => new_post($user, "many-$i.")->id, 'tag_id' => $tag]);
        }
        $browser = browser();
        $seen = [];
        for ($path = 'search/hashtag/many', $pages = 0; $path && $pages < 10; $pages++) {
            $body = $browser->get($path)->body;
            preg_match_all('/many-\d+\./', $body, $found);
            $seen = array_merge($seen, $found[0]);
            $path = preg_match('#index\.php/([^"]+)">Next#', $body, $next) ? $next[1] : null;
        }
        check_same(3, $pages, 'pages');
        check_same(25, count($seen), 'posts shown');
        check_same(25, count(array_unique($seen)), 'different posts shown');
        check(strpos($body, '25 posts') !== false, 'the total should be shown');
    },

    'database: refuses duplicate emails and likes' => function () {
        $user = new_user();
        $post = new_post($user);
        $like = ['post_id' => $post->id, 'user_id' => $user->id];
        insert('likes', $like);
        $rows = ['likes' => $like, 'users' => ['username' => 'copycat', 'email' => $user->email, 'password_hash' => 'x']];
        foreach ($rows as $table => $row) {
            try {
                insert($table, $row);
                $refused = false;
            } catch (mysqli_sql_exception $e) {
                $refused = true;
            }
            check($refused, "a duplicate row in $table should be refused");
        }
    },

    // ---- Profile edits ----

    'profile edit: valid changes are saved' => function () {
        $user = new_user();
        $bio = "I <3 photos \u{1F4F7}";
        log_in($user)->post('profile/update', profile_fields($user, ['bio' => $bio]));
        check_same($bio, value("SELECT bio FROM users WHERE id = $user->id"), 'bio');
        check_same('Ann', value("SELECT first_name FROM users WHERE id = $user->id"), 'first name');
    },

    'profile edit: bad input is refused and kept in the form' => function () {
        $user = new_user();
        $other = new_user();
        $browser = log_in($user);
        $bad = [
            'invalid email'  => ['email' => 'nope'],
            'used email'     => ['email' => $other->email],
            'email without password' => ['email' => 'fresh@example.com'],
            'email with wrong password' => ['email' => 'fresh@example.com', 'current_password' => 'wrong'],
            'long name'      => ['last_name' => str_repeat('x', 51)],
            'long biography' => ['bio' => str_repeat('x', 501)],
        ];
        foreach ($bad as $what => $change) {
            $browser->post('profile/update', profile_fields($user, $change + ['first_name' => 'Typed']));
            check(strpos($browser->body, 'alert-danger') !== false, "$what: an error should be shown");
            check(strpos($browser->body, 'value="Typed"') !== false, "$what: the typed name should still be there");
        }
        check_same(null, value("SELECT first_name FROM users WHERE id = $user->id"), 'saved first name');
        check_same($user->email, value("SELECT email FROM users WHERE id = $user->id"), 'saved email');
    },

    'profile edit: saved text cannot inject HTML into the form' => function () {
        $user = new_user();
        $browser = log_in($user);
        $attack = '"><script>alert(1)</script>';
        $browser->post('profile/update', profile_fields($user, ['first_name' => $attack, 'bio' => '</textarea>' . $attack]));
        check_same($attack, value("SELECT first_name FROM users WHERE id = $user->id"), 'saved first name');
        check(strpos($browser->get('profile/edit')->body, '<script>alert(1)') === false, 'the script must not run');
    },

    'profile edit: a new picture replaces the old file' => function () {
        $user = new_user();
        $browser = log_in($user);
        $sql = "SELECT profile_image FROM users WHERE id = $user->id";
        $browser->post('profile/update', profile_fields($user, ['profile_image' => png()]));
        $first = value($sql);
        check($first && file_there($first), 'the first picture should be saved');
        $browser->post('profile/update', profile_fields($user, ['profile_image' => png()]));
        $second = value($sql);
        check($second !== $first && file_there($second), 'the second picture should be saved');
        check(!file_there($first), 'the first picture should be gone');
    },

    // ---- Account deletion ----

    'account deletion: removes everything of that user and nothing else' => function () {
        $user = new_user();
        $other = new_user();
        $mine = new_post($user);
        $theirs = new_post($other);
        foreach ([[$mine, $other], [$theirs, $user], [$theirs, $other]] as list($post, $by)) {
            insert('likes', ['post_id' => $post->id, 'user_id' => $by->id]);
            insert('comments', ['post_id' => $post->id, 'user_id' => $by->id, 'content' => 'Hi']);
        }
        insert('user_follows', ['follower_id' => $user->id, 'following_id' => $other->id]);

        log_in($user)->post('profile/delete_account', ['password' => PASSWORD]);

        check_same(0, count_rows('users', "id = $user->id"), 'account left');
        check_same(0, count_rows('posts', "user_id = $user->id"), 'posts left');
        check(!file_there($mine->image), 'the image file should be gone');
        check_same(1, count_rows('posts', "id = $theirs->id"), "other user's post");
        check_same(1, count_rows('likes', "post_id = $theirs->id"), "other user's like");
        check_same(1, count_rows('comments', "post_id = $theirs->id"), "other user's comment");
        check(file_there($theirs->image), "the other user's image should still be there");
    },

    'account deletion: wrong password is refused' => function () {
        $user = new_user();
        log_in($user)->post('profile/delete_account', ['password' => 'wrong']);
        check_same(1, count_rows('users', "id = $user->id"), 'accounts');
    },

    // ---- Logged-out visitors ----
    // Browser fails a test when a page shows a PHP warning.

    'public pages: open without errors when logged out' => function () {
        $post = new_post(new_user());
        $browser = browser();
        check(strpos($browser->get('')->body, 'Welcome to VividSpace') !== false, 'the landing page should be the home page');
        foreach (['login', 'signup', "post/detail/$post->id", 'search/hashtag/sunset'] as $page) {
            check_same(200, $browser->get($page)->status, $page);
        }
    },

    'post pages: load the shared like, bookmark and comment code' => function () {
        $user = new_user();
        $post = new_post($user);
        $browser = log_in($user);
        foreach (['profile', 'profile/feed', 'profile/saved', 'search/hashtag/sunset', "post/detail/$post->id"] as $page) {
            $body = $browser->get($page)->body;
            check(strpos($body, 'assets/js/post-actions.js') !== false, "$page should load post-actions.js");
        }
    },

    'private pages: ask logged-out visitors to log in' => function () {
        $browser = browser();
        foreach (['profile', 'profile/feed', 'profile/edit', 'notifications', 'search/result?query=a'] as $page) {
            check(strpos($browser->get($page)->location, '/login') !== false, "$page should redirect to login");
        }
    },

    // ---- Photos ----

    'photos: location is removed' => function () {
        $photo = add_camera_data(image_bytes(imagecreatetruecolor(60, 40), 'jpeg'), 1);
        $folder = $GLOBALS['app'];
        file_put_contents("$folder/original.jpg", $photo);
        check(isset(exif_read_data("$folder/original.jpg")['GPSLatitude']), 'the test photo should have a location');
        $saved = upload_photo(log_in(new_user()), $photo, 'jpeg');
        check($saved !== null, 'the photo should be accepted');
        check(strpos(file_get_contents($saved), 'Exif') === false, 'the saved photo still has camera data');
    },

    'photos: are turned the right way up' => function () {
        $browser = log_in(new_user());
        // Which side of the scene the first stored row and column show, per the EXIF standard.
        $sides = [1 => ['top', 'left'], ['top', 'right'], ['bottom', 'right'], ['bottom', 'left'],
            ['left', 'top'], ['right', 'top'], ['right', 'bottom'], ['left', 'bottom']];
        $colours = [[0xFF0000, 0x00FF00], [0x0000FF, 0xFFFFFF]]; // the scene: [top, bottom], each [left, right]
        foreach ($sides as $orientation => list($first_row, $first_column)) {
            $sideways = $orientation >= 5;
            list($width, $height) = $sideways ? [40, 60] : [60, 40]; // the scene is always 60 x 40
            $image = imagecreatetruecolor($width, $height);
            foreach ([0, 1] as $row) {
                foreach ([0, 1] as $column) {
                    $down   = $sideways ? $column ^ ($first_column === 'bottom') : $row ^ ($first_row === 'bottom');
                    $across = $sideways ? $row ^ ($first_row === 'right') : $column ^ ($first_column === 'right');
                    imagefilledrectangle($image, $column * $width / 2, $row * $height / 2,
                        ($column + 1) * $width / 2 - 1, ($row + 1) * $height / 2 - 1, $colours[$down][$across]);
                }
            }
            $saved = imagecreatefromjpeg(upload_photo($browser, add_camera_data(image_bytes($image, 'jpeg'), $orientation), 'jpeg'));
            check_same([60, 40], [imagesx($saved), imagesy($saved)], "size for orientation $orientation");
            foreach ([[10, 10, 0xFF0000], [50, 10, 0x00FF00], [10, 30, 0x0000FF], [50, 30, 0xFFFFFF]] as list($x, $y, $expected)) {
                $actual = imagecolorat($saved, $x, $y);
                foreach ([16, 8, 0] as $shift) {
                    check(abs(($actual >> $shift & 255) - ($expected >> $shift & 255)) < 40,
                        sprintf('orientation %d at %d,%d: expected %06X, got %06X', $orientation, $x, $y, $expected, $actual));
                }
            }
        }
    },

    'photos: up to 10 MB are accepted and made smaller' => function () {
        $browser = log_in(new_user());
        $image = imagecreatetruecolor(1500, 2000);
        for ($i = 0; $i < 3000000; $i++) {
            imagesetpixel($image, $i % 1500, intdiv($i, 1500), mt_rand(0, 0xFFFFFF));
        }
        $photo = image_bytes($image, 'jpeg');
        check(strlen($photo) > 2.5 * 1048576 && strlen($photo) < 10 * 1048576, 'test photo size: ' . strlen($photo));
        $saved = upload_photo($browser, $photo, 'jpeg');
        check($saved !== null, 'the photo should be accepted');
        check_same([1280, 1707], array_slice(getimagesize($saved), 0, 2), 'saved size');

        $small = image_bytes(imagecreatetruecolor(20, 20), 'jpeg');
        check_same(null, upload_photo($browser, $small . str_repeat('x', 11 * 1048576), 'jpeg'), 'photo over 10 MB');
        check(strpos($browser->get('profile/create_post')->body, 'alert-danger') !== false, 'an error should be shown');
    },

    'photos: broken and enormous pictures are refused' => function () {
        $browser = log_in(new_user());
        $files = count(glob($GLOBALS['app'] . '/uploads/*'));
        $broken = substr(image_bytes(imagecreatetruecolor(60, 40), 'jpeg'), 0, 100);
        check_same(null, upload_photo($browser, $broken, 'jpeg'), 'broken photo');

        $header = 'IHDR' . pack('NNC5', 30000, 30000, 8, 2, 0, 0, 0);
        $enormous = "\x89PNG\r\n\x1A\n" . pack('N', 13) . $header . pack('N', crc32($header));
        check_same(null, upload_photo($browser, $enormous, 'png'), 'photo of 30000 x 30000');
        check_same($files, count(glob($GLOBALS['app'] . '/uploads/*')), 'files kept');
    },

    'photos: transparency and moving GIFs are kept' => function () {
        $browser = log_in(new_user());
        $image = imagecreatetruecolor(1400, 20);
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 255, 0, 0, 127));
        foreach ([$image, imagescale($image, 30, 20)] as $png) {
            imagesavealpha($png, true);
            $saved = imagecreatefrompng(upload_photo($browser, image_bytes($png, 'png'), 'png'));
            check_same(127, imagecolorsforindex($saved, imagecolorat($saved, 5, 5))['alpha'], 'transparency');
        }

        $still = imagecreate(20, 20);
        imagecolorallocate($still, 255, 0, 0);
        $gif = image_bytes($still, 'gif');
        $frame = substr($gif, 13 + 3 * (2 << (ord($gif[10]) & 7)), -1);
        $moving = substr($gif, 0, -1) . $frame . ';';
        check_same($moving, file_get_contents(upload_photo($browser, $moving, 'gif')), 'moving GIF');
    },

    // ---- Live site ----

    'live site: uses its own address and secure cookies' => function () {
        list($status, $headers, $body) = live_page('login');
        check_same(200, $status, 'status');
        check(strpos($body, 'https://www.example.com/assets/') !== false, 'links should use the live address');
        $cookies = implode("\n", preg_grep('/^Set-Cookie:/i', $headers));
        foreach (['csrf_cookie_name=.*secure', 'ci_session=.*secure', 'ci_session=.*httponly'] as $pattern) {
            check(preg_match("/$pattern/i", $cookies) === 1, "cookies should match $pattern:\n$cookies");
        }
        check_same(404, live_page('test_csrf')[0], 'test page status');
    },

    'live site: sends email through the mail server' => function () {
        $user = new_user();
        list($status, , $body) = live_page('password/forgot', ['email' => $user->email]);
        check_same(200, $status, 'status');
        check(strpos($body, 'Check your email') !== false, 'the page should confirm it');
        $sent = (string) @file_get_contents($GLOBALS['app'] . '/sent.txt');
        check(strpos($sent, $user->email) !== false, 'the email should reach the server');
        check(preg_match('#https://www\.example\.com/index\.php/password/reset/[0-9a-f]{64}\s#', $sent) === 1, "the link should be whole:\n$sent");
        check_same([], emailed_links($user->email), 'emails saved as files');
    },

    'live site: errors show no details' => function () {
        $post = new_post(new_user());
        check_same(200, live_page("post/detail/$post->id")[0], 'status before the error');
        $GLOBALS['db']->query('RENAME TABLE comments TO comments_away');
        try {
            list($status, , $body) = live_page("post/detail/$post->id");
        } finally {
            $GLOBALS['db']->query('RENAME TABLE comments_away TO comments');
        }
        check_same(500, $status, 'status');
        check(preg_match('/comments|SELECT|\.php|Stack trace/i', $body) === 0, 'the page shows: ' . substr($body, 0, 300));
        check(trim($body) !== '', 'visitors should see a message, not a blank page');
    },
];
