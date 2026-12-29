<?php /** Suspend button, or the one that lifts it. Expects $user (id) and $is_suspended; $label is optional. For admins. */ ?>
<form method="post" action="<?= site_url($is_suspended ? 'suspension/remove' : 'suspension/add'); ?>" class="d-inline-block"
      <?php if (!$is_suspended): ?>onsubmit="return confirm('Suspend this account? The person is logged out, and nobody sees their profile, posts or comments until you lift it.');"<?php endif; ?>>
    <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
    <input type="hidden" name="user_id" value="<?= (int) $user['id']; ?>">
    <button type="submit" class="btn btn-sm <?= $is_suspended ? 'btn-outline-secondary' : 'btn-outline-danger'; ?>"><?= $is_suspended ? 'Lift suspension' : esc($label ?? 'Suspend'); ?></button>
</form>
