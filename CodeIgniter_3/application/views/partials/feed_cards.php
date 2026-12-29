<?php /** Posts in the feed grid, for the page and for infinite scroll. Expects $posts. */ ?>
<?php foreach ($posts as $post): ?>
<div class="col-md-4 mb-3 feed-card-col" data-post-id="<?= (int) $post['id']; ?>">
    <div class="card" role="button" tabindex="0" onclick="openPostModal(<?= (int) $post['id']; ?>)">
        <img src="<?= base_url(ltrim($post['image_path'], '/')); ?>" class="card-img-top" alt="Post Image" loading="lazy">
        <div class="card-body">
            <h2 class="h6 card-title mb-1"><?= htmlspecialchars($post['caption']); ?></h2>
            <p class="card-text mb-1"><small class="text-muted">by <?= htmlspecialchars($post['author_username']); ?></small></p>
            <div class="card-meta">
                <span><i class="bi bi-heart-fill heart"></i> <?= (int) $post['likes_count']; ?></span>
                <span><i class="bi bi-chat"></i> <?= (int) $post['comments_count']; ?></span>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
