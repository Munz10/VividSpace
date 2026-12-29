<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Saved Posts - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
    </style>
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <h1><i class="bi bi-bookmark-fill"></i> Saved Posts</h1>

    <?php if (empty($posts)): ?>
        <div class="text-center py-5">
            <p class="text-muted" style="font-size:1.1rem;">You haven't saved any posts yet.</p>
            <a href="<?= site_url('profile/feed'); ?>" class="btn btn-primary mt-2">Explore Feed</a>
        </div>
    <?php else: ?>
        <div class="row mt-3">
            <?php foreach ($posts as $post): ?>
                <div class="col-md-4 mb-3">
                    <div class="card post-card" role="button" tabindex="0" onclick="openPostModal(<?= (int) $post['id']; ?>)">
                        <img src="<?= base_url(ltrim($post['image_path'], '/')); ?>" alt="Post" loading="lazy">
                        <div class="card-body p-2">
                            <p class="mb-0 text-muted" style="font-size:0.82rem;">
                                by <a href="<?= site_url('profile/view/' . urlencode($post['author_username'])); ?>" onclick="event.stopPropagation();">@<?= htmlspecialchars($post['author_username']); ?></a>
                            </p>
                            <p class="mb-1" style="font-size:0.88rem;"><?= htmlspecialchars($post['caption']); ?></p>
                            <div class="card-meta">
                                <span><i class="bi bi-heart-fill heart"></i> <?= (int) $post['likes_count']; ?></span>
                                <span><i class="bi bi-chat"></i> <?= (int) $post['comments_count']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Post detail modal -->
<div class="modal fade" id="post-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0">Saved Post</h6>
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
</body>
</html>
