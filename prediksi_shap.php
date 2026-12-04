<?php
require "koneksi.php";
cekLogin();
$active = "prediksi";
$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Koordinator Akademik (Demo)";

$sampel = [];
if ($conn) {
    $q = @mysqli_query($conn, "SELECT * FROM skrining_mahasiswa ORDER BY skor_akhir ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $sampel[] = $r;
        }
    }
}

$selectedKode = strtoupper(trim((string)($_GET["kode"] ?? ($sampel[0]["kode_anonim"] ?? "ANON-001"))));
$selectedRow = null;
foreach ($sampel as $row) {
    if (strtoupper((string)($row["kode_anonim"] ?? "")) === $selectedKode) {
        $selectedRow = $row;
        break;
    }
}
if (!$selectedRow && !empty($sampel)) {
    $selectedRow = $sampel[0];
    $selectedKode = (string)($selectedRow["kode_anonim"] ?? "ANON-001");
}

$ips = (float)($selectedRow["ips"] ?? 2.50);
$lms = (float)($selectedRow["kehadiran_lms"] ?? 75);
$ukt = (string)($selectedRow["status_ukt"] ?? "Lunas");
$burnout = (float)($selectedRow["burnout"] ?? 50);
$skorAkhir = (float)($selectedRow["skor_akhir"] ?? 60);
$zona = (string)($selectedRow["zona_risiko"] ?? "Risiko Sedang");

$kontribusi = [
    [
        "fitur" => "Kehadiran LMS (" . number_format($lms, 0) . "%)",
        "arah" => $lms < 75 ? "Menekan Skor (Meningkatkan Risiko)" : "Menopang Skor (Menurunkan Risiko)",
        "dampak" => round(($lms - 75) * 0.35, 2)
    ],
    [
        "fitur" => "Indeks Prestasi Sementara / IPS (" . number_format($ips, 2) . ")",
        "arah" => $ips < 2.75 ? "Menekan Skor (Meningkatkan Risiko)" : "Menopang Skor (Menurunkan Risiko)",
        "dampak" => round(($ips - 2.75) * 14.0, 2)
    ],
    [
        "fitur" => "Indeks Burnout (" . number_format($burnout, 0) . "/100)",
        "arah" => $burnout > 55 ? "Menekan Skor (Meningkatkan Risiko)" : "Menopang Skor (Menurunkan Risiko)",
        "dampak" => round((55 - $burnout) * 0.30, 2)
    ],
    [
        "fitur" => "Status Pembayaran UKT (" . $ukt . ")",
        "arah" => stripos($ukt, "tunggak") !== false ? "Menekan Skor (Meningkatkan Risiko)" : "Menopang Skor (Menurunkan Risiko)",
        "dampak" => stripos($ukt, "tunggak") !== false ? -8.50 : 4.00
    ]
];

usort($kontribusi, function ($a, $b) {
    return abs($b["dampak"]) <=> abs($a["dampak"]);
});

