<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($user_profile['username']); ?>'s Profile - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
        .profile-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 8px; margin: 1rem 0; }
        .profile-info { text-align: center; }
        .follow-info { text-align: center; }
        .post {
            border: 1px solid #ddd;
            border-radius: 0.5rem;
            margin-bottom: 15px;
            overflow: hidden;
        }
        .post img {
            width: 100%;
            height: 400px;
            object-fit: cover;
            border-bottom: 1px solid #ddd;
        }
        .post-body { padding: 10px; }
        .follow-btn { min-width: 84px; }
        hr {
            margin: 2rem;
            border: none;
            border-top: 2px solid #ddd;
        }
        @media (max-width: 575.98px) {
            .profile-actions { justify-content: center; }
            .post img { height: 300px; }
            hr { margin: 1rem 0; }
        }
    </style>
</head>
<body>
    <div class="container app-container">
        <?php $this->load->view('partials/header'); ?>
        <?php $is_own_profile = ($this->session->userdata('user_id') == $user_profile['id']); ?>
        <?php if (!$is_own_profile): ?>
        <div class="profile-actions">
            <button class="btn btn-sm follow-btn <?= $is_following ? 'btn-outline-secondary' : 'btn-primary'; ?>" data-following="<?= $is_following ? 1 : 0; ?>" data-following-id="<?= $user_profile['id']; ?>"
                    onclick="toggleFollow(this);">
                <?= $is_following ? 'Unfollow' : 'Follow'; ?>
            </button>
            <?php $this->load->view('partials/block_form', ['user' => $user_profile, 'is_blocked' => false]); ?>
            <?php if ($can_suspend): ?>
                <?php $this->load->view('partials/suspend_form', ['user' => $user_profile, 'is_suspended' => false]); ?>
            <?php endif; ?>
        </div>
        <p id="follow-error" class="text-danger text-center mb-0"></p>
        <?php endif; ?>
        <div class="profile-info">
            <?php if (!empty($user_profile['profile_image'])): ?>
                <img src="<?= base_url(ltrim(htmlspecialchars($user_profile['profile_image']), '/')); ?>" alt="Profile Picture" class="profile-pic">
            <?php else: ?>
                <img src="<?= base_url('Images/default_profile_pic.png'); ?>" alt="Profile Picture" class="profile-pic">
            <?php endif; ?>
            <h1 class="profile-name">@<?= htmlspecialchars($user_profile['username']); ?></h1>
            <?php if (!empty($user_profile['first_name']) || !empty($user_profile['last_name'])): ?>
                <p><?= htmlspecialchars($user_profile['first_name'] . ' ' . $user_profile['last_name']); ?></p>
            <?php endif; ?>
            <?php if (!empty($user_profile['bio'])): ?>
                <p><?= htmlspecialchars($user_profile['bio']); ?></p>
            <?php endif; ?>
        </div>
        <div class="follow-info">
            <p><strong id="followers-count"><?= $followers_count ?></strong> Followers</p>
            <p><strong id="following-count"><?= $following_count ?></strong> Following</p>
        </div>
        <hr>
        <?php if (empty($posts)): ?>
            <div class="text-center">
                <p class="text-muted">No posts yet.</p>
            </div>
        <?php else: ?>
            <div class="row">
                <?php foreach ($posts as $post): ?>
                    <div class="col-md-4 mb-3">
                        <div class="post">
                            <a href="<?= site_url('post/detail/' . $post['id']); ?>">
                                <img src="<?= base_url(ltrim($post['image_path'], '/')); ?>" alt="Post Image" loading="lazy">
                            </a>
                            <div class="post-body">
                                <p><?= htmlspecialchars($post['caption']); ?></p>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php if (($page ?? 1) > 1 || !empty($has_more)): ?>
                <nav class="mt-3">
                    <ul class="pagination justify-content-center">
                        <?php if (($page ?? 1) > 1): ?>
                            <li class="page-item"><a class="page-link" href="<?= site_url('profile/view/' . $user_profile['username'] . '/' . ($page - 1)); ?>">Previous</a></li>
                        <?php endif; ?>
                        <?php if (!empty($has_more)): ?>
                            <li class="page-item"><a class="page-link" href="<?= site_url('profile/view/' . $user_profile['username'] . '/' . ($page + 1)); ?>">Next</a></li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="<?= asset_url('js/csrf-ajax.js'); ?>"></script>

    <script>
        var followUrl   = '<?= site_url('follow/do_follow'); ?>';
        var unfollowUrl = '<?= site_url('follow/do_unfollow'); ?>';

        function toggleFollow(buttonElement) {
            var button = $(buttonElement);
            if (button.prop('disabled')) return;
            button.prop('disabled', true);
            $('#follow-error').text('');

            var followingId = button.data('following-id');
            var isFollowing = button.data('following') == 1;

            csrfPost(
                isFollowing ? unfollowUrl : followUrl,
                { following_id: followingId },
                function(response) {
                    button.prop('disabled', false);
                    if (response.status !== 'success') {
                        $('#follow-error').text('Action failed. Please try again.');
                        return;
                    }
                    button.data('following', isFollowing ? 0 : 1)
                        .toggleClass('btn-primary', isFollowing)
                        .toggleClass('btn-outline-secondary', !isFollowing)
                        .text(isFollowing ? 'Follow' : 'Unfollow');
                    if (typeof response.followers_count !== 'undefined') {
                        $('#followers-count').text(response.followers_count);
                    }
                    if (typeof response.following_count !== 'undefined') {
                        $('#following-count').text(response.following_count);
                    }
                },
                function() {
                    button.prop('disabled', false);
                    $('#follow-error').text('Request failed. Please try again.');
                }
            );
        }
    </script>
</body>
</html>