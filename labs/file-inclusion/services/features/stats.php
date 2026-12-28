<?php
// Visitor statistics. The reports are written every night from the web server's log and
// kept in reports/. This section may open its own folder and the log folder, nothing else.
$report = $_GET['report'] ?? 'weekly.txt';

section_head('stats', 'Who reads this site. Counted every night from the web server\'s log, <code>/var/log/cairn/access.log</code>.');
picks('stats', 'report', ['weekly.txt' => 'This week', 'browsers.txt' => 'Browsers', 'pages.txt' => 'Most read'], $report);

ini_set('open_basedir', '/srv/cairn/stats:/var/log/cairn');
echo '<pre class="doc">';
include 'reports/' . $report;
echo '</pre>';
