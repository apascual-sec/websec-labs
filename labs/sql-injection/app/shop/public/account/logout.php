<?php
require __DIR__ . '/../../lib/bootstrap.php';
boot(false);
unset($_SESSION['customer']);
redirect('/');
