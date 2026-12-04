<?php
require "koneksi.php";
cekLogin();
$active = "rekap";
$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $conn && isset($_POST["hapus_id"])) {
    $hapus_id = (int)$_POST["hapus_id"];
    if ($hapus_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM skrining_mahasiswa WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $hapus_id);
        mysqli_stmt_execute($stmt);
    }
    header("Location: data_siswa.php");
    exit;
}

$rows = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY id DESC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
}

if (isset($_GET["export"]) && $_GET["export"] === "csv") {
    header("Content-Type: text/csv; charset=utf-8");
    header("Content-Disposition: attachment; filename=rekap_ssew_anonim.csv");
    $out = fopen("php://output", "w");
    fputcsv($out, ["No Dokumen", "Kode Anonim", "Skor", "Status Pita", "Zona Risiko", "Status Tindak Lanjut"]);
    foreach ($rows as $r) {
        $idRow = (int)($r["id"] ?? 0);
        $sk = (float)($r["skor_akhir"] ?? 75);
        $pita = $sk < 55 ? "PITA MERAH" : ($sk < 75 ? "PITA KUNING" : "PITA HIJAU");
        $noDok = "SSEW/2026/" . (1000 + $idRow);
        fputcsv($out, [
            $noDok,
            (string)($r["kode_anonim"] ?? "ANON-XXX"),
            number_format($sk, 2),
            $pita,
            (string)($r["zona_risiko"] ?? "Zona Aman"),
            (string)($r["status_tindak_lanjut"] ?? "Menunggu Review"),
        ]);
    }
    fclose($out);
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap & Sertifikat - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .rekap-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.95) 0%, rgba(30, 41, 59, 0.85) 60%, rgba(51, 65, 85, 0.72) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="rekap-banner text-white rounded-3xl p-7 shadow-lg flex flex-wrap justify-between items-center gap-4 border border-slate-800">
            <div>
                <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">Arsip & Penghargaan Akademik</span>
                <h1 class="text-2xl font-extrabold mt-2.5">Rekap Evaluasi, Sertifikat & Surat Rujukan</h1>
                <p class="text-xs text-slate-300 mt-1.5">Penerbitan Sertifikat Apresiasi Zona Aman, Surat Rujukan Tindak Lanjut & Export Laporan CSV (Data Anonim).</p>
            </div>
            <a href="data_siswa.php?export=csv" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold text-xs shadow transition">
                <i data-lucide="download" class="w-4 h-4"></i> Export Excel CSV
            </a>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <?php if (empty($rows)): ?>
                <p class="text-xs text-slate-500">Belum ada data sampel. Jalankan <a href="setup.php" class="text-amber-700 font-bold underline">setup.php</a> terlebih dahulu.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                            <th class="py-3 pr-3">No. Dokumen</th>
                            <th class="py-3 px-3">Kode Anonim</th>
                            <th class="py-3 px-3">Skor</th>
                            <th class="py-3 px-3">Status Pita</th>
                            <th class="py-3 pl-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($rows as $r):
                            $idRow = (int)($r["id"] ?? 0);
                            $kode = (string)($r["kode_anonim"] ?? "ANON-XXX");
                            $sk = (float)($r["skor_akhir"] ?? 75);
                            $noDok = "SSEW/2026/" . (1000 + $idRow);

                            if ($sk < 55) {
                                $pitaLabel = "PITA MERAH";
                                $pitaClass = "bg-rose-50 text-rose-700 border-rose-200";
                                $dokTipe = "rujukan";
                                $dokLabel = "Rujukan";
                                $dokClass = "bg-amber-400 hover:bg-amber-300 text-slate-950";
                            } elseif ($sk < 75) {
                                $pitaLabel = "PITA KUNING";
                                $pitaClass = "bg-amber-50 text-amber-700 border-amber-200";
                                $dokTipe = "rujukan";
                                $dokLabel = "Rujukan";
                                $dokClass = "bg-amber-400 hover:bg-amber-300 text-slate-950";
                            } else {
                                $pitaLabel = "PITA HIJAU";
                                $pitaClass = "bg-emerald-50 text-emerald-700 border-emerald-200";
                                $dokTipe = "sertifikat";
                                $dokLabel = "Sertifikat";
                                $dokClass = "bg-emerald-600 hover:bg-emerald-500 text-white";
                            }
                        ?>
                        <tr>
                            <td class="py-3.5 pr-3 font-semibold text-slate-500"><?= htmlspecialchars($noDok) ?></td>
                            <td class="py-3.5 px-3 font-bold text-slate-800"><?= htmlspecialchars($kode) ?></td>
                            <td class="py-3.5 px-3 font-extrabold text-slate-900"><?= number_format($sk, 2) ?></td>
                            <td class="py-3.5 px-3">
                                <span class="inline-block px-2.5 py-1 rounded-md border text-[10px] font-extrabold tracking-wide <?= $pitaClass ?>">
                                    <?= htmlspecialchars($pitaLabel) ?>
                                </span>
                            </td>
                            <td class="py-3.5 pl-3">
                                <div class="flex items-center justify-end gap-2">
                                    <a href="skrining.php?kode=<?= urlencode($kode) ?>" class="px-3 py-1.5 rounded-lg bg-slate-900 hover:bg-slate-800 text-white font-bold text-[11px] transition">
                                        Profil
                                    </a>
                                    <a href="sertifikat.php?kode=<?= urlencode($kode) ?>&tipe=<?= urlencode($dokTipe) ?>&dok=<?= urlencode($noDok) ?>" class="px-3 py-1.5 rounded-lg font-extrabold text-[11px] transition <?= $dokClass ?>">
                                        <?= htmlspecialchars($dokLabel) ?>
                                    </a>
                                    <form method="POST" onsubmit="return confirm('Hapus data sampel <?= htmlspecialchars($kode) ?>?');" class="inline">
                                        <input type="hidden" name="hapus_id" value="<?= $idRow ?>">
                                        <button type="submit" class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 font-bold text-[11px] transition">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>