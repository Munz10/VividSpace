/**
 * Like, bookmark, comment and pop-up code for every page that shows posts.
 * Load it with the partials/post_scripts view, which also sets VividSpace.
 */

function openPostModal(postId) {
    var $body = $('#modal-post-body');
    $body.html('<div class="text-center py-4">Loading…</div>');
    $('#post-modal').modal('show');

    csrfPost(VividSpace.siteUrl + 'post/modal_content/' + postId, {}, function(response) {
        if (response.status === 'success') {
            $body.html(response.html);
        } else {
            $body.html('<p class="text-danger">Could not load post.</p>');
        }
    }, function() {
        $body.html('<p class="text-danger">Request failed. Please try again.</p>');
    });
}

function toggleLike(postId) {
    var $button = $('#like-btn-' + postId);
    var $error = $('#like-error-' + postId);
    if ($button.hasClass('loading')) return;
    $button.addClass('loading');
    $error.text('');

    csrfPost(VividSpace.siteUrl + 'post/toggle_like', { post_id: postId }, function(response) {
        $button.removeClass('loading');
        if (response.status !== 'success') {
            $error.text('Could not update like.');
            return;
        }
        $('#like-count-' + postId).text(response.likes_count);
        $button.toggleClass('liked', !!response.is_liked);
    }, function() {
        $button.removeClass('loading');
        $error.text('Request failed. Please try again.');
    });
}

function toggleBookmark(postId) {
    var $button = $('#bm-btn-' + postId);
    var $error = $('#like-error-' + postId); // the message line under the buttons
    if ($button.hasClass('loading')) return;
    $button.addClass('loading');
    $error.text('');

    csrfPost(VividSpace.siteUrl + 'post/toggle_bookmark', { post_id: postId }, function(response) {
        $button.removeClass('loading');
        if (response.status !== 'success') {
            $error.text('Could not save post.');
            return;
        }
        $button.toggleClass('saved', !!response.is_saved);
    }, function() {
        $button.removeClass('loading');
        $error.text('Request failed. Please try again.');
    });
}

function addComment(postId) {
    var $input = $('#comment-content-' + postId);
    var $submit = $('#comment-submit-' + postId);
    var $error = $('#comment-error-' + postId);
    var content = $input.val().trim();
    if (!content) return;
    $submit.prop('disabled', true).text('Posting…');
    $error.text('');

    csrfPost(VividSpace.siteUrl + 'post/add_comment', { post_id: postId, content: content }, function(response) {
        $submit.prop('disabled', false).text('Post');
        if (response.status !== 'success') {
            $error.text('Could not post comment.');
            return;
        }
        // text() and createTextNode() keep any HTML in the comment harmless.
        $('<div class="comment-item"></div>')
            .append($('<strong></strong>').text('@' + VividSpace.username + ' '))
            .append(document.createTextNode(content))
            .appendTo('#comments-container-' + postId);
        $input.val('');

        var $count = $('#comment-count-' + postId);
        $count.text((parseInt($count.text(), 10) || 0) + 1);
    }, function() {
        $submit.prop('disabled', false).text('Post');
        $error.text('Request failed. Please try again.');
    });
}
