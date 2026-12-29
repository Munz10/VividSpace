<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>#<?= htmlspecialchars($tag); ?> - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
    <style>
        .container { padding: 1rem; }
        .post-card { cursor: pointer; }
        .post-card img { width: 100%; height: 240px; object-fit: cover; border-radius: 6px 6px 0 0; }
        .modal-post-wrap { max-height: 85vh; overflow-y: auto; }
        .ajax-error { color: #c82333; font-size: 0.85rem; margin-top: 4px; }
        .icon-btn { cursor: pointer; font-size: 1.4rem; user-select: none; display: inline-flex; align-items: center; gap: 6px; color: #555; }
        .icon-btn.loading { pointer-events: none; opacity: 0.5; }
        .icon-btn .count { font-size: 0.9rem; color: #555; }
        .heart { color: #ccc; }
        .heart.liked { color: #e0245e; }
        .bm-icon { color: #ccc; }
        .icon-btn.saved .bm-icon { color: #f5a623; }
        .comment-item { padding: 5px 0; border-bottom: 1px solid #f0f0f0; font-size: 0.88rem; }
        .interaction-bar { display: flex; align-items: center; gap: 14px; margin: 8px 0; }
        .hashtag-link { color: #3897f0; margin-right: 4px; }
    </style>
</head>
<body>
<div class="container">
    <?php $this->load->view('partials/header'); ?>

    <h4 class="mt-3">#<?= htmlspecialchars($tag); ?></h4>
    <p class="text-muted"><?= $total; ?> post<?= $total !== 1 ? 's' : ''; ?></p>

    <?php if (empty($posts)): ?>
        <div class="text-center py-5">
            <p class="text-muted" style="font-size:1.1rem;">No posts with this hashtag yet.</p>
        </div>
    <?php else: ?>
        <div class="row mt-3">
            <?php foreach ($posts as $post): ?>
                <div class="col-md-4 mb-3">
                    <div class="card post-card" onclick="openPostModal(<?= (int) $post['id']; ?>)">
                        <img src="<?= base_url(ltrim($post['image_path'], '/')); ?>" alt="Post" loading="lazy">
                        <div class="card-body p-2">
                            <p class="mb-1" style="font-size:0.88rem;"><?= htmlspecialchars($post['caption']); ?></p>
                            <div class="card-meta">
                                <span><i class="bi bi-heart-fill" style="color:#e0245e;font-size:.9rem;"></i> <?= (int) $post['likes_count']; ?></span>
                                <span><i class="bi bi-chat"></i> <?= (int) $post['comments_count']; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($pages > 1): ?>
            <?php $tag_url = site_url('search/hashtag/' . rawurlencode($tag)) . '/'; ?>
            <nav class="mt-3" aria-label="Pages">
                <ul class="pagination justify-content-center">
                    <?php if ($page > 1): ?>
                        <li class="page-item"><a class="page-link" href="<?= $tag_url . ($page - 1); ?>">Previous</a></li>
                    <?php endif; ?>
                    <li class="page-item disabled"><span class="page-link">Page <?= $page; ?> of <?= $pages; ?></span></li>
                    <?php if ($page < $pages): ?>
                        <li class="page-item"><a class="page-link" href="<?= $tag_url . ($page + 1); ?>">Next</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>

<!-- Post detail modal -->
<div class="modal fade" id="post-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0">#<?= htmlspecialchars($tag); ?></h6>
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
