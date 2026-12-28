/**
 * CSRF-Protected AJAX Helper for VividSpace
 * 
 * This file provides helper functions to make AJAX requests with CSRF protection.
 * CodeIgniter's CSRF tokens are automatically validated on the server side.
 */

// Get CSRF token from cookie
function getCsrfToken() {
    const name = 'csrf_cookie_name=';
    const decodedCookie = decodeURIComponent(document.cookie);
    const cookieArray = decodedCookie.split(';');
    
    for(let i = 0; i < cookieArray.length; i++) {
        let cookie = cookieArray[i].trim();
        if (cookie.indexOf(name) == 0) {
            return cookie.substring(name.length, cookie.length);
        }
    }
    return '';
}

// Make a CSRF-protected POST request
function csrfPost(url, data, successCallback, errorCallback) {
    // Add CSRF token to data
    data.csrf_test_name = getCsrfToken();
    
    fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: new URLSearchParams(data),
        credentials: 'same-origin'
    })
    .then(response => response.json())
    .then(data => {
        // Update CSRF token if provided in response
        if (data.csrf_token) {
            updateCsrfCookie(data.csrf_token);
        }
        
        if (successCallback) {
            successCallback(data);
        }
    })
    .catch(error => {
        console.error('AJAX Error:', error);
        if (errorCallback) {
            errorCallback(error);
        }
    });
}

// Update CSRF cookie with new token
function updateCsrfCookie(token) {
    document.cookie = `csrf_cookie_name=${token}; path=/; SameSite=Strict`;
}

// Every AJAX POST changes the token, which leaves the hidden field in ordinary
// forms out of date. Refresh it from the cookie just before a form is sent.
document.addEventListener('submit', function(event) {
    const field = event.target.querySelector('input[name="csrf_test_name"]');
    const token = getCsrfToken();
    if (field && token) {
        field.value = token;
    }
}, true);

// jQuery compatible version (if using jQuery)
if (typeof jQuery !== 'undefined') {
    jQuery.ajaxSetup({
        data: {
            csrf_test_name: getCsrfToken()
        },
        beforeSend: function(xhr) {
            xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        }
    });
    
    // Update CSRF token after each AJAX request
    jQuery(document).ajaxComplete(function(event, xhr, settings) {
        try {
            const response = JSON.parse(xhr.responseText);
            if (response.csrf_token) {
                updateCsrfCookie(response.csrf_token);
                jQuery.ajaxSetup({
                    data: {
                        csrf_test_name: response.csrf_token
                    }
                });
            }
        } catch(e) {
            // Not a JSON response, ignore
        }
    });
}
