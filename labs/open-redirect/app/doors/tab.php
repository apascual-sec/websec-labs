<?php
// Door 6. The gallery. Only pages of this site: it starts with a slash, and there is no
// double slash and no backslash anywhere in it.

return fn (string $next): bool => str_starts_with($next, '/') && !str_contains($next, '//') && !str_contains($next, '\\');
