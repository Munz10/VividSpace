<?php $this->load->view('partials/auth_top', ['title' => 'Choose a new password']); ?>
        <p>For your account <strong>@<?= esc($username); ?></strong></p>
        <?php if ($error): ?>
            <div class="alert alert-danger"><?= esc($error); ?></div>
        <?php endif; ?>
        <?= form_open('password/reset/' . $token); ?>
            <div class="form-group">
                <label for="new_password">New password</label>
                <input type="password" class="form-control" name="new_password" id="new_password" minlength="8" autocomplete="new-password" required autofocus>
                <small class="form-text text-muted">At least 8 characters.</small>
            </div>
            <div class="form-group">
                <label for="confirm_password">Repeat password</label>
                <input type="password" class="form-control" name="confirm_password" id="confirm_password" minlength="8" autocomplete="new-password" required>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Save password</button>
        <?= form_close(); ?>
<?php $this->load->view('partials/auth_bottom'); ?>
