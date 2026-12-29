<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Change Password - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
</head>
<body>
    <div class="container app-container">
        <?php $this->load->view('partials/header'); ?>
        <div class="form-container">
        <h1>Change password</h1>
        <form action="<?= site_url('profile/reset_password'); ?>" method="post">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">

            <?php if ($this->session->flashdata('error')): ?>
                <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')); ?></div>
            <?php endif; ?>
            <?php if ($this->session->flashdata('success')): ?>
                <div class="alert alert-success"><?= htmlspecialchars($this->session->flashdata('success')); ?></div>
            <?php endif; ?>

            <div class="form-group">
                <label for="old_password">Current Password</label>
                <input type="password" class="form-control" id="old_password" name="old_password" required>
            </div>
            <div class="form-group">
                <label for="new_password">New Password</label>
                <input type="password" class="form-control" id="new_password" name="new_password" minlength="8" required>
                <small class="text-muted">At least 8 characters. Must be different from your current password.</small>
            </div>
            <div class="form-group">
                <label for="confirm_new_password">Confirm New Password</label>
                <input type="password" class="form-control" id="confirm_new_password" name="confirm_new_password" minlength="8" required>
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="<?= site_url('profile/edit'); ?>" class="btn btn-outline-secondary">Cancel</a>
        </form>
        </div>
    </div>
</body>
</html>
