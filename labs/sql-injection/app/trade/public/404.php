<?php
require_once __DIR__ . '/../lib/bootstrap.php';
http_response_code(404);
page_open('Not found');
?>
<h1>Page not found</h1>
<p class="msg error">The address you asked for does not exist on the portal.</p>
<p><a href="/">Return to the portal home page</a></p>
<?php page_close();
