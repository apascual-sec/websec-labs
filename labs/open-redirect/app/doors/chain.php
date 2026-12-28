<?php
// Door 8. The royal box. Only pages of this site, and this time the check is right: a slash
// followed by a letter. Nothing that starts like that is another site.

return fn (string $next): bool => preg_match('#\A/[a-z]#', $next) === 1;
