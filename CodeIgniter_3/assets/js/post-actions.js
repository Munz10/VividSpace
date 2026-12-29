/**
 * Like, bookmark, comment and pop-up code for every page that shows posts.
 * Load it with the partials/post_scripts view, which also sets VividSpace.
 */

// Liking, saving and commenting need an account, so send visitors to log in.
function needsLogin() {
    if (VividSpace.loggedIn) return false;
    window.location.href = VividSpace.siteUrl + 'login';
    return true;
}

// Post cards work with the keyboard too.
document.addEventListener('keydown', function(event) {
    if (event.target.getAttribute('role') === 'button' && (event.key === 'Enter' || event.key === ' ')) {
        event.preventDefault();
        event.target.click();
    }
});

function openPostModal(postId) {
    if (!VividSpace.loggedIn) {
        window.location.href = VividSpace.siteUrl + 'post/detail/' + postId;
        return;
    }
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
    if (needsLogin()) return;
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
    if (needsLogin()) return;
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
    if (needsLogin()) return;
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
            $error.text(response.message || 'Could not post comment.');
            return;
        }
        $('#comments-container-' + postId).append(response.html);
        $input.val('');
        changeCommentCount(postId, 1);
    }, function() {
        $submit.prop('disabled', false).text('Post');
        $error.text('Request failed. Please try again.');
    });
}

function deleteComment(commentId, postId) {
    if (!confirm('Delete this comment?')) return;
    var $comment = $('#comment-' + commentId);
    var $button = $comment.find('.comment-delete').prop('disabled', true);
    var $error = $('#like-error-' + postId); // the message line above the comments
    $error.text('');

    csrfPost(VividSpace.siteUrl + 'post/delete_comment', { comment_id: commentId }, function(response) {
        if (response.status !== 'success') {
            $button.prop('disabled', false);
            $error.text('Could not delete comment.');
            return;
        }
        $comment.remove();
        changeCommentCount(postId, -1);
    }, function() {
        $button.prop('disabled', false);
        $error.text('Request failed. Please try again.');
    });
}

// Only the single post page shows a comment count next to the buttons.
function changeCommentCount(postId, change) {
    var $count = $('#comment-count-' + postId);
    $count.text(Math.max(0, (parseInt($count.text(), 10) || 0) + change));
}
