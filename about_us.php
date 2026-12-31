<?php
$aboutContent = $_settings->info('about_us_content');
if (!$aboutContent && is_file(base_app . 'about_us.html')) {
    $aboutContent = file_get_contents(base_app . 'about_us.html');
}
?>
<h3 class="text-center">About Us</h3>
<hr>
<div>
    <?= sanitize_rich_html((string)$aboutContent) ?>
</div>
