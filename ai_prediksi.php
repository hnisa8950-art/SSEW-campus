<?php
require "koneksi.php";
require_once __DIR__ . "/ml/run_predict.php";
cekLogin();
$active = "ai";

$role = $_SESSION["role"] ?? "Koordinator Akademik";
$nama_user = $_SESSION["nama_lengkap"] ?? "Dr. Hendra Wijaya, M.Kom.";

$ips = isset($_POST["ips"]) ? max(0.0, min(4.0, (float)$_POST["ips"])) : 3.78;
$hadir_lms = isset($_POST["hadir_lms"]) ? max(0, min(100, (int)$_POST["hadir_lms"])) : 96;
$status_ukt = (($_POST["status_ukt"] ?? "Lunas") === "Menunggak") ? "Menunggak" : "Lunas";
$burnout = isset($_POST["burnout"]) ? max(0.0, min(10.0, (float)$_POST["burnout"])) : 2.0;

$kode_sampel = trim($_POST["kode_sampel"] ?? "SIM-MHS-01");
if ($kode_sampel === "") {
    $kode_sampel = "SIM-MHS-01";
}

$sks_lulus = isset($_POST["sks_lulus"]) ? max(0, min(24, (int)$_POST["sks_lulus"])) : ($ips >= 3.0 ? 20 : 12);
$sks_ambil = isset($_POST["sks_ambil"]) ? max(1, min(24, (int)$_POST["sks_ambil"])) : 20;
$burnout_100 = (int)round($burnout * 10);

$metricsReport = ssew_load_metrics_report(__DIR__);
$pyResult = ssew_run_python_explainer(__DIR__, [
    "kode_sampel" => $kode_sampel,
    "ips"         => $ips,
    "hadir_lms"   => $hadir_lms,
    "sks_lulus"   => $sks_lulus,
    "sks_ambil"   => $sks_ambil,
    "burnout"     => $burnout_100,
    "status_ukt"  => $status_ukt,
]);

$fmt_shap = fn($v) => ($v >= 0 ? "+" : "") . number_format((float)$v, 2);
$label_fitur = [
    "ips"           => "IPS Semester (" . number_format($ips, 2) . ")",
    "status_ukt"    => "Status UKT (" . $status_ukt . ")",
    "kehadiran_lms" => "Kehadiran LMS (" . $hadir_lms . "%)",
    "burnout"       => "Indeks Burnout (" . number_format($burnout, 1) . "/10)",
    "sks_lulus"     => "SKS Lulus (" . $sks_lulus . ")",
    "sks_diambil"   => "SKS Diambil (" . $sks_ambil . ")",
];

$simulasi_aktif = ($_SERVER["REQUEST_METHOD"] === "POST");

