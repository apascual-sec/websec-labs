<?php
// Door 7. The stage door. No more looking at the text: the address is taken apart with
// parse_url(), and its host and its port have to be this site's.

return fn (string $next): bool => parse_url($next, PHP_URL_HOST) . ':' . parse_url($next, PHP_URL_PORT) === APP_HOST;
