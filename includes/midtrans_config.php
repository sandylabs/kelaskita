<?php
// kelaskita/includes/midtrans_config.php
require_once __DIR__ . '/../vendor/autoload.php';

// Atur server key dan client key Anda di sini
\Midtrans\Config::$isProduction = false;
\Midtrans\Config::$serverKey = 'YOUR_SERVER_KEY';
\Midtrans\Config::$clientKey = 'YOUR_CLIENT_KEY';

\Midtrans\Config::$isSanitized = true;
\Midtrans\Config::$is3ds = true;
?>