<?php
session_start();
require_once 'koneksi.php';
require_once '../vendor/autoload.php';
require_once '../includes/midtrans_config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak. Silakan login.']);
    exit();
}

if (!isset($_POST['id_kursus']) || empty($_POST['id_kursus'])) {
    http_response_code(400);
    echo json_encode(['error' => 'ID Kursus tidak ditemukan.']);
    exit();
}

$id_kursus = intval($_POST['id_kursus']);
$id_pengguna = $_SESSION['user_id'];

$stmt_kursus = $conn->prepare("SELECT judul, harga FROM kursus WHERE id = ?");
$stmt_kursus->bind_param("i", $id_kursus);
$stmt_kursus->execute();
$kursus = $stmt_kursus->get_result()->fetch_assoc();
$stmt_kursus->close();

$stmt_pengguna = $conn->prepare("SELECT nama, email FROM pengguna WHERE id = ?");
$stmt_pengguna->bind_param("i", $id_pengguna);
$stmt_pengguna->execute();
$pengguna = $stmt_pengguna->get_result()->fetch_assoc();
$stmt_pengguna->close();

if (!$kursus || $kursus['harga'] <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Kursus tidak valid atau harga Rp 0.']);
    exit();
}

$order_id = 'KELASKITA-' . $id_kursus . '-' . $id_pengguna . '-' . uniqid();

$params = [
    'transaction_details' => [
        'order_id' => $order_id,
        'gross_amount' => $kursus['harga'],
    ],
    'item_details' => [
        [
            'id' => $id_kursus,
            'price' => $kursus['harga'],
            'quantity' => 1,
            'name' => htmlspecialchars($kursus['judul']),
        ]
    ],
    'customer_details' => [
        'first_name' => htmlspecialchars($pengguna['nama']),
        'email' => htmlspecialchars($pengguna['email']),
    ],
];

try {
    $snapToken = \Midtrans\Snap::getSnapToken($params);
    echo json_encode(['snap_token' => $snapToken]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}

$conn->close();
?>