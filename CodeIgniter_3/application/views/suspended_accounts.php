<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suspended accounts - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <h4 class="mt-3">Suspended accounts</h4>
    <?php $this->load->view('partials/messages'); ?>
    <?php if (!$users): ?>
        <p class="text-muted">Nobody is suspended. To suspend someone, open their profile or a report about them.</p>
    <?php endif; ?>
    <?php foreach ($users as $user): ?>
        <div class="d-flex align-items-center border-bottom py-2">
            <span class="flex-grow-1">@<?= esc($user['username']); ?></span>
            <?php $this->load->view('partials/suspend_form', ['user' => $user, 'is_suspended' => true]); ?>
        </div>
    <?php endforeach; ?>
    <p class="mt-3"><a href="<?= site_url('report'); ?>">Reports to review</a></p>
</div>
</body>
</html>
