<?php
/**
 * Scripts for pages that show posts: likes, bookmarks, comments, post pop-up.
 * Load after jQuery (and Bootstrap, if the page has the pop-up).
 */
$settings = ['siteUrl' => rtrim(site_url(), '/') . '/', 'loggedIn' => (bool) $this->session->userdata('logged_in')];
?>
<script>var VividSpace = <?= json_encode($settings, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;</script>
<script src="<?= asset_url('js/csrf-ajax.js'); ?>"></script>
<script src="<?= asset_url('js/post-actions.js'); ?>"></script>
