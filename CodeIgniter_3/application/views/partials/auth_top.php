<?php /** Start of a small account page. Expects $title. Close with partials/auth_bottom. */ ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title); ?> - VividSpace</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="<?= base_url('assets/css/app.css'); ?>">
</head>
<body class="auth-page">

<div class="auth-card">
    <div class="auth-brand">
        <img src="<?= base_url('Images/vividSpace_Intro.png'); ?>" alt="VividSpace" class="auth-logo">
    </div>
    <div class="auth-form-body">
        <h1 class="h4"><?= esc($title); ?></h1>
