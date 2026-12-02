<?php
session_start();
if (!isset($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    echo "<script>alert('AKSES DITOLAK!'); window.location='../page/index.php';</script>";
    exit;
}

require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/_paket_helper.php';

$kode_surat = $_GET['kode_surat'] ?? '';
$kode_surat = trim($kode_surat);

if ($kode_surat === '') {
    echo "<script>alert('Kode surat tidak valid.'); window.location='../page/index.php';</script>";
    exit;
}

// Ambil surat
$surat = $collection->findOne(['kode_surat' => $kode_surat]);
if (!$surat) {
    echo "<script>alert('Surat tidak ditemukan.'); window.location='../page/index.php';</script>";
    exit;
}

$tipe_barang = $surat['tipe_barang'] ?? '';
$paket_key = seo_map_tipe_to_paket_key((string)$tipe_barang);
if (!$paket_key) {
    echo "<script>alert('Tipe barang tidak dikenali: ".htmlspecialchars((string)$tipe_barang)."'); window.location='../page/index.php';</script>";
    exit;
}

$paket_items = seo_get_paket_items($paket_key);
if (!$paket_items) {
    echo "<script>alert('Paket barang kosong untuk tipe: ".htmlspecialchars($paket_key)."'); window.location='../page/index.php';</script>";
    exit;
}

$session = $client->startSession();

try {
    $session->withTransaction(function() use ($session, $kode_surat, $paket_key, $paket_items, $collection_peminjaman, $collection_inventaris, $collection) {

        // Cegah double ambil (belum dikembalikan)
        $existing = $collection_peminjaman->findOne(
            ['kode_surat' => $kode_surat, 'status' => 'diambil'],
            ['session' => $session]
        );
        if ($existing) {
            throw new Exception("Barang untuk surat ini sudah diambil dan belum dikembalikan.");
        }

        // Ambil inventaris yang relevan (kategori_acara mengandung paket_key)
        $inv_cursor = $collection_inventaris->find(
            ['kategori_acara' => $paket_key],
            ['session' => $session]
        );

        $inv_map = [];
        foreach ($inv_cursor as $doc) {
            $nm = seo_norm_name((string)($doc['nama'] ?? ''));
            if ($nm !== '') $inv_map[$nm] = $doc;
        }

        $kurang = [];
        $items_transaksi = [];

        foreach ($paket_items as $it) {
            $nama_paket = (string)($it['nama'] ?? '');
            $qty_paket  = (int)($it['qty'] ?? 0);
            if ($qty_paket <= 0) continue;

            $key = seo_norm_name($nama_paket);

            // fallback: jika tidak ketemu di map kategori, cari di seluruh inventaris (kadang ada barang belum ditandai kategori)
            $doc = $inv_map[$key] ?? null;
            if (!$doc) {
                $doc = $collection_inventaris->findOne(['nama' => new MongoDB\BSON\Regex('^'.preg_quote($nama_paket).'$','i')], ['session'=>$session]);
            }

            if (!$doc) {
                $kurang[] = $nama_paket . " (tidak ada di inventaris)";
                continue;
            }

            $stok = (int)($doc['qty'] ?? 0);
            if ($stok < $qty_paket) {
                $kurang[] = ($doc['nama'] ?? $nama_paket) . " (butuh $qty_paket, stok $stok)";
                continue;
            }

            // Update stok dengan guard qty>=qty_paket
            $res = $collection_inventaris->updateOne(
                ['_id' => $doc['_id'], 'qty' => ['$gte' => $qty_paket]],
                ['$inc' => ['qty' => -$qty_paket]],
                ['session' => $session]
            );

            if ($res->getModifiedCount() !== 1) {
                throw new Exception("Gagal update stok untuk: " . ($doc['nama'] ?? $nama_paket) . ". Kemungkinan stok berubah.");
            }

            $items_transaksi[] = [
                'barang_id' => $doc['_id'],
                'nama'      => (string)($doc['nama'] ?? $nama_paket),
                'qty'       => $qty_paket,
                'satuan'    => (string)($doc['satuan'] ?? 'pcs'),
            ];
        }

        if (!empty($kurang)) {
            throw new Exception("Tidak bisa ambil barang. Item bermasalah: " . implode(", ", $kurang));
        }

        // Simpan transaksi peminjaman
        $collection_peminjaman->insertOne([
            'kode_surat'    => $kode_surat,
            'tipe_barang'   => (string)($paket_key),
            'items'         => $items_transaksi,
            'status'        => 'diambil',
            'waktu_ambil'   => new MongoDB\BSON\UTCDateTime(),
            'waktu_kembali' => null,
        ], ['session' => $session]);

        // Update surat (opsional: status peminjaman)
        $collection->updateOne(
            ['kode_surat' => $kode_surat],
            ['$set' => ['status_peminjaman' => 'diambil', 'waktu_ambil' => new MongoDB\BSON\UTCDateTime()]],
            ['session' => $session]
        );
    });

    echo "<script>alert('Barang berhasil diambil (stok berkurang sesuai paket).'); window.location='../page/index.php';</script>";
    exit;

} catch (Throwable $e) {
    $msg = addslashes($e->getMessage());
    echo "<script>alert('".$msg."'); window.location='../page/index.php';</script>";
    exit;
}