if ($pyResult !== null) {
    $tier_raw = (string)($pyResult["predicted_tier"] ?? "Risiko Sedang");
    $prob_risiko = max(0.0, min(1.0, (float)($pyResult["predicted_probability"] ?? 0.5)));
    $persen_risiko = round($prob_risiko * 100, 1);

    if ($tier_raw === "Risiko Tinggi") {
        $label_output = "Risiko Putus Studi Tinggi (" . $persen_risiko . "%)";
        $badge_style = "text-rose-700 bg-rose-50 border-rose-200";
    } elseif ($tier_raw === "Risiko Sedang") {
        $label_output = "Perlu Pendampingan (" . $persen_risiko . "%)";
        $badge_style = "text-amber-700 bg-amber-50 border-amber-200";
    } else {
        $persen_aman = round((1.0 - $prob_risiko) * 100, 1);
        $label_output = "Lulus Tepat Waktu (" . max(50.0, min(99.9, $persen_aman)) . "%)";
        $badge_style = "text-emerald-700 bg-emerald-50 border-emerald-200";
    }

    $fitur_shap = [];
    foreach (($pyResult["local_feature_contributions"] ?? []) as $item) {
        $fKey = (string)($item["feature"] ?? "");
        $fVal = (float)($item["contribution"] ?? 0.0);
        $fitur_shap[] = [
            "nama"  => $label_fitur[$fKey] ?? ($fKey . " (" . ($item["value"] ?? "-") . ")"),
            "nilai" => $fVal,
        ];
    }

    $exp = $pyResult["explanation"] ?? [];
    $ringkasan_ai = trim(
        (string)($exp["summary"] ?? "")
        . (!empty($exp["recommended_action"]) ? " " . (string)$exp["recommended_action"] : "")
    );
    $ringkasan_ai = preg_replace_callback(
        '/burnout=(\d+(?:\.\d+)?)/i',
        fn($m) => "burnout=" . rtrim(rtrim(number_format(((float)$m[1]) / 10, 1), "0"), "."),
        $ringkasan_ai
    );
} else {
    $skor_lokal = max(10, min(99, round(($ips / 4.0) * 45 + ($hadir_lms / 100) * 30 + ($status_ukt === "Lunas" ? 15 : 0) + max(0, 10 - $burnout))));
    if ($skor_lokal >= 75) {
        $label_output = "Lulus Tepat Waktu (" . min(99, $skor_lokal) . "%)";
        $badge_style = "text-emerald-700 bg-emerald-50 border-emerald-200";
    } elseif ($skor_lokal >= 55) {
        $label_output = "Perlu Pendampingan (" . (100 - $skor_lokal) . "%)";
        $badge_style = "text-amber-700 bg-amber-50 border-amber-200";
    } else {
        $label_output = "Risiko Putus Studi Tinggi (" . (100 - $skor_lokal) . "%)";
        $badge_style = "text-rose-700 bg-rose-50 border-rose-200";
    }

    $fitur_shap = [
        ["nama" => "IPS Semester (" . number_format($ips, 2) . ")", "nilai" => ($ips >= 3.0 ? -0.18 : 0.24)],
        ["nama" => "Status UKT (" . $status_ukt . ")", "nilai" => ($status_ukt === "Lunas" ? -0.14 : 0.22)],
        ["nama" => "Kehadiran LMS (" . $hadir_lms . "%)", "nilai" => ($hadir_lms >= 75 ? -0.10 : 0.15)],
        ["nama" => "Indeks Burnout (" . number_format($burnout, 1) . "/10)", "nilai" => ($burnout <= 5 ? -0.06 : 0.11)],
    ];
    $ringkasan_ai = "Simulasi untuk " . $kode_sampel . " menghasilkan proyeksi " . $label_output . ".";
}

$proyeksi_mahasiswa = [
    ["kode" => "ANON-001", "skor" => "92.40", "output" => "Lulus Tepat Waktu (96.5%)", "cls" => "text-emerald-700 bg-emerald-50 border-emerald-200"],
    ["kode" => "ANON-002", "skor" => "89.95", "output" => "Lulus Tepat Waktu (89.95%)", "cls" => "text-emerald-700 bg-emerald-50 border-emerald-200"],
    ["kode" => "ANON-003", "skor" => "87.75", "output" => "Lulus Tepat Waktu (94%)", "cls" => "text-emerald-700 bg-emerald-50 border-emerald-200"],
    ["kode" => "ANON-004", "skor" => "67.50", "output" => "Perlu Pendampingan (64.0%)", "cls" => "text-amber-700 bg-amber-50 border-amber-200"],
    ["kode" => "ANON-005", "skor" => "38.20", "output" => "Risiko Putus Studi Tinggi (81.2%)", "cls" => "text-rose-700 bg-rose-50 border-rose-200"],
];

