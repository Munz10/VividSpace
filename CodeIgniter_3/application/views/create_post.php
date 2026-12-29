<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Post - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= asset_url('css/app.css'); ?>">
    <style>
        #image-preview {
            display: none;
            width: 50%;
            height: 500px;
            margin-top: 1rem;
            object-fit: contain;
        }
        @media (max-width: 575.98px) {
            #image-preview { width: 100%; height: 300px; }
        }
    </style>
</head>
<body>
<div class="container app-container">
    <?php $this->load->view('partials/header'); ?>
    <div class="form-container">
        <h1>Create a post</h1>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php elseif ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')); ?></div>
        <?php endif; ?>
        <form action="<?= site_url('profile/save_post'); ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="form-group">
                <label for="postImage" class="btn btn-outline-secondary mb-0">Choose file</label>
                <input type="file" id="postImage" name="post_image" accept="image/jpeg,image/png,image/gif" hidden data-max-mb="<?= Photo::MAX_MB; ?>" onchange="choosePhoto(this);">
                <span id="file-chosen">No file chosen</span>
                <small class="form-text text-muted">JPG, PNG or GIF, up to <?= Photo::MAX_MB; ?> MB. Location data is removed.</small>
                <div id="photo-error" class="text-danger"></div>
            </div>
            <div class="form-group">
                <img id="image-preview" src="#" alt="Image preview" />
            </div>
            <div class="form-group">
                <label for="caption">Caption</label>
                <input type="text" class="form-control" id="caption" name="caption">
            </div>
            <div class="form-group">
                <label for="hashtags">Hashtags</label>
                <input type="text" class="form-control" id="hashtags" name="hashtags" placeholder="#nature #travel">
            </div>
            <button type="submit" class="btn btn-primary">Post</button>
        </form>
    </div>
</div>
<script src="<?= asset_url('js/photo-picker.js'); ?>"></script>
<script>
    function choosePhoto(input) {
        var chosen = showChosenPhoto(input, 'image-preview', 'photo-error');
        document.getElementById('file-chosen').textContent = chosen ? input.files[0].name : 'No file chosen';
        if (!chosen) document.getElementById('image-preview').style.display = 'none';
    }
</script>
</body>
</html>
