<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blocked - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <div class="text-center mt-5">
        <p>You blocked <strong>@<?= esc($user['username']); ?></strong>, so you do not see each other's posts and comments.</p>
        <?php $this->load->view('partials/block_form', ['user' => $user, 'is_blocked' => true]); ?>
        <p class="mt-3"><a href="<?= site_url('block'); ?>">All blocked accounts</a></p>
    </div>
</div>
</body>
</html>
