<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Post Details - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
        .card { border: none; margin-top: 1rem; }
        .card-body { width: 100%; max-width: 600px; margin: 0 auto; padding: 0; }
        .card-title { margin-bottom: 0.5rem; }
        .card-text { font-size: 0.9rem; margin-right: 0.5rem; display: inline; }
    </style>
</head>
<body>
    <div class="container app-container">
        <?php $this->load->view('partials/header'); ?>
        <h1 class="sr-only">Post by @<?= esc($post['username']); ?></h1>
        <div class="card">
            <img class="post-card-img" src="<?= esc_url(base_url(ltrim($post['image_path'], '/'))); ?>" alt="Post Image">
            <div class="card-body">
                <h2 class="h5 card-title">
                    <a href="<?= site_url('profile/view/' . urlencode($post['username'])); ?>">
                        @<?= esc($post['username']); ?>
                    </a>
                </h2>
                <p class="card-text"><?= esc($post['caption']); ?></p>
                <p class="card-text mt-1"><small class="text-muted"><?= short_date($post['created_at']); ?></small></p>

                <!-- Hashtags as clickable links -->
                <?php if (!empty($post['hashtags'])): ?>
                    <p class="hashtags">
                        <?php
                        foreach (parse_hashtags($post['hashtags']) as $tag):
                        ?>
                            <a href="<?= site_url('search/hashtag/' . rawurlencode($tag)); ?>" class="hashtag-link">#<?= esc($tag); ?></a>
                        <?php endforeach; ?>
                    </p>
                <?php endif; ?>

                <!-- Interaction bar -->
                <div class="interaction-bar mt-2">
                    <button type="button" id="like-btn-<?= $post['id']; ?>" class="icon-btn <?= !empty($is_liked) ? 'liked' : ''; ?>" title="Like" onclick="toggleLike(<?= $post['id']; ?>);">
                        <i class="bi bi-heart heart-empty"></i>
                        <i class="bi bi-heart-fill heart-filled"></i>
                        <span class="count" id="like-count-<?= $post['id']; ?>"><?= (int) $post['likes_count']; ?></span>
                    </button>
                    <button type="button" id="comment-toggle-<?= $post['id']; ?>" class="icon-btn" title="Comment" onclick="toggleCommentForm(<?= $post['id']; ?>);">
                        <i class="bi bi-chat"></i>
                        <span class="count" id="comment-count-<?= $post['id']; ?>"><?= (int) $post['comments_count']; ?></span>
                    </button>
                    <button type="button" id="bm-btn-<?= $post['id']; ?>" class="icon-btn <?= !empty($is_saved) ? 'saved' : ''; ?>" title="Save" onclick="toggleBookmark(<?= $post['id']; ?>);">
                        <i class="bi bi-bookmark bm-empty"></i>
                        <i class="bi bi-bookmark-fill bm-filled"></i>
                    </button>
                    <?php if ($this->session->userdata('user_id') == $post['user_id']): ?>
                        <a href="<?= site_url('post/edit/' . $post['id']); ?>" class="btn btn-outline-secondary btn-sm">Edit</a>
                        <form method="post" action="<?= site_url('profile/delete_post/' . $post['id']); ?>" style="margin:0;" onsubmit="return confirm('Delete this post?');">
                            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                        </form>
                    <?php elseif ($this->session->userdata('logged_in')): ?>
                        <a href="<?= site_url('report/post/' . $post['id']); ?>" class="icon-btn text-muted" title="Report post" aria-label="Report post"><i class="bi bi-flag"></i></a>
                    <?php endif; ?>
                </div>
                <div id="like-error-<?= $post['id']; ?>" class="ajax-error"></div>

                <!-- Existing comments -->
                <div id="comments-container-<?= $post['id']; ?>" class="mt-2">
                    <?php foreach ($comments as $comment): ?>
                        <?php $this->load->view('partials/comment', ['comment' => $comment, 'post' => $post]); ?>
                    <?php endforeach; ?>
                </div>

                <!-- Comment form (toggled by the 💬 button) -->
                <div id="comment-section-<?= $post['id']; ?>" style="display:none;" class="mt-2">
                    <form onsubmit="event.preventDefault(); addComment(<?= $post['id']; ?>);">
                        <div class="input-group">
                            <input type="text" id="comment-content-<?= $post['id']; ?>" class="form-control" placeholder="Write a comment…" aria-label="Write a comment">
                            <div class="input-group-append">
                                <button type="submit" id="comment-submit-<?= $post['id']; ?>" class="btn btn-primary">Post</button>
                            </div>
                        </div>
                        <div id="comment-error-<?= $post['id']; ?>" class="ajax-error"></div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <?php $this->load->view('partials/post_scripts'); ?>

    <script>
        function toggleCommentForm(postId) {
            if (needsLogin()) return;
            $('#comment-section-' + postId).toggle();
            if ($('#comment-section-' + postId).is(':visible')) {
                $('#comment-content-' + postId).focus();
            }
        }
    </script>
</body>
</html>
