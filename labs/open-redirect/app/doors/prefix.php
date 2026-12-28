<?php
// Door 5. The box office. The address has to start with this site's own address.

return fn (string $next): bool => str_starts_with($next, 'http://' . APP_HOST);
