<?php
/**
 * Scripts for pages that show posts: likes, bookmarks, comments, post pop-up.
 * Load after jQuery (and Bootstrap, if the page has the pop-up).
 */
$settings = [
    'siteUrl'  => rtrim(site_url(), '/') . '/',
    'username' => (string) $this->session->userdata('username'),
];
?>
<script>var VividSpace = <?= json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?= base_url('assets/js/csrf-ajax.js'); ?>"></script>
<script src="<?= base_url('assets/js/post-actions.js'); ?>"></script>
