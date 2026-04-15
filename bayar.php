<?php
require_once __DIR__ . '/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . SITE_URL . '/topup.php');
    exit;
}

$gameId = (int)($_POST['game_id'] ?? 0);
$produkId = (int)($_POST['produk_id'] ?? 0);
$userIdGame = trim($_POST['user_id_game'] ?? '');
$zoneIdGame = trim($_POST['zone_id_game'] ?? '');
$email = trim($_POST['email'] ?? '');
$noHp = trim($_POST['no_hp'] ?? '');

if ($gameId < 1 || $produkId < 1 || $userIdGame === '') {
    die('Input tidak valid.');
}

$produk = dbFetchOne($conn, "SELECT p.*, k.nama as nama_game FROM produk p JOIN kategori_game k ON p.kategori_id=k.id WHERE p.id=$produkId AND p.kategori_id=$gameId AND p.status=1 LIMIT 1");
if (!$produk) {
    die('Produk tidak ditemukan.');
}

$merchantRef = 'INV-' . date('YmdHis') . '-' . random_int(1000, 9999);
$amount = (int)$produk['harga_jual'];

$midtransPayload = [
    'transaction_details' => [
        'order_id' => $merchantRef,
        'gross_amount' => $amount
    ],
    'item_details' => [
        [
            'id' => (string)$produk['id'],
            'price' => $amount,
            'quantity' => 1,
            'name' => $produk['nama'],
        ]
    ],
    'customer_details' => [
        'first_name' => $userIdGame,
        'email' => $email !== '' ? $email : 'customer@example.com',
        'phone' => $noHp !== '' ? $noHp : '08123456789'
    ],
    'callbacks' => [
        'finish' => SITE_URL . '/detail.php?ref=' . urlencode($merchantRef)
    ]
];

$midtransResponse = createMidtransTransaction($midtransPayload);
if (!isset($midtransResponse['token']) || !isset($midtransResponse['redirect_url'])) {
    $msg = $midtransResponse['error_messages'][0] ?? ($midtransResponse['error'] ?? 'Gagal membuat transaksi Midtrans');
    die('Error pembayaran: ' . e($msg));
}

$stmt = $conn->prepare("INSERT INTO transaksi (
    ref_id, produk_id, user_id_game, zone_id_game, email, no_hp, nama_produk, harga_jual, total_bayar,
    metode_bayar, status_bayar, status_order, ref_tripay, payment_url, instruksi_bayar, created_at, updated_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(), NOW())");

$namaProduk = $produk['nama'];
$statusBayar = STATUS_BAYAR_UNPAID;
$statusOrder = STATUS_ORDER_PENDING;
$metodeBayar = 'MIDTRANS';
$refGateway = $midtransResponse['token'];
$paymentUrl = $midtransResponse['redirect_url'];
$instruksi = json_encode(['gateway' => 'midtrans']);

$stmt->bind_param(
    'sisssssiissssss',
    $merchantRef,
    $produkId,
    $userIdGame,
    $zoneIdGame,
    $email,
    $noHp,
    $namaProduk,
    $amount,
    $amount,
    $metodeBayar,
    $statusBayar,
    $statusOrder,
    $refGateway,
    $paymentUrl,
    $instruksi
);
$stmt->execute();
$stmt->close();

header('Location: ' . SITE_URL . '/detail.php?ref=' . urlencode($merchantRef));
exit;
?>
