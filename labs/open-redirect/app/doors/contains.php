<?php
// Door 4. The bar. The address has to mention this site.

return fn (string $next): bool => str_contains($next, APP_HOST);
