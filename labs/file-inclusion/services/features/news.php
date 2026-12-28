<?php
// Newsletter. Every issue is a small PHP template: the name comes in the address and ".php"
// is added to it.
$issue = $_GET['issue'] ?? 'issues/winter';

section_head('news', 'The club newsletter, issue by issue.');
picks('news', 'issue', ['issues/winter' => 'Winter', 'issues/autumn' => 'Autumn', 'issues/summer' => 'Summer'], $issue);

echo '<article class="doc">';
include $issue . '.php';
echo '</article>';
