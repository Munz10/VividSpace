<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reports - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <h4 class="mt-3">Reports to review</h4>
    <?php $this->load->view('partials/messages'); ?>
    <?php if (!$items): ?>
        <p class="text-muted">Nothing to review.</p>
    <?php endif; ?>
    <?php foreach ($items as $item): ?>
        <div class="border rounded p-3 mb-3">
            <p class="mb-2"><strong><?= ucfirst($item['type']); ?> by @<?= esc($item['author']); ?></strong>
                <?php if ($item['is_suspended']): ?><span class="text-muted">(suspended)</span><?php endif; ?></p>
            <?php if ($item['type'] === 'post'): ?>
                <img src="<?= esc_url(base_url(ltrim($item['image_path'], '/'))); ?>" alt="Reported post" class="img-fluid mb-2" style="max-height:250px;" loading="lazy">
                <p class="mb-2"><?= esc($item['caption']); ?> <span class="text-muted"><?= esc($item['hashtags']); ?></span></p>
            <?php else: ?>
                <p class="border-left pl-2 mb-2"><?= esc($item['content']); ?></p>
            <?php endif; ?>
            <ul class="mb-3">
                <?php foreach ($item['reports'] as $report): ?>
                    <li><?= Report_model::REASONS[$report['reason']]; ?> <span class="text-muted">(@<?= esc($report['reporter']); ?>, <?= esc($report['created_at']); ?>)</span>
                        <?php if ($report['details']): ?><br><?= esc($report['details']); ?><?php endif; ?></li>
                <?php endforeach; ?>
            </ul>
            <form method="post" action="<?= site_url('report/decide'); ?>" class="d-inline-block">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
                <input type="hidden" name="type" value="<?= $item['type']; ?>">
                <input type="hidden" name="id" value="<?= (int) $item['item_id']; ?>">
                <button type="submit" name="decision" value="keep" class="btn btn-secondary btn-sm">Keep it</button>
                <button type="submit" name="decision" value="delete" class="btn btn-danger btn-sm" onclick="return confirm('Delete this <?= $item['type']; ?>? This cannot be undone.');">Delete the <?= $item['type']; ?></button>
            </form>
            <?php if (!$item['is_admin'] && !$item['is_suspended']): ?>
                <?php $this->load->view('partials/suspend_form', ['user' => ['id' => $item['author_id']], 'is_suspended' => false, 'label' => 'Suspend @' . $item['author']]); ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
    <p><a href="<?= site_url('suspension'); ?>">Suspended accounts</a></p>
</div>
</body>
</html>
