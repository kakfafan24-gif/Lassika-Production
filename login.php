<?php
session_start();
// Aktifkan laporan error agar terlihat jika ada masalah kode
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Cek koneksi path
if (!file_exists('../fungsi/koneksi.php')) {
    die("FATAL ERROR: File '../fungsi/koneksi.php' tidak ditemukan! Cek struktur folder Anda.");
}
include '../fungsi/koneksi.php'; 

$pesan_debug = "";

if (isset($_POST['login'])) {
    $username = $_POST['username'];
    $password = $_POST['password'];

    try {
        // Cek koneksi database
        if (!isset($db)) {
            throw new Exception("Variabel \$db tidak ditemukan. Cek file koneksi.php");
        }

        $usersCollection = $db->selectCollection("user");
        $user = $usersCollection->findOne(['username' => $username]);

        // --- AREA DEBUGGING (Akan muncul di layar) ---
        if (!$user) {
            $pesan_debug = "❌ User '$username' TIDAK DITEMUKAN di database.";
        } else {
            // User ketemu, cek password
            if ($user['password'] === $password) {
                // SUKSES
                $_SESSION['login']    = true;
                $_SESSION['username'] = $user['username'];
                $_SESSION['role']     = $user['role'];
                $_SESSION['nama']     = $user['nama'];
                
                echo "<script>alert('Login Sukses! Selamat datang " . $user['nama'] . "'); window.location='index.php';</script>";
                exit;
            } else {
                $pesan_debug = "❌ Password SALAH. <br>Input: '$password' <br>Database: '" . $user['password'] . "'";
            }
        }

    } catch (Exception $e) {
        $pesan_debug = "❌ ERROR SYSTEM: " . $e->getMessage();
    }
}
?>
<!doctype html>
<html lang="id">
<head>
  <meta charset="UTF-8" />
  <title>Login Debug</title>
  <link rel="stylesheet" href="../assets/css/css_style.css">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<div class="bg-blur"></div>
<body class="bg-dark text-white d-flex align-items-center justify-content-center" style="height: 100vh;">
  
  <div class="card p-4 text-dark" style="width: 400px;">
    <h3 class="text-center mb-3">Login System</h3>
    
    <?php if($pesan_debug): ?>
        <div class="alert alert-danger" style="font-size: 0.9rem;">
            <strong>Diagnosa Masalah:</strong><br>
            <?= $pesan_debug ?>
        </div>
    <?php endif; ?>

    <form action="" method="post">
      <div class="mb-3">
        <label>Username</label>
        <input type="text" name="username" class="form-control" required value="admin">
      </div>
      <div class="mb-3">
        <label>Password</label>
        <input type="password" name="password" class="form-control" required value="admin123">
      </div>
      <button type="submit" name="login" class="btn btn-primary w-100">Coba Masuk</button>
    </form>
    
    <div class="mt-3 text-center small text-muted">
       
    </div>
  </div>

</body>
</html>