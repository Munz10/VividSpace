<?php $this->load->view('partials/auth_top', ['title' => 'Confirm your email']); ?>
        <?php foreach (['success', 'error'] as $kind): ?>
            <?php if ($this->session->flashdata($kind)): ?>
                <div class="alert alert-<?= $kind === 'error' ? 'danger' : 'success'; ?>"><?= esc($this->session->flashdata($kind)); ?></div>
            <?php endif; ?>
        <?php endforeach; ?>
        <p>To post and comment, open the link we sent to <strong><?= esc($email); ?></strong>. No email? Check your spam folder, or get a new one.</p>
        <?= form_open('verify/resend'); ?>
            <button type="submit" class="btn btn-primary btn-block">Send a new link</button>
        <?= form_close(); ?>
        <p class="text-center mt-3 mb-0">
            <a href="<?= site_url('profile/edit'); ?>">Wrong address?</a> &middot;
            <a href="<?= site_url('profile/feed'); ?>">Back to VividSpace</a>
        </p>
<?php $this->load->view('partials/auth_bottom'); ?>
