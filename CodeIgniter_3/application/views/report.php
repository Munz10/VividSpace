<?php /** Expects $type, $item and $author (id, username); $sent after a report. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <div class="mx-auto mt-3 w-100" style="max-width:480px;">
        <?php if (!empty($sent)): ?>
            <h1>Thank you</h1>
            <p>Your report was sent. We will not tell @<?= esc($author['username']); ?> who sent it.</p>
            <p>You can also block @<?= esc($author['username']); ?>, so that you do not see each other.</p>
            <a href="<?= site_url('profile/feed'); ?>" class="btn btn-primary btn-sm">Back to feed</a>
            <?php $this->load->view('partials/block_form', ['user' => $author, 'is_blocked' => false]); ?>
        <?php else: ?>
            <h1>Report this <?= $type; ?></h1>
            <?php if ($type === 'post'): ?>
                <img src="<?= esc_url(base_url(ltrim($item['image_path'], '/'))); ?>" alt="Reported post" class="img-fluid mb-2" style="max-height:200px;">
            <?php endif; ?>
            <p class="border-left pl-2"><strong>@<?= esc($author['username']); ?></strong> <?= esc($type === 'post' ? $item['caption'] : $item['content']); ?></p>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger"><?= esc($error); ?></div>
            <?php endif; ?>
            <form method="post" action="<?= site_url("report/$type/" . (int) $item['id']); ?>">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                <?php foreach (Report_model::REASONS as $value => $label): ?>
                    <div class="form-check">
                        <input type="radio" class="form-check-input" name="reason" id="reason-<?= $value; ?>" value="<?= $value; ?>" required <?= $this->input->post('reason') === $value ? 'checked' : ''; ?>>
                        <label class="form-check-label" for="reason-<?= $value; ?>"><?= $label; ?></label>
                    </div>
                <?php endforeach; ?>
                <div class="form-group mt-3">
                    <label for="details">Anything else we should know? (optional)</label>
                    <textarea class="form-control" name="details" id="details" maxlength="500"><?= esc($details ?? ''); ?></textarea>
                </div>
                <button type="submit" class="btn btn-danger">Send report</button>
                <a href="<?= site_url('post/detail/' . (int) ($type === 'post' ? $item['id'] : $item['post_id'])); ?>" class="btn btn-outline-secondary">Cancel</a>
            </form>
        <?php endif; ?>
    </div>
</div>
</body>
</html>
