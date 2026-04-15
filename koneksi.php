<?php
session_start();
require_once __DIR__ . '/config.php';

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
if ($conn->connect_error) {
    die('Koneksi database gagal: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function rupiah(int $nominal): string
{
    return 'Rp ' . number_format($nominal, 0, ',', '.');
}

function dbFetchAll(mysqli $conn, string $sql): array
{
    $result = $conn->query($sql);
    if (!$result) {
        return [];
    }

    $rows = [];
    while ($row = $result->fetch_assoc()) {
        $rows[] = $row;
    }
    return $rows;
}

function dbFetchOne(mysqli $conn, string $sql): ?array
{
    $result = $conn->query($sql);
    if (!$result || $result->num_rows === 0) {
        return null;
    }
    return $result->fetch_assoc();
}

function postJson(string $url, array $payload, array $headers = []): array
{
    $ch = curl_init($url);
    $defaultHeaders = ['Content-Type: application/json'];
    $allHeaders = array_merge($defaultHeaders, $headers);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => json_encode($payload),
        CURLOPT_HTTPHEADER => $allHeaders,
        CURLOPT_TIMEOUT => 30
    ]);

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($error) {
        return ['success' => false, 'error' => $error];
    }

    $decoded = json_decode($response, true);
    if (!is_array($decoded)) {
        return ['success' => false, 'error' => 'Response tidak valid', 'http_code' => $httpCode];
    }
    $decoded['http_code'] = $httpCode;
    return $decoded;
}

function getMidtransApiBase(): string
{
    return MIDTRANS_MODE === 'production' ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
}

function createMidtransTransaction(array $data): array
{
    $url = getMidtransApiBase() . '/snap/v1/transactions';
    $headers = ['Accept: application/json', 'Authorization: Basic ' . base64_encode(MIDTRANS_SERVER_KEY . ':')];
    return postJson($url, $data, $headers);
}

function requestDigiflazzTopup(string $buyerSkuCode, string $customerNo, string $refId): array
{
    $sign = md5(DIGIFLAZZ_USERNAME . DIGIFLAZZ_API_KEY . $refId);
    $payload = [
        'username' => DIGIFLAZZ_USERNAME,
        'buyer_sku_code' => $buyerSkuCode,
        'customer_no' => $customerNo,
        'ref_id' => $refId,
        'sign' => $sign,
        'testing' => DIGIFLAZZ_MODE === 'development'
    ];
    return postJson('https://api.digiflazz.com/v1/transaction', $payload);
}

function getPaymentMethods(): array
{
    return [
        ['code' => 'QRIS2', 'name' => 'QRIS'],
        ['code' => 'DANA', 'name' => 'DANA'],
        ['code' => 'OVO', 'name' => 'OVO'],
        ['code' => 'MYBCA', 'name' => 'BCA Virtual Account'],
        ['code' => 'BRIVA', 'name' => 'BRI Virtual Account'],
        ['code' => 'BNIVA', 'name' => 'BNI Virtual Account'],
        ['code' => 'MANDIRIVA', 'name' => 'Mandiri Virtual Account']
    ];
}

function ensureColumnExists(mysqli $conn, string $table, string $column, string $definition): void
{
    $tableEsc = $conn->real_escape_string($table);
    $columnEsc = $conn->real_escape_string($column);
    $check = $conn->query("SHOW COLUMNS FROM `$tableEsc` LIKE '$columnEsc'");
    if ($check && $check->num_rows > 0) {
        return;
    }
    $conn->query("ALTER TABLE `$tableEsc` ADD COLUMN `$columnEsc` $definition");
}

function ensureSchemaUpdates(mysqli $conn): void
{
    ensureColumnExists($conn, 'kategori_game', 'image_url', 'VARCHAR(255) NULL AFTER icon');
    ensureColumnExists($conn, 'produk', 'image_url', 'VARCHAR(255) NULL AFTER kode_digiflazz');
    ensureColumnExists($conn, 'setting_api', 'banner_title', 'VARCHAR(150) NULL AFTER digiflazz_api_key');
    ensureColumnExists($conn, 'setting_api', 'banner_subtitle', 'VARCHAR(255) NULL AFTER banner_title');
    ensureColumnExists($conn, 'setting_api', 'banner_image_url', 'VARCHAR(255) NULL AFTER banner_subtitle');
    ensureColumnExists($conn, 'setting_api', 'banner_link', 'VARCHAR(255) NULL AFTER banner_image_url');
    ensureColumnExists($conn, 'setting_api', 'midtrans_server_key', 'TEXT NULL AFTER banner_link');
    ensureColumnExists($conn, 'setting_api', 'midtrans_client_key', 'TEXT NULL AFTER midtrans_server_key');
    ensureColumnExists($conn, 'setting_api', 'midtrans_mode', "VARCHAR(20) NULL AFTER midtrans_client_key");
}

function processDigiflazzOrder(mysqli $conn, array $trx): void
{
    $customerNo = $trx['user_id_game'];
    if (!empty($trx['zone_id_game'])) {
        $customerNo .= $trx['zone_id_game'];
    }

    $digiRef = 'DGI-' . $trx['ref_id'];
    $digiflazz = requestDigiflazzTopup($trx['kode_digiflazz'], $customerNo, $digiRef);

    $statusOrder = STATUS_ORDER_FAILED;
    $catatan = 'Gagal order Digiflazz';
    if (isset($digiflazz['data']['status'])) {
        $digiStatus = strtoupper((string)$digiflazz['data']['status']);
        if ($digiStatus === 'SUKSES') {
            $statusOrder = STATUS_ORDER_SUCCESS;
            $catatan = 'Topup berhasil';
        } elseif ($digiStatus === 'PENDING') {
            $statusOrder = STATUS_ORDER_PROCESSING;
            $catatan = 'Topup sedang diproses';
        } else {
            $catatan = $digiflazz['data']['message'] ?? 'Topup gagal';
        }
    }

    $conn->query("UPDATE transaksi SET status_order='" . $conn->real_escape_string($statusOrder) . "', ref_digiflazz='" . $conn->real_escape_string($digiRef) . "', keterangan='" . $conn->real_escape_string($catatan) . "', updated_at=NOW() WHERE id=" . (int)$trx['id']);
}

function ensureDefaultAdmin(mysqli $conn): void
{
    $row = dbFetchOne($conn, 'SELECT id FROM admin LIMIT 1');
    if ($row) {
        return;
    }

    $username = $conn->real_escape_string(ADMIN_DEFAULT_USERNAME);
    $name = $conn->real_escape_string('Administrator');
    $password = password_hash(ADMIN_DEFAULT_PASSWORD, PASSWORD_DEFAULT);
    $password = $conn->real_escape_string($password);
    $conn->query("INSERT INTO admin (nama, username, password, created_at) VALUES ('$name', '$username', '$password', NOW())");
}

ensureSchemaUpdates($conn);
ensureDefaultAdmin($conn);
?>
