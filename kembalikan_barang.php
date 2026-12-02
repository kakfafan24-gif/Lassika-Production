<?php
session_start();
if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<script>alert('AKSES DITOLAK!'); window.location='../page/index.php';</script>";
    exit;
}

require_once __DIR__ . '/koneksi.php';

$kode_surat = $_GET['kode_surat'] ?? '';
$kode_surat = trim($kode_surat);

if ($kode_surat === '') {
    echo "<script>alert('Kode surat tidak valid.'); window.location='../page/index.php';</script>";
    exit;
}

$session = $client->startSession();

try {
    $session->withTransaction(function() use ($session, $kode_surat, $collection_peminjaman, $collection_inventaris, $collection) {

        $trx = $collection_peminjaman->findOne(
            ['kode_surat' => $kode_surat, 'status' => 'diambil'],
            ['session' => $session]
        );

        if (!$trx) {
            throw new Exception("Transaksi peminjaman tidak ditemukan / sudah dikembalikan.");
        }

        $items = $trx['items'] ?? [];
        foreach ($items as $it) {
            $barang_id = $it['barang_id'] ?? null;
            $qty = (int)($it['qty'] ?? 0);
            if (!$barang_id || $qty <= 0) continue;

            $collection_inventaris->updateOne(
                ['_id' => $barang_id],
                ['$inc' => ['qty' => $qty]],
                ['session' => $session]
            );
        }

        $collection_peminjaman->updateOne(
            ['_id' => $trx['_id']],
            ['$set' => ['status' => 'dikembalikan', 'waktu_kembali' => new MongoDB\BSON\UTCDateTime()]],
            ['session' => $session]
        );

        $collection->updateOne(
            ['kode_surat' => $kode_surat],
            ['$set' => ['status_peminjaman' => 'dikembalikan', 'waktu_kembali' => new MongoDB\BSON\UTCDateTime()]],
            ['session' => $session]
        );
    });

    echo "<script>alert('Barang berhasil dikembalikan (stok bertambah sesuai transaksi).'); window.location='../page/index.php';</script>";
    exit;

} catch (Throwable $e) {
    $msg = addslashes($e->getMessage());
    echo "<script>alert('".$msg."'); window.location='../page/index.php';</script>";
    exit;
}
