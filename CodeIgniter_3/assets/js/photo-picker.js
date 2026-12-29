/**
 * Show a chosen photo, or a message if it is over the input's data-max-mb.
 * Returns true if the photo can be used.
 */
function showChosenPhoto(input, previewId, errorId) {
    var file = input.files && input.files[0];
    var error = document.getElementById(errorId);
    error.textContent = '';
    if (!file) return false;

    if (file.size > input.dataset.maxMb * 1024 * 1024) {
        error.textContent = 'This photo is over ' + input.dataset.maxMb + ' MB. Please choose a smaller one.';
        input.value = '';
        return false;
    }

    var reader = new FileReader();
    reader.onload = function(event) {
        var preview = document.getElementById(previewId);
        preview.src = event.target.result;
        preview.style.display = 'block';
    };
    reader.readAsDataURL(file);
    return true;
}
