<?php
require "koneksi.php"; cekLogin();
header("Content-Type: text/csv; charset=utf-8");
header("Content-Disposition: attachment; filename=Laporan_SSEW_" . date("Y-m-d") . ".csv");
$out = fopen("php://output", "w");
fputcsv($out, ["No Dokumen", "Nama Mahasiswa", "NIM", "Rata Nilai", "Kehadiran (%)", "Burnout", "Anxiety", "Skor Akhir", "Risiko (%)", "Status Pita", "Tanggal"]);
$q = mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY id DESC");
while ($r = mysqli_fetch_assoc($q)) {
    fputcsv($out, [$r["nomor_dokumen"], $r["nama_siswa"], $r["nim_siswa"], $r["nilai_rata"], $r["kehadiran"], $r["burnout"], $r["anxiety"], $r["skor_akhir"], $r["prob_risiko"], $r["status_pita"], $r["tanggal_skrining"]]);
}
fclose($out);
exit;
?>