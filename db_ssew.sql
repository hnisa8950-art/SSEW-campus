CREATE DATABASE IF NOT EXISTS db_ssew CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE db_ssew;

CREATE TABLE IF NOT EXISTS skrining_mahasiswa (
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
);

CREATE TABLE IF NOT EXISTS log_notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kode_anonim VARCHAR(30) NOT NULL,
    kanal VARCHAR(40) NOT NULL,
    pesan TEXT NOT NULL,
    status_kirim VARCHAR(20) NOT NULL DEFAULT 'Terkirim',
    waktu_kirim TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS akun_pengguna (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tampil VARCHAR(80) NOT NULL,
    role_akun VARCHAR(30) NOT NULL,
    status_aktif VARCHAR(20) NOT NULL DEFAULT 'Aktif'
);