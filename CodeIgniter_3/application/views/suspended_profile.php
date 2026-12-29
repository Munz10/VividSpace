<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Suspended - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>

    <div class="text-center mt-5">
        <p><strong>@<?= esc($user['username']); ?></strong> is suspended. Only admins see this page.</p>
        <?php $this->load->view('partials/suspend_form', ['user' => $user, 'is_suspended' => true]); ?>
        <p class="mt-3"><a href="<?= site_url('suspension'); ?>">All suspended accounts</a></p>
    </div>
</div>
</body>
</html>
