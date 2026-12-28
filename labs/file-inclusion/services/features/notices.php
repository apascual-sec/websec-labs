<?php
// Partner noticeboards. Each partner club keeps its notices on its own site, and this page
// shows them here. Only web addresses are accepted. This section may open its own folder,
// nothing else.
$from = $_GET['from'] ?? cfg('app_url') . '/assets/partner-notices.html';

section_head('notices', 'Notices from the clubs across the pass, read from their own sites.');
picks('notices', 'from', [cfg('app_url') . '/assets/partner-notices.html' => 'Glenmorrow Ramblers'], $from);

if (!preg_match('#^https?://#i', $from)) {
    refuse('A noticeboard is a web address: it starts with http:// or https://');
} else {
    ini_set('open_basedir', '/srv/cairn/notices');
    echo '<article class="doc">';
    include $from;
    echo '</article>';
}
