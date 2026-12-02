<?php
/**
 * Helper: mapping tipe_barang dari surat -> key paket (dan kategori_acara di inventaris)
 * Paket didefinisikan di fungsi/daftar_barang.php (acara_kecil, acara_sedang, fullrank, indoor).
 */

function seo_norm_name(string $text): string {
    $t = strtolower(trim($text));
    $t = preg_replace('/\s+/', ' ', $t);

    // Samakan istilah yang sering beda penulisan
    $repl = [
        'cable' => 'kabel',
        'canon' => 'canon', // biar aman
        'cannon' => 'canon',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
        'out door' => 'outdoor',
    ];
    foreach ($repl as $a => $b) {
        $t = str_replace($a, $b, $t);
    }

    // Buang karakter selain huruf/angka/spasi
    $t = preg_replace('/[^a-z0-9 ]/', '', $t);
    $t = preg_replace('/\s+/', ' ', $t);
    return trim($t);
}

function seo_map_tipe_to_paket_key(string $tipe_barang): ?string {
    $t = strtolower(trim($tipe_barang));
    $t = str_replace([' ', '-'], '_', $t);

    // Support beberapa variasi input
    $map = [
        'kecil' => 'acara_kecil',
        'acara_kecil' => 'acara_kecil',

        'sedang' => 'acara_sedang',
        'acara_sedang' => 'acara_sedang',

        'full_rack' => 'fullrank',
        'fullrack' => 'fullrank',
        'full_rank' => 'fullrank',
        'fullrank' => 'fullrank',

        'indoor' => 'indoor',
    ];

    return $map[$t] ?? null;
}

function seo_get_paket_items(string $paket_key): array {
    $paket = include __DIR__ . '/daftar_barang.php';
    return $paket[$paket_key] ?? [];
}
