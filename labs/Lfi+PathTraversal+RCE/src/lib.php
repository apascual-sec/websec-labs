<?php
// Shared chrome for the LFI labs. Teaching code: intentionally minimal.
function lab_header(string $title, string $desc, string $tag = ''): void {
    $t = htmlspecialchars($title);
    $d = htmlspecialchars($desc);
    $g = $tag ? '<span class="warn">'.htmlspecialchars($tag).'</span>' : '';
    echo <<<HTML
<!doctype html><html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>$title · LFI labs</title><link rel="stylesheet" href="/style.css"></head><body>
<header class="top"><span class="brand">websec · <span>LFI</span></span>
<a href="/">&larr; labs</a><a href="/reference/">reference</a></header>
<div class="wrap"><h1>$title $g</h1><div class="sub">$d</div>
HTML;
}
function lab_footer(): void { echo "</div></body></html>"; }

// Renders the vulnerable sink + whatever it returned.
function show_sink(string $code, string $output): void {
    $c = htmlspecialchars($code);
    $o = htmlspecialchars($output);
    echo "<div class='panel vuln'><div class='muted' style='margin-bottom:8px'>Vulnerable sink</div>";
    echo "<pre>$c</pre></div>";
    echo "<div class='muted' style='margin:14px 0 6px'>Output</div><div class='out'>$o</div>";
}