$metricsFile = __DIR__ . "/metrics.json";
$metricsData = null;
if (file_exists($metricsFile)) {
    $parsed = json_decode((string)file_get_contents($metricsFile), true);
    if (is_array($parsed)) {
        $metricsData = $parsed;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Prediksi AI &amp; SHAP Explainer - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .ai-banner {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.96) 0%, rgba(15, 23, 42, 0.86) 55%, rgba(30, 41, 59, 0.75) 100%),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="ai-banner text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-slate-700/80 text-slate-200 text-[10px] font-extrabold uppercase tracking-wider">Tabular ML + AI Explainability</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Prediksi Risiko &amp; SHAP Explainer</h1>
            <p class="text-xs text-slate-300 mt-1.5">Penjelasan faktor pendorong skor risiko akademik berbasis kode sampel anonim tanpa mengirim data pribadi ke layanan eksternal.</p>
        </div>

        <section class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-extrabold text-sm text-slate-900">1. Penjelasan Faktor Risiko per Sampel Anonim</h2>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih kode sampel untuk melihat kontribusi relatif tiap fitur tabular terhadap skor akhir.</p>
                </div>
                <form method="GET" class="flex items-center gap-2 text-xs">
                    <label for="kode" class="font-bold text-slate-700">Kode Sampel:</label>
                    <select id="kode" name="kode" onchange="this.form.submit()" class="px-3 py-2 rounded-xl border border-slate-300 font-bold text-slate-800 bg-white">
                        <?php foreach ($sampel as $s):
                            $kd = (string)($s["kode_anonim"] ?? "");
                        ?>
                        <option value="<?= htmlspecialchars($kd) ?>" <?= strtoupper($kd) === strtoupper($selectedKode) ? "selected" : "" ?>>
                            <?= htmlspecialchars($kd) ?> (Skor <?= number_format((float)($s["skor_akhir"] ?? 0), 2) ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                </form>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-4 gap-3 text-xs">
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Kode Sampel</div>
                    <div class="text-base font-extrabold text-slate-900 mt-1"><?= htmlspecialchars($selectedKode) ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Skor Risiko</div>
                    <div class="text-base font-extrabold text-slate-900 mt-1"><?= number_format($skorAkhir, 2) ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Zona Klasifikasi</div>
                    <div class="text-base font-extrabold text-slate-900 mt-1"><?= htmlspecialchars($zona) ?></div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                    <div class="text-[10px] uppercase font-bold text-slate-400">Faktor Dominan</div>
                    <div class="text-xs font-extrabold text-slate-900 mt-1.5"><?= htmlspecialchars($kontribusi[0]["fitur"] ?? "-") ?></div>
                </div>
            </div>

            <div class="overflow-x-auto pt-2">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                            <th class="py-2.5 pr-3">Fitur Tabular</th>
                            <th class="py-2.5 px-3">Arah Pengaruh</th>
                            <th class="py-2.5 pl-3 text-right">Bobot Kontribusi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($kontribusi as $item):
                            $val = (float)$item["dampak"];
                        ?>
                        <tr>
                            <td class="py-3 pr-3 font-bold text-slate-800"><?= htmlspecialchars($item["fitur"]) ?></td>
                            <td class="py-3 px-3 text-slate-600 font-semibold"><?= htmlspecialchars($item["arah"]) ?></td>
                            <td class="py-3 pl-3 text-right font-extrabold <?= $val >= 0 ? "text-emerald-700" : "text-rose-700" ?>">
                                <?= ($val >= 0 ? "+" : "") . number_format($val, 2) ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-extrabold text-sm text-slate-900">2. Ringkasan Evaluasi &amp; Validasi Model</h2>
                    <p class="text-slate-500 mt-0.5">Menampilkan hasil evaluasi model dari <code class="font-bold text-slate-700">metrics.json</code> atau informasi pipeline evaluasi tabular.</p>
                </div>
                <span class="px-3 py-1 rounded-full text-[10px] font-extrabold uppercase <?= $metricsData ? "bg-emerald-50 text-emerald-700 border border-emerald-200" : "bg-amber-50 text-amber-800 border border-amber-200" ?>">
                    <?= $metricsData ? "Metrics Terdeteksi" : "Menunggu metrics.json" ?>
                </span>
            </div>

            <?php if ($metricsData): ?>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Model</div>
                        <div class="font-extrabold text-slate-900 mt-1"><?= htmlspecialchars((string)($metricsData["model_name"] ?? "Tabular ML Classifier")) ?></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Akurasi Uji</div>
                        <div class="font-extrabold text-slate-900 mt-1"><?= htmlspecialchars((string)($metricsData["accuracy"] ?? "Belum tercatat")) ?></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Macro F1 / Catatan</div>
                        <div class="font-extrabold text-slate-900 mt-1"><?= htmlspecialchars((string)($metricsData["f1_macro"] ?? ($metricsData["notes"] ?? "Belum tercatat"))) ?></div>
                    </div>
                </div>
            <?php else: ?>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Arsitektur</div>
                        <div class="font-extrabold text-slate-900 mt-1">Tabular Features + Explainability</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Skema Zona Risiko</div>
                        <div class="font-extrabold text-slate-900 mt-1">&lt;55 Tinggi · 55–74.99 Sedang · &ge;75 Aman</div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200">
                        <div class="text-[10px] uppercase font-bold text-slate-400">Status Berkas Uji</div>
                        <div class="font-extrabold text-slate-900 mt-1">Letakkan <code class="font-bold">metrics.json</code> di root folder</div>
                    </div>
                </div>
                <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200 text-slate-600 leading-relaxed">
                    Berkas <code class="font-bold text-slate-800">metrics.json</code> belum ditemukan di folder aplikasi. Setelah menjalankan <code class="font-bold text-slate-800">train_eval.py</code> (atau membuat <code class="font-bold text-slate-800">metrics.json</code> berisi metrik evaluasi aktual), muat ulang halaman ini agar nilai akurasi dan F1 tampil otomatis.
                </div>
            <?php endif; ?>
        </section>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>