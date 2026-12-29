<?php /** Your own posts in the profile grid, for the page and for infinite scroll. Expects $posts. */ ?>
<?php foreach ($posts as $post): ?>
<div class="col-md-4 mb-3" data-post-id="<?= (int) $post['id']; ?>">
    <div class="post" role="button" tabindex="0" onclick="openPostModal(<?= (int) $post['id']; ?>)">
        <img src="<?= base_url(ltrim($post['image_path'], '/')); ?>" alt="Post Image" loading="lazy">
        <div class="post-body">
            <p class="mb-1"><?= htmlspecialchars($post['caption']); ?></p>
            <div class="card-meta">
                <span><i class="bi bi-heart-fill heart"></i> <?= (int) $post['likes_count']; ?></span>
                <span><i class="bi bi-chat"></i> <?= (int) $post['comments_count']; ?></span>
                <a href="<?= site_url('post/edit/' . $post['id']); ?>" class="ml-auto text-secondary" onclick="event.stopPropagation();">Edit</a>
            </div>
        </div>
    </div>
</div>
<?php endforeach; ?>
