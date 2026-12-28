# CSRF Protection Implementation Guide

## What Was Fixed

CSRF (Cross-Site Request Forgery) protection has been enabled to prevent malicious websites from performing unauthorized actions on behalf of logged-in users.

## Changes Made

### 1. Configuration Update
- **File**: `application/config/config.php`
- **Change**: Enabled CSRF protection
```php
$config['csrf_protection'] = TRUE; // Changed from FALSE
```

### 2. Controller Updates

#### Post Controller (`application/controllers/Post.php`)
- Added CSRF token validation (automatic)
- Added input validation
- Return new CSRF token in response
- Improved error handling

#### Follow Controller (`application/controllers/Follow.php`)
- Added CSRF token validation (automatic)
- Added self-follow prevention
- Return new CSRF token in response
- Fixed broken code

### 3. JavaScript Helper
- **File**: `assets/js/csrf-ajax.js`
- Provides helper functions for CSRF-protected AJAX requests
- Automatically handles token refresh

## How to Use in Your Views

### Step 1: Include the JavaScript Helper

Add this to your view files (e.g., profile.php, post_detail.php):

```html
<!-- Include CSRF AJAX Helper -->
<script src="<?= base_url('assets/js/csrf-ajax.js'); ?>"></script>
```

### Step 2: Use the Helper Functions

Call `csrfPost()` for any AJAX request. The token is added for you:

```html
<script>
csrfPost('<?= site_url('follow/do_follow'); ?>', { following_id: 2 }, function(response) {
    // response is the JSON from the controller
}, function() {
    // the request failed
});
</script>
```

Likes, bookmarks, comments and the post pop-up already have shared functions in
`assets/js/post-actions.js`. To use them on a page, load this after jQuery instead of `csrf-ajax.js`:

```php
<?php $this->load->view('partials/post_scripts'); ?>
```

### Step 3: For Regular Forms (Non-AJAX)

CodeIgniter automatically adds CSRF tokens to forms when you use `form_open()`:

```php
<?= form_open('profile/update'); ?>
    <!-- Form fields -->
    <input type="text" name="first_name" value="<?= $profile['first_name']; ?>">
    <button type="submit">Update Profile</button>
<?= form_close(); ?>
```

## Important Notes

1. **Automatic Validation**: CodeIgniter automatically validates CSRF tokens on POST requests when CSRF protection is enabled.

2. **Token Refresh**: CSRF tokens regenerate on every request (configurable). The JavaScript helper automatically updates tokens in responses.

3. **Cookie Required**: CSRF protection uses cookies. Ensure users have cookies enabled.

4. **AJAX Errors**: If you get "The action you have requested is not allowed" errors:
   - Check that CSRF token is being sent
   - Verify the token name matches config (`csrf_test_name`)
   - Check browser console for JavaScript errors

5. **Testing**: When testing AJAX endpoints, include the CSRF token:
   ```javascript
   fetch('/post/toggle_like', {
       method: 'POST',
       headers: {
           'Content-Type': 'application/x-www-form-urlencoded'
       },
       body: 'post_id=123&csrf_test_name=' + getCsrfToken()
   });
   ```

## Security Benefits

✅ **Prevents**: Attackers from making unauthorized requests using victim's session
✅ **Protects**: Like, comment, follow, unfollow, post creation, profile updates
✅ **Validates**: Every POST request includes a valid, time-limited token
✅ **Regenerates**: Tokens refresh automatically, reducing attack window

## Troubleshooting

**Problem**: "The action you have requested is not allowed"
- **Solution**: Include CSRF token in your request

**Problem**: Token expired
- **Solution**: Tokens expire after 7200 seconds (2 hours). Refresh the page.

**Problem**: AJAX request fails
- **Solution**: Check browser console, verify token is being sent, check controller returns new token

## Next Steps

Update your existing view files to:
1. Include the CSRF AJAX helper script
2. Replace direct AJAX calls with the helper functions
3. Test all interactive features (like, comment, follow)

