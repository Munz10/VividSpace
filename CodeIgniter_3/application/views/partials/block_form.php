<?php /** Block or unblock button. Expects $user (id, username) and $is_blocked. */ ?>
<form method="post" action="<?= site_url($is_blocked ? 'block/remove' : 'block/add'); ?>" class="d-inline-block ml-2"
      <?php if (!$is_blocked): ?>onsubmit="return confirm('Block this person? You will not see each other, and you will stop following each other.');"<?php endif; ?>>
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <input type="hidden" name="user_id" value="<?= (int) $user['id']; ?>">
    <button type="submit" class="btn btn-sm <?= $is_blocked ? 'btn-outline-secondary' : 'btn-outline-danger'; ?>"><?= $is_blocked ? 'Unblock' : 'Block'; ?></button>
</form>
