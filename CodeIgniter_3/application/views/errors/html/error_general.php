<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$home = config_item('base_url');
?><!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= $heading; ?> - VividSpace</title>
<style>
body { background: #f4f0ff; color: #333; font: 16px/1.5 Arial, sans-serif; margin: 0; padding: 15vh 20px 0; text-align: center; }
h1 { font-size: 1.5rem; font-weight: 500; }
a { display: inline-block; margin-top: 1rem; padding: 8px 16px; border-radius: 4px; background: #7C3AED; color: #fff; text-decoration: none; }
</style>
</head>
<body>
<h1><?= $heading; ?></h1>
<?= $message; ?>
<a href="<?= htmlspecialchars($home); ?>">Go to VividSpace</a>
</body>
</html>
