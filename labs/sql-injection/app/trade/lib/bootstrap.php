<?php
// Thockwell Trade: reseller portal. Shared plumbing.
declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_OFF);

const EXPORT_DIR = __DIR__ . '/../public/exports';

function config(): array
{
    static $config = null;
    return $config ??= require '/etc/thockwell/config.php';
}

function db(): mysqli
{
    static $link = null;
    if ($link === null) {
        $link = @new mysqli('localhost', 'trade_app', config()['trade_app'], 'trade', 0, '/run/mysqld/mysqld.sock');
        if ($link->connect_errno) {
            fail(503);
        }
        $link->query('SET NAMES utf8mb4 COLLATE utf8mb4_general_ci');
    }
    return $link;
}

function h(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function categories(): array
{
    return db()->query('SELECT id, name FROM categories ORDER BY id')->fetch_all(MYSQLI_ASSOC);
}

function page_open(string $title): void
{
    ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title) ?> - Thockwell Trade</title>
<link rel="stylesheet" href="/assets/trade.css">
</head>
<body>
<div id="header">
  <div class="inner">
    <a id="brand" href="/">Thockwell <span>Trade</span></a>
    <ul id="nav">
      <li><a href="/">Home</a></li>
      <li><a href="/pricelist?cat=1">Price lists</a></li>
      <li><a href="/terms">Terms of trade</a></li>
      <li><a href="<?= h(config()['shop_url']) ?>/">Retail shop</a></li>
    </ul>
  </div>
</div>
<div id="content" class="inner">
<?php
}

function page_close(): void
{
    ?>
</div>
<div id="footer" class="inner">
  Thockwell Supply Co. reseller portal, version 2.3.1. Prices exclude VAT. For account questions write to trade@thockwell.test.<br>
  Fictional company, used for security training.
</div>
</body>
</html>
<?php
}

function fail(int $status = 500): never
{
    http_response_code($status);
    page_open('Error');
    echo '<h1>The portal could not complete your request</h1>'
       . '<p class="msg error">An internal error occurred while preparing this page. The problem has been logged.</p>'
       . '<p><a href="/">Return to the portal home page</a></p>';
    page_close();
    exit;
}
