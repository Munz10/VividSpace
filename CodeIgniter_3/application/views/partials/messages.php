<?php /** The success or error message left by the previous page. */ ?>
<?php foreach (['success' => 'success', 'error' => 'danger'] as $kind => $style): ?>
    <?php if ($this->session->flashdata($kind)): ?>
        <div class="alert alert-<?= $style; ?>"><?= esc($this->session->flashdata($kind)); ?></div>
    <?php endif; ?>
<?php endforeach; ?>
