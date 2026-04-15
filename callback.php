<?php
require_once __DIR__ . '/koneksi.php';

$json = file_get_contents('php://input');
$callback = json_decode($json, true);
if (!is_array($callback)) {
    http_response_code(400);
    exit('Invalid callback');
}

$merchantRef = $callback['order_id'] ?? '';
$status = strtolower((string)($callback['transaction_status'] ?? ''));
$fraudStatus = strtolower((string)($callback['fraud_status'] ?? ''));
$transactionId = $callback['transaction_id'] ?? '';

$rawGrossAmount = (string)($callback['gross_amount'] ?? '');
$grossAmount = strpos($rawGrossAmount, '.') !== false ? $rawGrossAmount : $rawGrossAmount . '.00';
$statusCode = (string)($callback['status_code'] ?? '');
$expectedSignature = hash('sha512', $merchantRef . $statusCode . $grossAmount . MIDTRANS_SERVER_KEY);
$signature = (string)($callback['signature_key'] ?? '');

if (!hash_equals($expectedSignature, $signature)) {
    http_response_code(403);
    exit('Invalid signature');
}

if ($merchantRef === '') {
    http_response_code(422);
    exit('Missing merchant ref');
}

$trx = dbFetchOne($conn, "SELECT t.*, p.kode_digiflazz FROM transaksi t JOIN produk p ON t.produk_id=p.id WHERE t.ref_id='" . $conn->real_escape_string($merchantRef) . "' LIMIT 1");
if (!$trx) {
    http_response_code(404);
    exit('Transaction not found');
}

if (($status === 'settlement' || ($status === 'capture' && $fraudStatus === 'accept')) && $trx['status_bayar'] !== STATUS_BAYAR_PAID) {
    $conn->query("UPDATE transaksi SET status_bayar='" . STATUS_BAYAR_PAID . "', status_order='" . STATUS_ORDER_PROCESSING . "', ref_tripay='" . $conn->real_escape_string($transactionId) . "', updated_at=NOW() WHERE id=" . (int)$trx['id']);
    $trx['id'] = (int)$trx['id'];
    processDigiflazzOrder($conn, $trx);
} elseif ($status === 'pending') {
    $conn->query("UPDATE transaksi SET status_bayar='" . STATUS_BAYAR_UNPAID . "', updated_at=NOW() WHERE id=" . (int)$trx['id']);
} elseif (in_array($status, ['expire', 'cancel', 'deny'], true)) {
    $conn->query("UPDATE transaksi SET status_bayar='" . STATUS_BAYAR_FAILED . "', status_order='" . STATUS_ORDER_FAILED . "', updated_at=NOW() WHERE id=" . (int)$trx['id']);
}

http_response_code(200);
echo 'OK';
?>
