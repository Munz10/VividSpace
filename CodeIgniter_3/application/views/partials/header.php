<?php
/**
 * Shared page header.
 *
 * Optional variables a controller / view can pass in via $this->load->view():
 *   $show_search   bool    Render the user search field (default false)
 *   $show_create   bool    Render the Create button (default false)
 *   $home_url      string  Override the Home link (default profile/feed)
 *   $actions       string  Raw HTML appended to the right side before the profile icon
 */

$show_search = isset($show_search) ? (bool) $show_search : false;
$show_create = isset($show_create) ? (bool) $show_create : false;
$logged_in   = (bool) $this->session->userdata('logged_in');
$home_url    = isset($home_url) && $home_url ? $home_url : ($logged_in ? site_url('profile/feed') : base_url());
$actions     = isset($actions) ? $actions : '';
$notif_unread_count = isset($notif_unread_count) ? (int) $notif_unread_count : 0;
?>
<div class="header-section">
    <div class="logo-and-home">
        <a href="<?= $home_url; ?>">
            <img src="<?= base_url('Images/vividSpace_Logo.png'); ?>" alt="VividSpace" class="logo-img">
        </a>
        <a href="<?= $home_url; ?>" class="btn btn-primary btn-icon ml-1" title="Home" aria-label="Home">
            <i class="bi bi-house-fill"></i>
        </a>
        <?php if ($show_create): ?>
            <a href="<?= site_url('profile/create_post'); ?>" class="btn btn-outline-primary btn-icon" title="Create Post" aria-label="Create Post">
                <i class="bi bi-plus-lg"></i>
            </a>
        <?php endif; ?>
    </div>

    <?php if ($show_search): ?>
        <div class="header-search">
            <form action="<?= site_url('search/result'); ?>" method="get" class="d-flex" autocomplete="off">
                <input type="search" id="header-search-input" class="form-control flex-grow-1" name="query" placeholder="Search people and posts" aria-label="Search people and posts" required>
                <button type="submit" class="btn btn-outline-secondary ml-2">Go</button>
            </form>
            <div id="header-search-results" class="header-search-results"></div>
        </div>
    <?php endif; ?>

    <div class="d-flex align-items-center" style="gap:12px;">
        <?= $actions ?>
        <?php if (!$logged_in): ?>
            <a href="<?= site_url('login'); ?>" class="btn btn-outline-primary btn-sm">Log in</a>
            <a href="<?= site_url('signup'); ?>" class="btn btn-primary btn-sm">Sign up</a>
        <?php else: ?>
        <?php if (isset($open_report_count)): ?>
            <a href="<?= site_url('report'); ?>" class="notif-bell" title="Reports to review">
                <i class="bi bi-flag<?= $open_report_count > 0 ? '-fill' : ''; ?>"></i>
                <?php if ($open_report_count > 0): ?>
                    <span class="badge"><?= $open_report_count > 99 ? '99+' : $open_report_count; ?></span>
                <?php endif; ?>
            </a>
        <?php endif; ?>
        <a href="<?= site_url('notifications'); ?>" class="notif-bell" title="Notifications">
            <i class="bi bi-bell<?= $notif_unread_count > 0 ? '-fill' : ''; ?>"></i>
            <?php if ($notif_unread_count > 0): ?>
                <span class="badge"><?= $notif_unread_count > 99 ? '99+' : $notif_unread_count; ?></span>
            <?php endif; ?>
        </a>
        <a href="<?= site_url('profile'); ?>" title="My profile">
            <img src="<?= base_url('Images/user_icon.jpg'); ?>" class="profile-icon" alt="Profile">
        </a>
        <?php endif; ?>
    </div>
</div>
<?php if (!empty($email_unverified)): ?>
    <div class="alert alert-warning">Please confirm your email address to post and comment. <a href="<?= site_url('verify'); ?>">Confirm it</a></div>
<?php endif; ?>
