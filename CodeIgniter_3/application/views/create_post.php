<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Create Post - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
    <style>
        .container {
            justify-content: center;
            align-items: center;
            height: 100vh;
            padding: 1rem;
        }
        .form-container {
            max-width: 600px;
            margin: auto;
            padding: 2rem;
            background-color: #fff;
            border-radius: 0.5rem;
            box-shadow: 0 0.125rem 0.25rem rgba(0, 0, 0, 0.1);
        }
        .custom-file-upload {
            border: 1px solid #ccc;
            display: inline-block;
            padding: 6px 12px;
            cursor: pointer;
        }
        #image-preview {
            display: none;
            width: 50%;
            height: 500px;
            margin-top: 1rem;
            object-fit: contain;
        }
        @media (max-width: 575.98px) {
            .form-container { padding: 1rem; }
            #image-preview { width: 100%; height: 300px; }
        }
    </style>
</head>
<body>
<div class="container">
    <?php $this->load->view('partials/header'); ?>
    <div class="form-container my-4">
        <h4> Create new post </h4>
        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error); ?></div>
        <?php elseif ($this->session->flashdata('error')): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($this->session->flashdata('error')); ?></div>
        <?php endif; ?>
        <form action="<?= site_url('profile/save_post'); ?>" method="post" enctype="multipart/form-data">
            <input type="hidden" name="<?= $this->security->get_csrf_token_name(); ?>" value="<?= $this->security->get_csrf_hash(); ?>">
            <div class="form-group">
                <label for="postImage" class="custom-file-upload">Choose file</label>
                <input type="file" id="postImage" name="post_image" accept="image/jpeg,image/png,image/gif" hidden data-max-mb="<?= Photo::MAX_MB; ?>" onchange="choosePhoto(this);">
                <span id="file-chosen">No file chosen</span>
                <small class="form-text text-muted">JPG, PNG or GIF, up to <?= Photo::MAX_MB; ?> MB. Location data is removed.</small>
                <div id="photo-error" class="text-danger"></div>
            </div>
            <div class="form-group">
                <img id="image-preview" src="#" alt="Image preview" />
            </div>
            <div class="form-group">
                <input type="text" class="form-control" id="caption" name="caption" placeholder="Add a caption">
            </div>
            <div class="form-group">
                <input type="text" class="form-control" id="hashtags" name="hashtags" placeholder="Add hashtags">
            </div>
            <button type="submit" class="btn btn-primary">Post</button>
        </form>
    </div>
</div>
<script src="<?= base_url('assets/js/photo-picker.js'); ?>"></script>
<script>
    function choosePhoto(input) {
        var chosen = showChosenPhoto(input, 'image-preview', 'photo-error');
        document.getElementById('file-chosen').textContent = chosen ? input.files[0].name : 'No file chosen';
        if (!chosen) document.getElementById('image-preview').style.display = 'none';
    }
</script>
</body>
</html>
