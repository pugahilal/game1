<?php
date_default_timezone_set('Asia/Jakarta');

define('SITE_NAME', 'Topup Game Store');
define('SITE_URL', 'http://localhost/game');

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'db_topup_game');

define('MIDTRANS_SERVER_KEY', 'SB-Mid-server-Ap0LLhxjYDSJ6rto3qaLSkkB');
define('MIDTRANS_CLIENT_KEY', 'SB-Mid-client-z1mqKCA5OYCIB1Ij');
define('MIDTRANS_MODE', 'sandbox'); // sandbox | production

define('DIGIFLAZZ_USERNAME', 'cupexug9k1lD');
define('DIGIFLAZZ_API_KEY', 'dev-6e44b200-6405-11f0-af5a-899c4c4a19c5');
define('DIGIFLAZZ_MODE', 'development');

define('ADMIN_DEFAULT_USERNAME', 'admin');
define('ADMIN_DEFAULT_PASSWORD', 'admin123');

define('STATUS_BAYAR_UNPAID', 'UNPAID');
define('STATUS_BAYAR_PAID', 'PAID');
define('STATUS_BAYAR_FAILED', 'FAILED');
define('STATUS_BAYAR_EXPIRED', 'EXPIRED');

define('STATUS_ORDER_PENDING', 'PENDING');
define('STATUS_ORDER_PROCESSING', 'PROCESSING');
define('STATUS_ORDER_SUCCESS', 'SUCCESS');
define('STATUS_ORDER_FAILED', 'FAILED');
?>
