<?php
// kelaskita/midtrans_notification.php

// PENTING: File ini diakses oleh server Midtrans, bukan browser.
// Jangan tambahkan output HTML atau teks apapun di sini.

require_once 'vendor/autoload.php';
require_once 'includes/koneksi.php';

// Fungsi untuk memproses pendaftaran ke database
function prosesPendaftaran($conn, $id_pengguna, $id_kursus) {
    // Periksa apakah pengguna sudah terdaftar di kursus ini
    $stmt_cek = $conn->prepare("SELECT id FROM pendaftaran WHERE id_pengguna = ? AND id_kursus = ?");
    $stmt_cek->bind_param("ii", $id_pengguna, $id_kursus);
    $stmt_cek->execute();
    $result_cek = $stmt_cek->get_result();
    $stmt_cek->close();

    if ($result_cek->num_rows == 0) {
        // Jika belum terdaftar, lakukan pendaftaran
        $stmt_daftar = $conn->prepare("INSERT INTO pendaftaran (id_pengguna, id_kursus, tanggal_daftar) VALUES (?, ?, NOW())");
        $stmt_daftar->bind_param("ii", $id_pengguna, $id_kursus);
        $stmt_daftar->execute();
        $stmt_daftar->close();
    }
}

try {
    $notif = new Midtrans\Notification();
    $transaction = $notif->transaction_status;
    $type = $notif->payment_type;
    $order_id = $notif->order_id;
    $fraud_status = $notif->fraud_status;

    // Ambil ID pengguna dan kursus dari order_id
    // Format: KELASKITA-IDKursus-IDPengguna-WaktuUnik
    $order_parts = explode('-', $order_id);
    $id_kursus = isset($order_parts[1]) ? intval($order_parts[1]) : 0;
    $id_pengguna = isset($order_parts[2]) ? intval($order_parts[2]) : 0;

    if ($transaction == 'capture') {
        if ($type == 'credit_card' && $fraud_status == 'accept') {
            prosesPendaftaran($conn, $id_pengguna, $id_kursus);
        }
    } else if ($transaction == 'settlement') {
        prosesPendaftaran($conn, $id_pengguna, $id_kursus);
    }
    
    // Untuk status pending, deny, expire, atau cancel, Anda bisa menambahkan logika di sini jika diperlukan
    // Misalnya, mencatat status transaksi di tabel terpisah.

    $conn->close();

} catch (\Exception $e) {
    // Jika ada error, catat di log file (opsional) atau biarkan kosong.
    // die($e->getMessage()); // Jangan gunakan die() di sini karena akan mengganggu Midtrans.
}
?>