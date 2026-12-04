<?php
require "koneksi.php";
cekLogin();

$kode = trim((string)($_GET["kode"] ?? "ANON-001"));
if ($kode === "") {
    $kode = "ANON-001";
}

$tipe = (($_GET["tipe"] ?? "sertifikat") === "rujukan") ? "rujukan" : "sertifikat";
$noDok = trim((string)($_GET["dok"] ?? ""));
if ($noDok === "") {
    $noDok = "SSEW/2026/" . strtoupper(substr(md5($kode), 0, 4));
}

$detail = null;
if ($conn) {
    $stmt = mysqli_prepare($conn, "SELECT * FROM skrining_mahasiswa WHERE kode_anonim = ? ORDER BY id DESC LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "s", $kode);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($res) {
            $detail = mysqli_fetch_assoc($res);
        }
    }
}

$skor = isset($detail["skor_akhir"]) ? number_format((float)$detail["skor_akhir"], 2) : "-";
$zona = (string)($detail["zona_risiko"] ?? ($tipe === "rujukan" ? "Risiko Tinggi" : "Zona Aman"));
$tindakLanjut = (string)($detail["status_tindak_lanjut"] ?? ($tipe === "rujukan" ? "Eskalasi Dosen Wali" : "Selesai / Aman"));
$token = strtoupper(substr(hash("sha256", $kode . "|" . $tipe . "|" . $noDok), 0, 12));
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $tipe === "rujukan" ? "Surat Rujukan" : "Sertifikat Apresiasi" ?> - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-900 p-6 md:p-10">
    <div class="max-w-2xl mx-auto bg-white p-8 rounded-3xl border border-slate-200 shadow-sm space-y-5">
        <div class="flex items-center justify-between gap-4 border-b border-slate-100 pb-4">
            <span class="text-xs font-extrabold uppercase tracking-wider <?= $tipe === "rujukan" ? "text-amber-600" : "text-emerald-600" ?>">
                SSEW Campus • <?= $tipe === "rujukan" ? "Dokumen Rujukan Akademik" : "Dokumen Apresiasi Studi" ?>
            </span>
            <span class="text-xs font-bold text-slate-500"><?= htmlspecialchars($noDok) ?></span>
        </div>

        <h1 class="text-2xl font-extrabold text-slate-900">
            <?= $tipe === "rujukan" ? "Surat Rekomendasi Tindak Lanjut Akademik" : "Sertifikat Apresiasi Keberhasilan Studi" ?>
        </h1>

        <p class="text-sm text-slate-600 leading-relaxed">
            <?php if ($tipe === "rujukan"): ?>
                Dokumen rujukan ini diterbitkan sebagai tindak lanjut pemantauan dini untuk kode sampel anonim
                <strong class="text-slate-900"><?= htmlspecialchars($kode) ?></strong> agar mendapatkan pendampingan akademik dan konseling sesuai prosedur kampus.
            <?php else: ?>
                Dokumen apresiasi ini diterbitkan untuk kode sampel anonim
                <strong class="text-slate-900"><?= htmlspecialchars($kode) ?></strong> atas capaian indikator akademik, kehadiran LMS, dan stabilitas studi yang berada pada zona aman.
            <?php endif; ?>
        </p>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 bg-slate-50 p-4 rounded-2xl border border-slate-200 text-xs">
            <div>
                <div class="text-slate-400 font-bold uppercase text-[10px]">Zona Evaluasi</div>
                <div class="font-extrabold text-slate-800 mt-1"><?= htmlspecialchars($zona) ?></div>
            </div>
            <div>
                <div class="text-slate-400 font-bold uppercase text-[10px]">Skor Indikator</div>
                <div class="font-extrabold text-slate-800 mt-1"><?= htmlspecialchars($skor) ?></div>
            </div>
            <div>
                <div class="text-slate-400 font-bold uppercase text-[10px]">Tahap Tindak Lanjut</div>
                <div class="font-extrabold text-slate-800 mt-1"><?= htmlspecialchars($tindakLanjut) ?></div>
            </div>
        </div>

        <div class="text-xs text-slate-500">
            Kode Verifikasi Dokumen: <strong class="text-slate-800 font-mono"><?= htmlspecialchars($token) ?></strong>
        </div>

        <div class="pt-3 flex flex-wrap gap-3 text-xs font-bold">
            <button type="button" onclick="window.print()" class="px-4 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white transition">
                Cetak / Simpan PDF
            </button>
            <a href="rekap.php?q=<?= urlencode($kode) ?>" class="px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 transition">
                Kembali ke Rekap
            </a>
        </div>
    </div>
</body>
</html>