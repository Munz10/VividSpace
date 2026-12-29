<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Feed - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
        .suggested-profile-icon {
            width: 64px; height: 64px;
            border-radius: 50%;
            object-fit: cover;
            background-color: #e9ecef;
        }
        .card { background: #f8f9fa; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); cursor: pointer; }
        .card-img-top { width: 100%; height: 280px; object-fit: cover; border-radius: 10px 10px 0 0; }
        #feed-sentinel { height: 1px; }
        #feed-loading { text-align: center; padding: 1rem; display: none; }
        .list-group-item { border: 1px solid #ddd; border-radius: 10px; background: #f8f9fa; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 50%; }
    </style>
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header', ['show_search' => true, 'show_create' => true]); ?>

    <h1 class="sr-only">Feed</h1>
    <div class="row mt-4" id="feed-posts">
    <?php if (!empty($posts)): ?>
        <?php $this->load->view('partials/feed_cards'); ?>
    <?php else: ?>
        <div class="col-12 mb-3">
            <h2 class="h4 text-center mb-4">Suggested Users to Follow</h2>
            <div class="d-flex flex-wrap justify-content-center">
                <?php foreach ($suggested_users as $user): ?>
                    <a href="<?= site_url('profile/view/' . $user['username']); ?>" class="list-group-item list-group-item-action m-2">
                        <div class="text-center">
                            <img src="<?= !empty($user['profile_image']) ? base_url(ltrim(htmlspecialchars($user['profile_image']), '/')) : base_url('Images/default_profile_pic.png'); ?>"
                                 alt="Profile" class="suggested-profile-icon mb-2">
                            <div><?= htmlspecialchars($user['username']); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
    </div>

    <?php if (!empty($posts)): ?>
        <div id="feed-sentinel"></div>
        <div id="feed-loading">Loading more posts…</div>
    <?php endif; ?>
</div>

<!-- Post detail modal -->
<div class="modal fade" id="post-modal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <div class="modal-header py-2">
                <h6 class="modal-title mb-0">Post</h6>
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span>&times;</span></button>
            </div>
            <div class="modal-body modal-post-wrap" id="modal-post-body">
                <div class="text-center py-4">Loading…</div>
            </div>
        </div>
    </div>
</div>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.bundle.min.js"></script>
<?php $this->load->view('partials/post_scripts'); ?>

<script>
    /* ---- Infinite scroll ---- */
    var feedPage = <?= (int) ($page ?? 1); ?>;
    var feedHasMore = <?= !empty($has_more) ? 'true' : 'false'; ?>;
    var feedLoading = false;
    var feedEndpoint = '<?= site_url('profile/feed_more'); ?>';

    if (feedHasMore) {
        var sentinel = document.getElementById('feed-sentinel');
        var observer = new IntersectionObserver(function(entries) {
            if (entries[0].isIntersecting && !feedLoading && feedHasMore) {
                feedLoading = true;
                document.getElementById('feed-loading').style.display = 'block';
                csrfPost(feedEndpoint + '/' + (feedPage + 1), {}, function(res) {
                    document.getElementById('feed-loading').style.display = 'none';
                    feedLoading = false;
                    if (res.status === 'success' && res.html) {
                        $('#feed-posts').append(res.html);
                        feedPage++;
                        feedHasMore = !!res.has_more;
                        if (!feedHasMore) observer.disconnect();
                    }
                }, function() {
                    document.getElementById('feed-loading').style.display = 'none';
                    feedLoading = false;
                });
            }
        }, { rootMargin: '200px' });
        observer.observe(sentinel);
    }

    /* ---- Header search dropdown ---- */
    $(document).ready(function() {
        var $input = $('#header-search-input');
        var $results = $('#header-search-results');
        $input.on('input', function() {
            var q = $(this).val().trim();
            if (!q) { $results.empty().hide(); return; }
            $.get('<?= site_url('search/dynamicResult'); ?>', { query: q }, function(res) {
                $results.empty().show();
                if (!res.results || !res.results.length) { $('<div class="search-result">No results found</div>').appendTo($results); return; }
                $.each(res.results, function(i, r) {
                    $('<div class="search-result"></div>').text(r.username).on('click', function() {
                        window.location.href = '<?= site_url('profile/view/'); ?>' + encodeURIComponent(r.username);
                    }).appendTo($results);
                });
            });
        });
        $(document).on('click', function(e) { if (!$(e.target).closest('.header-search').length) $results.empty().hide(); });
    });
</script>
</body>
</html>
