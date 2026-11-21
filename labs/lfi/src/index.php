<?php require __DIR__.'/lib.php';
lab_header('File Inclusion labs', 'Eight intentionally vulnerable PHP endpoints. Each one isolates a single technique and hides a flag — dump all eight. Loopback only.');
$labs = [
  ['nullbyte',  'Path traversal · null byte',  'Fixed suffix appended. Cut it off (legacy %00) to escape.'],
  ['absolute',  'Path traversal · absolute',   'Traversal is blocked — go straight to an absolute path.'],
  ['double',    'Path traversal · double encode', 'Literal ../ is filtered. Encode it twice.'],
  ['nested',    'Path traversal · nested ....//', 'The filter strips ../ once, non-recursively.'],
  ['wrapper',   'Wrapper · php://filter',      'The sink executes PHP. Read config source as base64.'],
  ['readlog',   'LFI · read the access log',   'A secret leaked into the Apache log. Read it.'],
  ['logpoison', 'LFI → RCE · log poisoning',   'Poison the access log, then include it. No wrappers.'],
  ['rfi',       'RFI / wrapper → RCE',         'allow_url_include is On. Feed your own code in.'],
];
foreach ($labs as [$slug,$title,$desc]) {
  echo "<a class='card' href='/$slug/'><h3>".htmlspecialchars($title)."<span class='tag'>/$slug</span></h3>";
  echo "<div class='muted'>".htmlspecialchars($desc)."</div></a>";
}
echo "<p class='hint'>Flags look like <code>FLAG{...}</code>. Intended solutions live in <code>SOLUTIONS.md</code> — try first.</p>";
lab_footer();
