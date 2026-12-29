<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blocked accounts - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <h4 class="mt-3">Blocked accounts</h4>
    <?php if (!$users): ?>
        <p class="text-muted">You have not blocked anyone.</p>
    <?php endif; ?>
    <?php foreach ($users as $user): ?>
        <div class="d-flex align-items-center border-bottom py-2">
            <img src="<?= base_url($user['profile_image'] ? esc(ltrim($user['profile_image'], '/')) : 'Images/default_profile_pic.png'); ?>" alt="" class="profile-icon mr-2">
            <span class="flex-grow-1">@<?= esc($user['username']); ?></span>
            <?php $this->load->view('partials/block_form', ['user' => $user, 'is_blocked' => true]); ?>
        </div>
    <?php endforeach; ?>
</div>
</body>
</html>
