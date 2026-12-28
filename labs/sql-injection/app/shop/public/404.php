<?php
if (!function_exists('boot')) {
    require __DIR__ . '/../lib/bootstrap.php';
    require __DIR__ . '/../lib/layout.php';
    boot(false);
}
http_response_code(404);
page_open('Page not found');
?>
<section class="notice-page">
  <div class="big-key">404</div>
  <h1>That page is not on the shelf</h1>
  <p>The link may be old, or the product may have sold through. Search for it, or go back to the <a href="/">shop front</a>.</p>
</section>
<?php page_close();
