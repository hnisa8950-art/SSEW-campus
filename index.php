<?php
require "koneksi.php";
cekLogin();
$active = "dashboard";

$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Dr. Hendra Wijaya, M.Kom.";

$rows = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY skor_akhir ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $rows[] = $r;
        }
    }
}

$tinggi = 0; $sedang = 0; $aman = 0;
foreach ($rows as $r) {
    $sk = (float)($r["skor_akhir"] ?? 75);
    if ($sk < 55) $tinggi++;
    elseif ($sk < 75) $sedang++;
    else $aman++;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Dashboard Risk Tiering - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: "Plus Jakarta Sans", sans-serif; }</style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="bg-slate-900 text-white rounded-3xl p-7 shadow-lg flex flex-wrap justify-between items-center gap-4">
            <div>
                <span class="px-3 py-1 rounded-full bg-amber-400/20 text-amber-300 text-[10px] font-extrabold uppercase">Project 3 • Student Success Early Warning</span>
                <h1 class="text-2xl font-extrabold mt-2">Dashboard Risk Tiering</h1>
                <p class="text-xs text-slate-300 mt-1">Pemantauan sinyal akademik, LMS, status UKT, dan indeks burnout berbasis data sampel anonim.</p>
            </div>
            <a href="skrining.php" class="px-4 py-2.5 rounded-xl bg-amber-400 hover:bg-amber-300 text-slate-950 font-extrabold text-xs">+ Input Sinyal Baru</a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-extrabold text-rose-600 uppercase">Risiko Tinggi</div>
                <div class="text-3xl font-extrabold mt-1"><?= $tinggi ?></div>
                <div class="text-xs text-slate-500 mt-1">Skor &lt; 55</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-extrabold text-amber-600 uppercase">Risiko Sedang</div>
                <div class="text-3xl font-extrabold mt-1"><?= $sedang ?></div>
                <div class="text-xs text-slate-500 mt-1">Skor 55 – 74.99</div>
            </div>
            <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="text-xs font-extrabold text-emerald-600 uppercase">Zona Aman</div>
                <div class="text-3xl font-extrabold mt-1"><?= $aman ?></div>
                <div class="text-xs text-slate-500 mt-1">Skor &ge; 75</div>
            </div>
        </div>

        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
            <h2 class="font-extrabold text-base mb-3">Ringkasan Sampel Anonim</h2>
            <?php if (empty($rows)): ?>
                <p class="text-xs text-slate-500">Data belum tersedia. Buka <a href="setup.php" class="text-amber-600 font-bold underline">setup.php</a> untuk memuat data awal.</p>
            <?php else: ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b uppercase text-slate-400">
                            <th class="py-2">Kode</th>
                            <th class="py-2">IPS</th>
                            <th class="py-2">Kehadiran LMS</th>
                            <th class="py-2">Status UKT</th>
                            <th class="py-2">Burnout</th>
                            <th class="py-2">Skor</th>
                            <th class="py-2">Zona</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        <?php foreach ($rows as $r):
                            $sk = (float)($r["skor_akhir"] ?? 75);
                            $badge = $sk < 55 ? ["Risiko Tinggi", "bg-rose-100 text-rose-800"] : ($sk < 75 ? ["Risiko Sedang", "bg-amber-100 text-amber-800"] : ["Zona Aman", "bg-emerald-100 text-emerald-800"]);
                        ?>
                        <tr>
                            <td class="py-2.5 font-bold"><?= htmlspecialchars($r["kode_anonim"] ?? "ANON-XXX") ?></td>
                            <td class="py-2.5"><?= number_format((float)($r["ips"] ?? 3), 2) ?></td>
                            <td class="py-2.5"><?= htmlspecialchars((string)($r["kehadiran"] ?? 80)) ?>%</td>
                            <td class="py-2.5"><?= htmlspecialchars($r["status_ukt"] ?? "Lunas") ?></td>
                            <td class="py-2.5"><?= htmlspecialchars((string)($r["burnout"] ?? 30)) ?>/100</td>
                            <td class="py-2.5 font-extrabold"><?= number_format($sk, 2) ?></td>
                            <td class="py-2.5"><span class="px-2.5 py-1 rounded-full font-extrabold <?= $badge[1] ?>"><?= $badge[0] ?></span></td>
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