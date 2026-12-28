<?php
// Door 3. The circle. Only pages of this site: it starts with a slash, and not with two,
// because //somewhere.else is another site.

return fn (string $next): bool => str_starts_with($next, '/') && !str_starts_with($next, '//');
