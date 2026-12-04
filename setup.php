<?php
require "koneksi.php";

if (!$conn) {
    die("Koneksi database gagal. Pastikan MySQL aktif.");
}

mysqli_query($conn, "CREATE DATABASE IF NOT EXISTS db_ssew CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
mysqli_select_db($conn, "db_ssew");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS skrining_mahasiswa (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_anonim VARCHAR(30) NOT NULL,
    ips DECIMAL(3,2) NOT NULL DEFAULT 3.00,
    nilai_rata DECIMAL(5,2) NOT NULL DEFAULT 75.00,
    kehadiran INT NOT NULL DEFAULT 80,
    status_ukt VARCHAR(20) NOT NULL DEFAULT 'Lunas',
    burnout INT NOT NULL DEFAULT 30,
    skor_akhir DECIMAL(5,2) NOT NULL DEFAULT 75.00,
    zona_risiko VARCHAR(30) NOT NULL DEFAULT 'Zona Aman',
    status_tindak_lanjut VARCHAR(40) NOT NULL DEFAULT 'Menunggu Review',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS log_notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_anonim VARCHAR(30) NOT NULL,
    kanal VARCHAR(40) NOT NULL,
    pesan TEXT NOT NULL,
    status_kirim VARCHAR(20) NOT NULL DEFAULT 'Terkirim',
    waktu_kirim TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

mysqli_query($conn, "CREATE TABLE IF NOT EXISTS akun_pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tampil VARCHAR(80) NOT NULL,
    role_akun VARCHAR(30) NOT NULL,
    status_aktif VARCHAR(20) NOT NULL DEFAULT 'Aktif'
)");

$c1 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM skrining_mahasiswa"));
if ((int)($c1["jml"] ?? 0) === 0) {
    $samples = [
        ["ANON-001", 2.15, 61.0, 58, "Menunggak", 78, 38.2, "Risiko Tinggi", "Eskalasi Dosen Wali"],
        ["ANON-002", 2.55, 70.5, 72, "Menunggak", 65, 52.0, "Risiko Tinggi", "Jadwal Konseling"],
        ["ANON-003", 2.95, 76.0, 79, "Lunas", 54, 67.5, "Risiko Sedang", "Pantauan Mingguan"],
        ["ANON-004", 3.10, 80.5, 84, "Lunas", 42, 73.0, "Risiko Sedang", "Menunggu Review"],
        ["ANON-005", 3.55, 88.0, 94, "Lunas", 22, 89.9, "Zona Aman", "Selesai / Aman"],
        ["ANON-006", 3.78, 92.0, 96, "Lunas", 18, 92.4, "Zona Aman", "Selesai / Aman"],
    ];
    foreach ($samples as $s) {
        $stmt = mysqli_prepare($conn, "INSERT INTO skrining_mahasiswa (kode_anonim, ips, nilai_rata, kehadiran, status_ukt, burnout, skor_akhir, zona_risiko, status_tindak_lanjut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "sddisidss", $s[0], $s[1], $s[2], $s[3], $s[4], $s[5], $s[6], $s[7], $s[8]);
        mysqli_stmt_execute($stmt);
    }
}

$c2 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM log_notifikasi"));
if ((int)($c2["jml"] ?? 0) === 0) {
    mysqli_query($conn, "INSERT INTO log_notifikasi (kode_anonim, kanal, pesan, status_kirim) VALUES
        ('ANON-001', 'Email & Portal', 'Alert risiko tinggi terdeteksi pada sampel ANON-001 (UKT Menunggak & Kehadiran LMS 58%).', 'Terkirim'),
        ('ANON-003', 'Portal Akademik', 'Notifikasi pemantauan mingguan untuk sampel ANON-003.', 'Terkirim')");
}

$c3 = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS jml FROM akun_pengguna"));
if ((int)($c3["jml"] ?? 0) === 0) {
    mysqli_query($conn, "INSERT INTO akun_pengguna (nama_tampil, role_akun, status_aktif) VALUES
        ('Koordinator Akademik (Demo)', 'Koordinator Akademik', 'Aktif'),
        ('Dosen Wali 01 (Demo)', 'Dosen Wali', 'Aktif'),
        ('Mahasiswa Sampel (Demo)', 'Mahasiswa', 'Aktif')");
}

echo "<h2>Inisialisasi SSEW Campus Selesai</h2>";
echo "<p>Tabel dan data sampel anonim sudah siap.</p>";
echo '<p><a href="index.php">Ke Dashboard</a> | <a href="ai_prediksi.php">Ke Prediksi AI & SHAP</a></p>';