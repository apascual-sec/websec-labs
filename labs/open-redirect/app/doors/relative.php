<?php
// Door 2. The stalls. Only pages of this site: the address has to start with a slash.

return fn (string $next): bool => str_starts_with($next, '/');
