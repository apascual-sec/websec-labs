<?php
require __DIR__ . '/../../lib/bootstrap.php';
boot(false);
unset($_SESSION['staff']);
redirect('/staff/login');
