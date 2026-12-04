<?php
require "koneksi.php";
cekLogin();
$active = "skrining";

$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Dr. Hendra Wijaya, M.Kom.";
$pesan_sukses = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && $conn) {
    $kode = trim($_POST["kode_anonim"] ?? "");
    if ($kode === "") $kode = "ANON-" . rand(100, 999);
    $ips = max(0.0, min(4.0, (float)($_POST["ips"] ?? 3.0)));
    $hadir = max(0, min(100, (int)($_POST["kehadiran"] ?? 80)));
    $ukt = (($_POST["status_ukt"] ?? "Lunas") === "Menunggak") ? "Menunggak" : "Lunas";
    $burnout = max(0, min(100, (int)($_POST["burnout"] ?? 30)));
    $nilai = round(($ips / 4.0) * 100, 2);

    $skor = ($ips / 4.0) * 40 + ($hadir / 100) * 30 + ($ukt === "Lunas" ? 15 : 0) + ((100 - $burnout) / 100) * 15;
    $skor = round(max(0, min(100, $skor)), 2);

    if ($skor < 55) {
        $zona = "Risiko Tinggi";
        $status_tl = "Eskalasi Dosen Wali";
    } elseif ($skor < 75) {
        $zona = "Risiko Sedang";
        $status_tl = "Pantauan Mingguan";
    } else {
        $zona = "Zona Aman";
        $status_tl = "Selesai / Aman";
    }

    $stmt = mysqli_prepare($conn, "INSERT INTO skrining_mahasiswa (kode_anonim, ips, nilai_rata, kehadiran, status_ukt, burnout, skor_akhir, zona_risiko, status_tindak_lanjut) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
    mysqli_stmt_bind_param($stmt, "sddisidss", $kode, $ips, $nilai, $hadir, $ukt, $burnout, $skor, $zona, $status_tl);
    if (mysqli_stmt_execute($stmt)) {
        $pesan_sukses = "Data sampel " . htmlspecialchars($kode) . " tersimpan (" . htmlspecialchars($zona) . ", skor " . $skor . ").";
    }
}

$daftar = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY id DESC LIMIT 10");
    if ($q) while ($r = mysqli_fetch_assoc($q)) $daftar[] = $r;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Deteksi Sinyal Multi-Sumber - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="bg-slate-900 text-white rounded-3xl p-7 shadow-lg">
            <h1 class="text-2xl font-extrabold">Deteksi Sinyal Multi-Sumber</h1>
            <p class="text-xs text-slate-300 mt-1">Input sinyal akademik, LMS, status UKT, dan indeks burnout menggunakan kode anonim.</p>
        </div>

        <?php if ($pesan_sukses !== ""): ?>
        <div class="p-4 rounded-2xl bg-emerald-100 text-emerald-900 text-xs font-bold"><?= $pesan_sukses ?></div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <form method="POST" class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-3 text-xs">
                <h2 class="font-extrabold text-base mb-2">Form Input Sinyal (Anonim)</h2>
                <div>
                    <label class="font-bold block mb-1">Kode Sampel Anonim</label>
                    <input type="text" name="kode_anonim" placeholder="Contoh: ANON-007" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1">IPS (0.00 - 4.00)</label>
                        <input type="number" step="0.01" min="0" max="4" name="ips" value="2.40" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold">
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Kehadiran LMS (%)</label>
                        <input type="number" min="0" max="100" name="kehadiran" value="65" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold">
                    </div>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="font-bold block mb-1">Status UKT</label>
                        <select name="status_ukt" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold">
                            <option value="Lunas">Lunas</option>
                            <option value="Menunggak" selected>Menunggak</option>
                        </select>
                    </div>
                    <div>
                        <label class="font-bold block mb-1">Burnout (0 - 100)</label>
                        <input type="number" min="0" max="100" name="burnout" value="70" class="w-full px-3 py-2 rounded-xl border border-slate-300 font-semibold">
                    </div>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold">Simpan & Evaluasi Sinyal</button>
            </form>

            <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h2 class="font-extrabold text-base mb-3">Riwayat Sinyal Terbaru</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b uppercase text-slate-400">
                                <th class="py-2">Kode</th>
                                <th class="py-2">IPS</th>
                                <th class="py-2">LMS</th>
                                <th class="py-2">UKT</th>
                                <th class="py-2">Zona</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <?php foreach ($daftar as $d): ?>
                            <tr>
                                <td class="py-2.5 font-bold"><?= htmlspecialchars($d["kode_anonim"]) ?></td>
                                <td class="py-2.5"><?= number_format((float)$d["ips"], 2) ?></td>
                                <td class="py-2.5"><?= (int)$d["kehadiran"] ?>%</td>
                                <td class="py-2.5"><?= htmlspecialchars($d["status_ukt"]) ?></td>
                                <td class="py-2.5 font-bold"><?= htmlspecialchars($d["zona_risiko"]) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>