?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Prediksi AI Decision Tree - SSEW Campus</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: "Plus Jakarta Sans", sans-serif; }
        .hero-banner-dt {
            background: linear-gradient(90deg, rgba(15, 23, 42, 0.94) 0%, rgba(15, 23, 42, 0.82) 55%, rgba(30, 41, 59, 0.72) 100%),
                        radial-gradient(circle at 82% 45%, rgba(56, 189, 248, 0.25), transparent 45%),
                        repeating-linear-gradient(125deg, rgba(148, 163, 184, 0.08) 0px, rgba(148, 163, 184, 0.08) 1px, transparent 1px, transparent 18px),
                        #0f172a;
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-900 flex min-h-screen">
    <?php renderSidebar($active, $role, $nama_user); ?>
    <main class="flex-1 p-7 overflow-y-auto space-y-6">
        <div class="hero-banner-dt text-white rounded-3xl p-7 shadow-lg border border-slate-800">
            <span class="px-3 py-1 rounded-full bg-amber-400/20 text-amber-300 text-[10px] font-extrabold uppercase tracking-wider">Machine Learning Predictive Engine</span>
            <h1 class="text-2xl font-extrabold mt-2.5">Model Prediktif Kelulusan Berbasis Decision Tree</h1>
            <p class="text-xs text-slate-300 mt-1.5 leading-relaxed">Simulasi prediksi pola hambatan studi berdasarkan data historis kelulusan angkatan sebelumnya.</p>
        </div>

        <section class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <form method="POST" class="lg:col-span-5 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm space-y-4 text-xs">
                <h2 class="font-extrabold text-base text-slate-900">Simulator Pohon Keputusan (Decision Tree)</h2>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">IPS Semester Berjalan (0.00 - 4.00)</label>
                    <input type="text" inputmode="decimal" name="ips" value="<?= htmlspecialchars(str_replace(".", ",", number_format($ips, 2, ".", ""))) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 focus:outline-none focus:border-slate-500">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">Kehadiran LMS (%)</label>
                    <input type="number" min="0" max="100" name="hadir_lms" value="<?= (int)$hadir_lms ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 focus:outline-none focus:border-slate-500">
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">Status UKT</label>
                    <select name="status_ukt" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 bg-white focus:outline-none focus:border-slate-500">
                        <option value="Lunas" <?= $status_ukt === "Lunas" ? "selected" : "" ?>>Lunas</option>
                        <option value="Menunggak" <?= $status_ukt === "Menunggak" ? "selected" : "" ?>>Menunggak</option>
                    </select>
                </div>

                <div>
                    <label class="font-bold text-slate-700 block mb-1.5">Indeks Burnout (0 - 10)</label>
                    <input type="text" inputmode="decimal" name="burnout" value="<?= htmlspecialchars(str_replace(".", ",", number_format($burnout, 1, ".", ""))) ?>" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 font-semibold text-slate-800 focus:outline-none focus:border-slate-500">
                </div>

                <button type="submit" class="w-full py-3 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold transition">
                    Jalankan Inferensi AI &rarr;
                </button>

                <?php if ($simulasi_aktif): ?>
                <div class="pt-3 border-t border-slate-100 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-bold text-slate-700">Hasil Simulasi:</span>
                        <span class="px-2.5 py-1 rounded-lg border text-[11px] font-bold <?= $badge_style ?>">
                            <?= htmlspecialchars($label_output) ?>
                        </span>
                    </div>

                    <div class="space-y-2">
                        <?php foreach ($fitur_shap as $f):
                            $lebar = min(100, round(abs((float)$f["nilai"]) * 220));
                            $naik = (float)$f["nilai"] >= 0;
                        ?>
                        <div>
                            <div class="flex justify-between text-[11px] font-semibold text-slate-700 mb-1">
                                <span><?= htmlspecialchars((string)$f["nama"]) ?></span>
                                <span class="font-bold <?= $naik ? "text-rose-600" : "text-emerald-600" ?>"><?= $fmt_shap($f["nilai"]) ?></span>
                            </div>
                            <div class="w-full bg-slate-100 h-1.5 rounded-full overflow-hidden">
                                <div class="h-1.5 rounded-full <?= $naik ? "bg-rose-500" : "bg-emerald-500" ?>" style="width: <?= $lebar ?>%"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 text-[11px] text-slate-600 leading-relaxed">
                        <?= htmlspecialchars($ringkasan_ai) ?>
                    </div>
                </div>
                <?php endif; ?>
            </form>

            <div class="lg:col-span-7 bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
                <h2 class="font-extrabold text-base text-slate-900 mb-4">Proyeksi Kelulusan Mahasiswa Aktif</h2>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-200 text-[10px] uppercase text-slate-400">
                                <th class="py-2.5 pr-3">Mahasiswa</th>
                                <th class="py-2.5 px-3">Skor</th>
                                <th class="py-2.5 pl-3">Output Model AI</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <?php foreach ($proyeksi_mahasiswa as $row): ?>
                            <tr>
                                <td class="py-3.5 pr-3 font-bold text-slate-800"><?= htmlspecialchars((string)($row["kode"] ?? "")) ?></td>
                                <td class="py-3.5 px-3 font-extrabold text-slate-900"><?= htmlspecialchars((string)($row["skor"] ?? "")) ?></td>
                                <td class="py-3.5 pl-3">
                                <span class="inline-block px-2.5 py-1 rounded-lg border text-[11px] font-bold <?= htmlspecialchars((string)($row["cls"] ?? "")) ?>">
                                <?= htmlspecialchars((string)($row["output"] ?? "")) ?>
                                 </span>
                            </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>