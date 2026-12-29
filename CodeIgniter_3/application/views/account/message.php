<?php /** Expects $title and $text; $link is an optional [path, label]. */ ?>
<?php $this->load->view('partials/auth_top', ['title' => $title]); ?>
        <p><?= esc($text); ?></p>
        <?php $link = $link ?? ['login', 'Back to login']; ?>
        <a href="<?= site_url($link[0]); ?>" class="btn btn-primary btn-block"><?= esc($link[1]); ?></a>
<?php $this->load->view('partials/auth_bottom'); ?>
