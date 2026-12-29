<?php
/**
 * One comment. Expects $comment (with username) and $post.
 * The writer and the post's owner get a delete button; others can report it.
 */
$viewer_id  = (int) $this->session->userdata('user_id');
$can_delete = $viewer_id && in_array($viewer_id, [(int) $comment['user_id'], (int) $post['user_id']], true);
?>
<div class="comment-item" id="comment-<?= (int) $comment['id']; ?>">
    <strong><a href="<?= site_url('profile/view/' . urlencode($comment['username'])); ?>">@<?= esc($comment['username']); ?></a></strong>
    <?= linkify_mentions(esc($comment['content'])); ?>
    <?php if ($can_delete): ?>
        <button type="button" class="comment-delete" title="Delete comment" aria-label="Delete comment"
                onclick="deleteComment(<?= (int) $comment['id']; ?>, <?= (int) $post['id']; ?>);"><i class="bi bi-trash"></i></button>
    <?php endif; ?>
    <?php if ($viewer_id && $viewer_id !== (int) $comment['user_id']): ?>
        <a href="<?= site_url('report/comment/' . (int) $comment['id']); ?>" class="comment-delete" title="Report comment" aria-label="Report comment"><i class="bi bi-flag"></i></a>
    <?php endif; ?>
</div>
