<?php $this->load->view('partials/auth_top', ['title' => 'Forgot your password?']); ?>
        <p>Enter your email address and we will send you a link to choose a new password.</p>
        <?= form_open('password/forgot'); ?>
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" class="form-control" name="email" id="email" maxlength="100" autocomplete="email" required autofocus>
            </div>
            <button type="submit" class="btn btn-primary btn-block">Send link</button>
        <?= form_close(); ?>
        <p class="text-center mt-3 mb-0"><a href="<?= site_url('login'); ?>">Back to login</a></p>
<?php $this->load->view('partials/auth_bottom'); ?>
