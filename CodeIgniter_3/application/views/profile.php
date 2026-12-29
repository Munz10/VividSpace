<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($profile['username']); ?>'s Profile - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
        .profile-section { display: flex; padding-left: 5rem; margin-bottom: 1rem; margin-top: 1rem; }
        .profile-info { margin-right: 2rem; text-align: center; }
        .followers-info { display: flex; flex-direction: column; justify-content: center; flex: 1; text-align: center; font-size: 18px; }
        .post { border: 1px solid #ddd; border-radius: 0.5rem; margin-bottom: 15px; overflow: hidden; cursor: pointer; }
        .post img { width: 100%; height: 300px; object-fit: cover; border-bottom: 1px solid #ddd; }
        .post-body { padding: 10px; }
        hr { margin: 2rem; border: none; border-top: 2px solid #ddd; }
        #profile-sentinel { height: 1px; }
        #profile-loading { text-align: center; padding: 1rem; display: none; }
        @media (max-width: 575.98px) {
            .profile-section { flex-direction: column; padding-left: 0; }
            .profile-info { margin-right: 0; }
            hr { margin: 1rem 0; }
        }
    </style>
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header', [
        'actions' => '<a href="' . site_url('profile/edit') . '" class="btn btn-outline-secondary btn-sm">Edit profile</a> <a href="' . site_url('profile/logout') . '" class="btn btn-outline-secondary btn-sm">Log out</a>',
    ]); ?>

    <div class="profile-section">
        <div class="profile-info">
            <?php if (!empty($profile['profile_image'])): ?>
                <img src="<?= base_url(ltrim(htmlspecialchars($profile['profile_image']), '/')); ?>" alt="Profile Picture" class="profile-pic">
            <?php else: ?>
                <img src="<?= base_url('Images/default_profile_pic.png'); ?>" alt="Profile Picture" class="profile-pic">
            <?php endif; ?>
            <h1 class="profile-name">@<?= htmlspecialchars($profile['username']); ?></h1>
            <?php if (!empty($profile['first_name']) || !empty($profile['last_name'])): ?>
                <p><?= htmlspecialchars(trim($profile['first_name'] . ' ' . $profile['last_name'])); ?></p>
            <?php endif; ?>
            <?php if (!empty($profile['bio'])): ?>
                <p><?= htmlspecialchars($profile['bio']); ?></p>
            <?php endif; ?>
        </div>
        <div class="followers-info">
            <p><strong><?= $followers_count; ?></strong> Followers</p>
            <p><strong><?= $following_count; ?></strong> Following</p>
            <p class="mt-2">
                <a href="<?= site_url('profile/saved'); ?>" class="btn btn-outline-secondary btn-sm"><i class="bi bi-bookmark"></i> Saved Posts</a>
            </p>
        </div>
    </div>

    <hr>

    <?php if (empty($posts)): ?>
        <div class="text-center py-5">
            <p class="text-muted" style="font-size:1.1rem;">You haven't posted anything yet.</p>
            <a href="<?= site_url('profile/create_post'); ?>" class="btn btn-primary mt-2">Create your first post</a>
        </div>
    <?php else: ?>
        <div class="row" id="profile-posts">
            <?php $this->load->view('partials/profile_cards'); ?>
        </div>
        <div id="profile-sentinel"></div>
        <div id="profile-loading">Loading more posts…</div>
    <?php endif; ?>
</div>

<!-- Post detail modal -->
<div class="modal fade" id="post-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0">Post</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body modal-post-wrap" id="modal-post-body">
                <div class="text-center py-4">Loading…</div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<?php $this->load->view('partials/post_scripts'); ?>

<script>
    /* ---- Infinite scroll ---- */
    var profilePage = <?= (int) ($page ?? 1); ?>;
    var profileHasMore = <?= !empty($has_more) ? 'true' : 'false'; ?>;
    var profileLoading = false;

    if (profileHasMore) {
        var sentinel = document.getElementById('profile-sentinel');
        var observer = new IntersectionObserver(function(entries) {
            if (entries[0].isIntersecting && !profileLoading && profileHasMore) {
                profileLoading = true;
                document.getElementById('profile-loading').style.display = 'block';
                csrfPost('<?= site_url('profile/profile_more'); ?>/' + (profilePage + 1), {}, function(res) {
                    document.getElementById('profile-loading').style.display = 'none';
                    profileLoading = false;
                    if (res.status === 'success' && res.html) {
                        $('#profile-posts').append(res.html);
                        profilePage++;
                        profileHasMore = !!res.has_more;
                        if (!profileHasMore) observer.disconnect();
                    }
                }, function() {
                    document.getElementById('profile-loading').style.display = 'none';
                    profileLoading = false;
                });
            }
        }, { rootMargin: '200px' });
        observer.observe(sentinel);
    }
</script>
</body>
</html>
